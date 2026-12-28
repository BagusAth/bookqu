<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Domain\Payment\PaymentState;
use App\Models\Tenant;
use App\Support\ReportPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Money of Laporan: successful booking payments minus their refunds and the fees the
 * owner pays (D-040), for the Pendapatan tab, its comparison and its export (AC-LAP-01, definitions in GetReport).
 */
final class GetReportRevenue
{
    /** Fees kept from a payment: null for money received at the business and for payments older than the fees. */
    private const PAYMENT_FEE = '(COALESCE(payments.provider_fee, 0) + COALESCE(payments.platform_fee, 0))';

    /** Fees BookQu gave back with a refund it caused itself (D-032 point 18). */
    private const RETURNED_FEE = 'COALESCE(refunds.fees_returned, 0)';

    public function __construct(private ReportServiceNames $serviceNames) {}

    /**
     * Gross, refunds, fees and net revenue with the series, the channel split and the per-service rows.
     *
     * @param  array<int, string>|null  $names  service names by id, when the caller has them already
     * @return array{gross: float, refunds: float, fees: float, net: float, online: float, walkIn: float, daily: bool, series: list<array{date: string, label: string, gross: float, refunds: float, fees: float, net: float}>, perService: list<array{name: string, gross: float, refunds: float, fees: float, net: float}>}
     */
    public function execute(int $tenantId, ReportPeriod $period, ?array $names = null): array
    {
        $names ??= $this->serviceNames->execute($tenantId);
        $bucket = $this->bucketExpression($period);

        [$payments, $refunds] = $this->revenueRows($tenantId, $period);
        $payments->selectSub($this->ofPaymentBookings('idlayanan'), 'idlayanan')
            ->selectRaw("'gross' AS kind, CASE WHEN payments.provider = 'manual' THEN 1 ELSE 0 END AS walk_in, {$bucket('payments.created_at')} AS bucket, payments.jumlah AS amount, ".self::PAYMENT_FEE.' AS fee');
        $refunds->selectSub($this->ofPaymentBookings('idlayanan'), 'idlayanan')
            ->selectRaw("'refunds' AS kind, 0 AS walk_in, {$bucket('refunds.created_at')} AS bucket, refunds.jumlah AS amount, 0 - ".self::RETURNED_FEE.' AS fee');

        $series = [];
        foreach ($this->buckets($period) as $key => $label) {
            $series[$key] = ['date' => (string) $key, 'label' => $label, 'gross' => 0.0, 'refunds' => 0.0, 'fees' => 0.0, 'net' => 0.0];
        }
        $perService = [];
        $online = 0.0;
        $walkIn = 0.0;

        $grouped = DB::query()->fromSub($payments->unionAll($refunds), 'money')
            ->selectRaw('kind, idlayanan, walk_in, bucket, SUM(amount) AS total, SUM(fee) AS fees')
            ->groupBy('kind', 'idlayanan', 'walk_in', 'bucket')
            ->get();
        foreach ($grouped as $row) {
            $kind = $row->kind === 'gross' ? 'gross' : 'refunds';
            $amount = round((float) $row->total, 2);
            $fees = round((float) $row->fees, 2);
            $name = $row->idlayanan !== null ? ($names[(int) $row->idlayanan] ?? ReportServiceNames::NONE) : ReportServiceNames::NONE;
            $perService[$name] ??= ['name' => $name, 'gross' => 0.0, 'refunds' => 0.0, 'fees' => 0.0, 'net' => 0.0];
            $perService[$name][$kind] += $amount;
            $perService[$name]['fees'] += $fees;
            if (isset($series[(string) $row->bucket])) {
                $series[(string) $row->bucket][$kind] += $amount;
                $series[(string) $row->bucket]['fees'] += $fees;
            }
            if ($kind === 'gross' && (int) $row->walk_in === 1) {
                $walkIn += $amount;
            } elseif ($kind === 'gross') {
                $online += $amount;
            }
        }

        $series = array_map(fn (array $point): array => ['net' => $point['gross'] - $point['refunds'] - $point['fees']] + $point, array_values($series));
        $perService = array_map(fn (array $row): array => ['net' => $row['gross'] - $row['refunds'] - $row['fees']] + $row, array_values($perService));
        usort($perService, fn (array $a, array $b): int => [$b['net'], $a['name']] <=> [$a['net'], $b['name']]);
        $gross = $online + $walkIn;
        $refunded = array_sum(array_column($perService, 'refunds'));
        $fees = array_sum(array_column($perService, 'fees'));

        return [
            'gross' => $gross,
            'refunds' => $refunded,
            'fees' => $fees,
            'net' => $gross - $refunded - $fees,
            'online' => $online,
            'walkIn' => $walkIn,
            'daily' => $period->isDaily(),
            'series' => $series,
            'perService' => $perService,
        ];
    }

