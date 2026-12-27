<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Actions\Customer\GetCustomerPanel;
use App\Domain\Booking\BookingState;
use App\Domain\Customer\CustomerIdentity;
use App\Domain\Payment\PaymentState;
use App\Models\Payment;
use App\Models\Tenant;
use App\Support\ReportPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Customers of Laporan by the one customer identity (`CustomerIdentity`), with what the Pelanggan tab
 * adds: promo use, payments to follow up and how far ahead they book (definitions in GetReport).
 */
final class GetReportCustomers
{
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
            ->selectRaw('MIN('.CustomerIdentity::sql().') AS identifier')->groupBy('idpayment');
        $payments = Payment::query()
            ->leftJoinSub($customers, 'payment_customers', 'payment_customers.idpayment', '=', 'payments.id')
            ->tap(fn (EloquentBuilder $payments) => $used($payments->getQuery()))
            ->select(['payments.id', 'payments.nama_pembayar', 'payments.price_breakdown', 'payment_customers.name AS customer_name', 'payment_customers.identifier AS customer_identifier'])
            ->lazyById(column: 'payments.id', alias: 'id');
        $promos = [];
        foreach ($payments as $payment) {
            $promo = $payment->price_breakdown['promo'] ?? null;
            if ($promo === null) {
                continue;
            }

            $code = (string) $promo['code'];
            $identifier = (string) ($payment->getAttribute('customer_identifier') ?? 'payment-'.$payment->id);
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
            ->whereExists(fn (Builder $logs) => $logs->from('booking_logs')
                ->whereColumn('booking_id', 'unpaid.id')->where('event', 'cancelled')->where('description', 'Pembayaran ditutup.'))
            ->whereNotExists(fn (Builder $logs) => $logs->from('booking_logs')
                ->whereColumn('booking_id', 'unpaid.id')->where('event', 'cancelled')->where('metadata->actor', 'owner'))
            ->whereNotExists(fn (Builder $later) => $later->from('bookings as later')
                ->whereColumn('later.idtenant', 'unpaid.idtenant')
                ->whereIn('later.status', [BookingState::STATUS_PAID, BookingState::STATUS_COMPLETED])
                ->whereColumn('later.created_at', '>', 'unpaid.created_at')
                ->whereRaw(CustomerIdentity::sql('later').' = '.CustomerIdentity::sql('unpaid')))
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

    public function averageAdvanceDays(int $tenantId, ReportPeriod $period): ?float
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
        $average = DB::query()->fromSub($bookings, 'lead_times')
            ->selectRaw("AVG(CASE WHEN ($days) >= 0 THEN ($days) END) AS average_days")
            ->value('average_days');

        return $average === null ? null : round((float) $average, 1);
    }

    /**
     * One row per customer identity with a booking made in the period. The identity is computed in a
     * derived table because MariaDB's ONLY_FULL_GROUP_BY rejects grouping by a repeated expression.
     */
    private function customerQuery(int $tenantId, ReportPeriod $period): Builder
    {
        [$from, $to] = $period->dateTimeBounds();
        $bookings = DB::table('bookings')
            ->select(['namapelanggan', 'created_at'])
            ->selectRaw("CASE WHEN idpayment IS NULL THEN CONCAT('b', id) ELSE CONCAT('p', idpayment) END AS group_key")
            ->selectRaw(CustomerIdentity::sql().' AS identifier')
            ->where('idtenant', $tenantId)
            ->where('created_at', '<=', $to);

        return DB::query()
            ->fromSub($bookings, 'customer_bookings')
            ->select('identifier')
            ->selectRaw('MAX(namapelanggan) AS name')
            ->selectRaw('COUNT(DISTINCT CASE WHEN created_at >= ? THEN group_key END) AS period_bookings', [$from])
            ->selectRaw('CASE WHEN MIN(created_at) < ? THEN 1 ELSE 0 END AS is_returning', [$from])
            ->groupBy('identifier')
            ->havingRaw('MAX(created_at) >= ?', [$from]);
    }
}
