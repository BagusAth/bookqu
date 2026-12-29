<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Actions\Customer\GetCustomerPanel;
use App\Domain\Booking\BookingState;
use App\Domain\Payment\PaymentState;
use App\Models\Payment;
use App\Models\Tenant;
use App\Support\ReportPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Customers of Laporan by the one customer row (ADR-0026), with what the Pelanggan tab
 * adds: promo use, payments to follow up and how far ahead they book (definitions in GetReport).
 */
final class GetReportCustomers
{
    private const UNPAID_REASONS = ['Pembayaran ditutup.', 'Waktu pembayaran berakhir.'];

    public const TOP_CUSTOMERS = 6;

    /**
     * Customers who booked in the period, split into new and returning.
     *
     * @return array{active: int, new: int, returning: int}
     */
    public function execute(int $tenantId, ReportPeriod $period): array
    {
        $totals = DB::query()
            ->fromSub($this->customerQuery($tenantId, $period), 'period_customers')
            ->selectRaw('COUNT(*) AS active, SUM(is_returning) AS returning_customers')
            ->first();
        $active = (int) ($totals->active ?? 0);
        $returning = (int) ($totals->returning_customers ?? 0);

        return ['active' => $active, 'new' => $active - $returning, 'returning' => $returning];
    }

    /**
     * Customers of the period, newest first, for the Pelanggan export.
     *
     * @return list<array{name: string, bookings: int, returning: bool}>
     */
    public function customerRows(Tenant $tenant, ReportPeriod $period): array
    {
        return $this->customerQuery((int) $tenant->id, $period)
            ->orderByDesc('period_bookings')
            ->orderBy('name')
            ->get()
            ->map(fn (object $row): array => [
                'name' => (string) $row->name,
                'bookings' => (int) $row->period_bookings,
                'returning' => (bool) $row->is_returning,
            ])
            ->all();
    }

    /** @return list<array{customer: string, code: string, uses: int, discount: int}> */
    public function promoUsage(int $tenantId, ReportPeriod $period): array
    {
        $used = fn (Builder $payments): Builder => $payments->where('payments.idtenant', $tenantId)->where('payments.tipe', PaymentState::TIPE_BOOKING)
            ->where('payments.status', PaymentState::STATUS_SUKSES)->whereBetween('payments.created_at', $period->dateTimeBounds())
            ->whereNotNull('payments.price_breakdown');
        $customers = DB::table('bookings')->where('idtenant', $tenantId)
            ->whereIn('idpayment', $used(DB::table('payments')->select('payments.id')))
            ->select('idpayment')->selectRaw('MAX(namapelanggan) AS name')
            ->selectRaw('MIN(idcustomer) AS idcustomer')->groupBy('idpayment');
        $payments = Payment::query()
            ->leftJoinSub($customers, 'payment_customers', 'payment_customers.idpayment', '=', 'payments.id')
            ->tap(fn (EloquentBuilder $payments) => $used($payments->getQuery()))
            ->select(['payments.id', 'payments.nama_pembayar', 'payments.price_breakdown', 'payment_customers.name AS customer_name', 'payment_customers.idcustomer AS customer_id'])
            ->lazyById(column: 'payments.id', alias: 'id');
        $promos = [];
        foreach ($payments as $payment) {
            $promo = $payment->price_breakdown['promo'] ?? null;
            if ($promo === null) {
                continue;
            }

            $code = (string) $promo['code'];
            $identifier = (string) ($payment->getAttribute('customer_id') ?? 'payment-'.$payment->id);
            $name = (string) ($payment->getAttribute('customer_name') ?? $payment->nama_pembayar ?? 'Pelanggan');
            $key = $identifier.'|'.$code;
            $promos[$key] ??= ['customer' => $name, 'code' => $code, 'uses' => 0, 'discount' => 0];
            $promos[$key]['uses']++;
            $promos[$key]['discount'] += (int) $promo['discount'];
        }
        usort($promos, fn (array $a, array $b): int => [$a['customer'], $a['code']] <=> [$b['customer'], $b['code']]);

        return $promos;
    }