    /**
     * The series as at most a handful of bars: per week when it is daily and longer than ten days. `now` is the bar
     * that is still running; days that have not come yet are left out.
     *
     * @param  list<array{date: string, label: string, gross: float, refunds: float, fees: float, net: float}>  $series
     * @return list<array{label: string, net: float, now: bool}>
     */
    public function bars(ReportPeriod $period, array $series): array
    {
        $today = CarbonImmutable::now();
        $daily = $period->isDaily();
        $perBar = $daily && count($series) > 10 ? 7 : 1;
        $bars = [];
        foreach (array_chunk($series, $perBar) as $index => $points) {
            $from = $daily ? $period->start->startOfDay()->addDays($index * $perBar) : $period->start->startOfMonth()->addMonthsNoOverflow($index);
            if ($from->gt($today)) {
                break;
            }
            $to = $daily ? $from->addDays(count($points) - 1)->endOfDay() : $from->endOfMonth();
            $bars[] = [
                'label' => match (true) {
                    count($points) === 1 => $points[0]['label'],
                    $from->isSameMonth($to) => $from->day.'–'.$to->locale('id')->translatedFormat('j M'),
                    default => $points[0]['label'].'–'.$points[count($points) - 1]['label'],
                },
                'net' => array_sum(array_column($points, 'net')),
                'now' => $to->gte($today),
            ];
        }

        return $bars;
    }

    /** @return array<int, float> net revenue per staff id (the slots of one checkout share a person); 0 is the money without one */
    public function netPerStaff(int $tenantId, ReportPeriod $period): array
    {
        [$payments, $refunds] = $this->revenueRows($tenantId, $period);
        $payments->selectSub($this->ofPaymentBookings('idstaff'), 'idstaff')->selectRaw('payments.jumlah - '.self::PAYMENT_FEE.' AS amount');
        $refunds->selectSub($this->ofPaymentBookings('idstaff'), 'idstaff')->selectRaw(self::RETURNED_FEE.' - refunds.jumlah AS amount');

        return DB::query()->fromSub($payments->unionAll($refunds), 'money')
            ->selectRaw('idstaff, SUM(amount) AS total')->groupBy('idstaff')->get()
            ->mapWithKeys(fn (object $row): array => [(int) $row->idstaff => $row->total])->map(fn (mixed $total): float => round((float) $total, 2))->all();
    }

    /**
     * Only the totals of a period, for the comparison with another period.
     *
     * @return array{net: float, gross: float}
     */
    public function totals(int $tenantId, ReportPeriod $period): array
    {
        [$payments, $refunds] = $this->revenueRows($tenantId, $period);
        $total = DB::query()->fromSub(
            $payments->selectRaw('payments.jumlah AS gross, '.self::PAYMENT_FEE.' AS deducted')
                ->unionAll($refunds->selectRaw('0 AS gross, refunds.jumlah - '.self::RETURNED_FEE.' AS deducted')),
            'previous_money',
        )->selectRaw('SUM(gross) AS gross, SUM(deducted) AS deducted')->first();
        $gross = (float) ($total->gross ?? 0);

        return ['net' => round($gross - (float) ($total->deducted ?? 0), 2), 'gross' => $gross];
    }

