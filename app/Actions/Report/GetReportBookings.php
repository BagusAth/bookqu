<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Modules\ModuleRelease;
use App\Support\ReportPeriod;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Bookings of Laporan by service date, the slots of one checkout counted once (AC-LAP-02): the
 * Ringkasan figures and the Layanan ranking (definitions in GetReport).
 */
final class GetReportBookings
{
    public function __construct(private ReportServiceNames $serviceNames) {}

    /**
     * Bookings of the period per service name, counting a multi-slot booking once.
     *
     * @param  array<int, string>|null  $names  service names by id, when the caller has them already
     * @return array<string, int>
     */
    public function perService(int $tenantId, ReportPeriod $period, ?array $names = null): array
    {
        $names ??= $this->serviceNames->execute($tenantId);

        $counts = [];
        $rows = $this->groupedBookings($tenantId, $period)
            ->selectRaw('idlayanan, COUNT(DISTINCT group_key) AS total')
            ->groupBy('idlayanan')
            ->get();
        foreach ($rows as $row) {
            $name = $names[(int) $row->idlayanan] ?? ReportServiceNames::NONE;
            $counts[$name] = ($counts[$name] ?? 0) + (int) $row->total;
        }

        return $counts;
    }

    /** @return array<int, int> completed bookings per staff id; 0 is the work without a staff member */
    public function completedPerStaff(int $tenantId, ReportPeriod $period): array
    {
        return $this->groupedBookings($tenantId, $period)
            ->where('status', BookingState::STATUS_COMPLETED)
            ->selectRaw('COALESCE(idstaff, 0) AS staff_id, COUNT(DISTINCT group_key) AS total')
            ->groupBy('idstaff')
            ->pluck('total', 'staff_id')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();
    }

    /**
     * @param  array<string, int>  $bookingsPerService
     * @param  array<string, mixed>  $revenue
     * @param  array<string, mixed>  $customers
     * @return array<string, mixed>
     */
    public function summary(int $tenantId, ReportPeriod $period, array $bookingsPerService, array $revenue, array $customers): array
    {
        $bookings = array_sum($bookingsPerService);
        $byStatus = $this->groupedBookings($tenantId, $period)
            ->selectRaw('status, COUNT(DISTINCT group_key) AS total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();
        $rate = fn (string $status): float => $bookings > 0 ? round(($byStatus[$status] ?? 0) / $bookings * 100, 1) : 0.0;

        $kept = BookingRules::applyOccupiesSlotCondition($this->bookingRows($tenantId, $period));
        $kept = (int) DB::query()->fromSub($kept, 'kept_bookings')->selectRaw("COUNT(DISTINCT CONCAT(COALESCE(idlayanan, 0), ':', group_key)) AS total")->value('total');

        $rating = DB::table('reviews')
            ->where('idtenant', $tenantId)
            ->whereBetween('created_at', $period->dateTimeBounds())
            ->selectRaw('AVG(rating) AS average, COUNT(*) AS total')
            ->first();

        arsort($bookingsPerService);
        $topService = $bookings > 0 ? (string) array_key_first($bookingsPerService) : null;

        return [
            'revenue' => $revenue['net'],
            'bookings' => $bookings,
            // Cancelled, or never paid in time: counted in `bookings`, but without a place on the calendar.
            'droppedBookings' => max(0, $bookings - $kept),
            'newCustomers' => $customers['new'],
            'cancellationRate' => $rate(BookingState::STATUS_CANCELLED),
            'completionRate' => $rate(BookingState::STATUS_COMPLETED),
            // ADR-0018 (BQ-153): the no-show rate is shown once the no-show module is released.
            'noShowRate' => ModuleRelease::state('no-show') === 'released' ? $rate(BookingState::STATUS_NO_SHOW) : null,
            'averageRating' => ($rating->total ?? 0) > 0 ? round((float) $rating->average, 1) : null,
            'reviewCount' => (int) ($rating->total ?? 0),
            'topService' => $topService,
        ];
    }

    /**
     * Services ranked by bookings, then revenue.
     *
     * @param  array<string, int>  $bookingsPerService
     * @param  array<string, mixed>  $revenue
     * @return list<array{name: string, bookings: int, revenue: float}>
     */
    public function rankServices(array $bookingsPerService, array $revenue): array
    {
        $rows = [];
        foreach ($bookingsPerService as $name => $bookings) {
            $rows[$name] = ['name' => (string) $name, 'bookings' => $bookings, 'revenue' => 0.0];
        }
        foreach ($revenue['perService'] as $row) {
            $rows[$row['name']] ??= ['name' => $row['name'], 'bookings' => 0, 'revenue' => 0.0];
            $rows[$row['name']]['revenue'] = $row['net'];
        }

        $rows = array_values($rows);
        usort($rows, fn (array $a, array $b): int => [$b['bookings'], $b['revenue'], $a['name']] <=> [$a['bookings'], $a['revenue'], $b['name']]);

        return $rows;
    }

    /**
     * Booking rows of the period with the key of the checkout they belong to.
     */
    private function groupedBookings(int $tenantId, ReportPeriod $period): Builder
    {
        return DB::query()->fromSub($this->bookingRows($tenantId, $period), 'period_bookings');
    }

    private function bookingRows(int $tenantId, ReportPeriod $period): Builder
    {
        return DB::table('bookings')
            ->select(['idlayanan', 'idstaff', 'status'])
            ->selectRaw("CASE WHEN idpayment IS NULL THEN CONCAT('b', id) ELSE CONCAT('p', idpayment) END AS group_key")
            ->where('idtenant', $tenantId)
            ->whereBetween('tanggalbooking', $period->dateTimeBounds());
    }
}