    /** @return list<array{name: string, service: string, date: string, whatsAppUrl: ?string}> */
    public function unpaidBookings(int $tenantId, ReportPeriod $period): array
    {
        return DB::table('bookings as unpaid')
            ->join('payments', fn ($join) => $join->on('payments.id', '=', 'unpaid.idpayment')->on('payments.idtenant', '=', 'unpaid.idtenant'))
            ->leftJoin('services', fn ($join) => $join->on('services.id', '=', 'unpaid.idlayanan')->on('services.idtenant', '=', 'unpaid.idtenant'))
            ->where('unpaid.idtenant', $tenantId)
            ->whereBetween('unpaid.tanggalbooking', $period->dateTimeBounds())
            ->where('payments.tipe', PaymentState::TIPE_BOOKING)
            ->where('payments.status', PaymentState::STATUS_GAGAL)
            // Both ways a booking ends for want of payment: with its payment (BookingGroupConsequences) or after it (EvictStalePendingBookings).
            ->whereExists(fn (Builder $logs) => $logs->from('booking_logs')
                ->whereColumn('booking_id', 'unpaid.id')->where('event', 'cancelled')->whereIn('description', self::UNPAID_REASONS))
            ->whereNotExists(fn (Builder $logs) => $logs->from('booking_logs')
                ->whereColumn('booking_id', 'unpaid.id')->where('event', 'cancelled')->where('metadata->actor', 'owner'))
            ->whereNotExists(fn (Builder $later) => $later->from('bookings as later')
                ->whereColumn('later.idtenant', 'unpaid.idtenant')
                ->whereIn('later.status', [BookingState::STATUS_PAID, BookingState::STATUS_COMPLETED])
                ->whereColumn('later.created_at', '>', 'unpaid.created_at')
                ->whereColumn('later.idcustomer', 'unpaid.idcustomer'))
            ->orderByDesc('unpaid.created_at')
            ->orderByDesc('unpaid.id')
            ->get(['unpaid.idpayment', 'unpaid.namapelanggan', 'unpaid.nomorhp', 'unpaid.tanggalbooking', 'services.namalayanan'])
            ->unique('idpayment')
            ->map(fn (object $row): array => [
                'name' => (string) $row->namapelanggan,
                'service' => (string) ($row->namalayanan ?? ReportServiceNames::NONE),
                'date' => CarbonImmutable::parse((string) $row->tanggalbooking)->locale('id')->translatedFormat('j M Y'),
                'whatsAppUrl' => GetCustomerPanel::whatsAppUrl((string) $row->nomorhp),
            ])->values()->all();
    }

    /**
     * The customers who booked most often in the period, with the service each chose most in it.
     *
     * @return list<array{name: string, bookings: int, service: ?string, panelUrl: string}>
     */
    public function mostFrequent(int $tenantId, ReportPeriod $period, int $limit = self::TOP_CUSTOMERS): array
    {
        $customers = $this->customerQuery($tenantId, $period)
            ->orderByDesc('period_bookings')->orderBy('customers.name')->orderBy('customers.id')->limit($limit)->get();
        $services = DB::table('bookings')
            ->join('services', fn ($join) => $join->on('services.id', '=', 'bookings.idlayanan')->on('services.idtenant', '=', 'bookings.idtenant'))
            ->where('bookings.idtenant', $tenantId)->whereIn('bookings.idcustomer', $customers->pluck('id')->all())
            ->whereBetween('bookings.created_at', $period->dateTimeBounds())
            ->select(['bookings.idcustomer', 'bookings.idlayanan'])->selectRaw('MAX(services.namalayanan) AS name, COUNT(*) AS total')
            ->groupBy('bookings.idcustomer', 'bookings.idlayanan')
            ->orderByDesc('total')->orderBy('bookings.idlayanan')->get()->unique('idcustomer')->pluck('name', 'idcustomer');

        return $customers->map(fn (object $row): array => [
            'name' => (string) $row->name,
            'bookings' => (int) $row->period_bookings,
            'service' => $services->get($row->id),
            'panelUrl' => route('owner.customers.panel', ['identifier' => (string) $row->identity]),
        ])->values()->all();
    }