    /**
     * The successful booking payments of the period, one row per payment however many slots it paid
     * (AC-LAP-02), for the Pendapatan export.
     *
     * @return iterable<int, array{date: string, code: string, customer: string, service: string, amount: float, walkIn: bool, slots: int}>
     */
    public function paymentRows(Tenant $tenant, ReportPeriod $period): iterable
    {
        $tenantId = (int) $tenant->id;
        $names = $this->serviceNames->execute($tenantId);
        $bookings = DB::table('bookings')
            ->select('idpayment')
            ->selectRaw('MIN(idlayanan) AS idlayanan, MIN(booking_code) AS booking_code, MAX(namapelanggan) AS customer, COUNT(*) AS slots')
            ->where('idtenant', $tenantId)
            ->whereIn('idpayment', $this->revenueRows($tenantId, $period)[0]->select('payments.id'))
            ->groupBy('idpayment');

        $rows = DB::table('payments')
            ->leftJoinSub($bookings, 'payment_bookings', 'payment_bookings.idpayment', '=', 'payments.id')
            ->where('payments.idtenant', $tenantId)
            ->where('payments.tipe', PaymentState::TIPE_BOOKING)
            ->where('payments.status', PaymentState::STATUS_SUKSES)
            ->whereBetween('payments.created_at', $period->dateTimeBounds())
            ->orderBy('payments.created_at')
            ->orderBy('payments.id')
            ->select(['payments.created_at', 'payments.jumlah', 'payments.provider', 'payments.nama_pembayar', 'payment_bookings.idlayanan', 'payment_bookings.booking_code', 'payment_bookings.customer', 'payment_bookings.slots'])
            ->cursor();

        foreach ($rows as $row) {
            yield [
                'date' => CarbonImmutable::parse((string) $row->created_at)->format('Y-m-d H:i'),
                'code' => (string) ($row->booking_code ?? ''),
                'customer' => (string) ($row->customer ?? $row->nama_pembayar ?? ''),
                'service' => $row->idlayanan !== null ? ($names[(int) $row->idlayanan] ?? ReportServiceNames::NONE) : ReportServiceNames::NONE,
                'amount' => (float) $row->jumlah,
                'walkIn' => $row->provider === 'manual',
                'slots' => (int) ($row->slots ?? 0),
            ];
        }
    }

    /** @return array{Builder, Builder} */
    private function revenueRows(int $tenantId, ReportPeriod $period): array
    {
        $payments = DB::table('payments')
            ->where('payments.idtenant', $tenantId)
            ->where('payments.tipe', PaymentState::TIPE_BOOKING)
            ->where('payments.status', PaymentState::STATUS_SUKSES)
            ->whereBetween('payments.created_at', $period->dateTimeBounds());

        $refunds = DB::table('refunds')
            ->join('payments', 'payments.id', '=', 'refunds.payment_id')
            ->where('payments.idtenant', $tenantId)
            ->where('payments.tipe', PaymentState::TIPE_BOOKING)
            ->where('payments.status', PaymentState::STATUS_SUKSES)
            // A failed transfer is still owed, as in the ledger: it left the balance and is sent again (U-1, BQ-211)
            ->where(fn (Builder $query) => $query->whereNull('refunds.cause')->orWhere('refunds.cause', '!=', 'double-payment'))
            ->whereBetween('refunds.created_at', $period->dateTimeBounds());

        return [$payments, $refunds];
    }

    /**
     * The service or person of a payment's booking (the slots of one checkout share both), looked up only for the
     * payments of the period.
     *
     * @param  'idlayanan'|'idstaff'  $column
     */
    private function ofPaymentBookings(string $column): Builder
    {
        return DB::table('bookings')->selectRaw('MIN(bookings.'.$column.')')
            ->whereColumn('bookings.idpayment', 'payments.id')->whereColumn('bookings.idtenant', 'payments.idtenant');
    }

    /**
     * @return callable(string): string
     */
    private function bucketExpression(ReportPeriod $period): callable
    {
        $format = $period->isDaily() ? '%Y-%m-%d' : '%Y-%m';
        $sqlite = DB::connection()->getDriverName() === 'sqlite';

        return fn (string $column): string => $sqlite ? "strftime('{$format}', {$column})" : "DATE_FORMAT({$column}, '{$format}')";
    }

    /**
     * The days or months of the period, keyed like the bucket expression.
     *
     * @return array<string, string>
     */
    private function buckets(ReportPeriod $period): array
    {
        $buckets = [];
        if ($period->isDaily()) {
            for ($day = $period->start->startOfDay(); $day->lte($period->end); $day = $day->addDay()) {
                $buckets[$day->format('Y-m-d')] = $day->locale('id')->translatedFormat('j M');
            }

            return $buckets;
        }

        for ($month = $period->start->startOfMonth(); $month->lte($period->end); $month = $month->addMonthNoOverflow()) {
            $buckets[$month->format('Y-m')] = $month->locale('id')->translatedFormat('M Y');
        }

        return $buckets;
    }
}