    /**
     * How many days before the session the bookings of the period were made, by calendar day and once per
     * checkout. A session written down after it took place says nothing about booking ahead and is left out.
     *
     * @return array{average: ?float, total: int, buckets: list<array{label: string, count: int}>}
     */
    public function leadTimes(int $tenantId, ReportPeriod $period): array
    {
        $bookings = DB::table('bookings')
            ->selectRaw("CASE WHEN idpayment IS NULL THEN CONCAT('b', id) ELSE CONCAT('p', idpayment) END AS group_key")
            ->selectRaw('MIN(tanggalbooking) AS session_date, MIN(created_at) AS booked_at')
            ->where('idtenant', $tenantId)
            ->whereBetween('tanggalbooking', $period->dateTimeBounds())
            ->groupBy('group_key');

        $days = DB::connection()->getDriverName() === 'sqlite'
            ? 'JULIANDAY(DATE(session_date)) - JULIANDAY(DATE(booked_at))'
            : 'DATEDIFF(session_date, booked_at)';
        $leads = DB::query()->fromSub($bookings, 'period_bookings')->selectRaw("$days AS days");
        $row = DB::query()->fromSub($leads, 'lead_times')->where('days', '>=', 0)
            ->selectRaw('AVG(days) AS average, COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN days < 1 THEN 1 ELSE 0 END) AS same_day')
            ->selectRaw('SUM(CASE WHEN days >= 1 AND days < 3 THEN 1 ELSE 0 END) AS two_days')
            ->selectRaw('SUM(CASE WHEN days >= 3 AND days < 8 THEN 1 ELSE 0 END) AS one_week')
            ->selectRaw('SUM(CASE WHEN days >= 8 THEN 1 ELSE 0 END) AS longer')
            ->first();

        return [
            'average' => ($row->average ?? null) === null ? null : round((float) $row->average, 1),
            'total' => (int) ($row->total ?? 0),
            'buckets' => [
                ['label' => 'Hari itu juga', 'count' => (int) ($row->same_day ?? 0)],
                ['label' => '1–2 hari', 'count' => (int) ($row->two_days ?? 0)],
                ['label' => '3–7 hari', 'count' => (int) ($row->one_week ?? 0)],
                ['label' => 'Lebih lama', 'count' => (int) ($row->longer ?? 0)],
            ],
        ];
    }

    /** One row per customer with a booking made in the period; returning means an earlier booking exists. */
    private function customerQuery(int $tenantId, ReportPeriod $period): Builder
    {
        [$from] = $bounds = $period->dateTimeBounds();
        $booked = DB::table('bookings')->where('idtenant', $tenantId)->whereBetween('created_at', $bounds)->whereNotNull('idcustomer')
            ->select('idcustomer')
            ->selectRaw("COUNT(DISTINCT CASE WHEN idpayment IS NULL THEN CONCAT('b', id) ELSE CONCAT('p', idpayment) END) AS period_bookings")
            ->groupBy('idcustomer');
        $earlier = DB::table('bookings as earlier')->selectRaw('1')->where('earlier.idtenant', $tenantId)
            ->whereColumn('earlier.idcustomer', 'booked.idcustomer')->where('earlier.created_at', '<', $from);

        return DB::query()->fromSub($booked, 'booked')
            ->join('customers', 'customers.id', '=', 'booked.idcustomer')
            ->select(['customers.id', 'customers.identity', 'customers.name', 'booked.period_bookings'])
            ->selectRaw('CASE WHEN EXISTS ('.$earlier->toSql().') THEN 1 ELSE 0 END AS is_returning', $earlier->getBindings());
    }
}
