<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Domain\Booking\BookingRules;
use App\Models\Schedule;
use App\Models\Tenant;
use Carbon\CarbonImmutable;

/**
 * How full each service is in the coming days: the share of its slots that hold at least one booking.
 * "Taken" follows the single occupancy rule (BookingRules, INV-BOOK-03).
 */
class GetServiceFill
{
    public const DAYS = 7;

    /**
     * @param  list<int>  $serviceIds
     * @return array<int, int> service id => percent; a service without slots is left out
     */
    public function execute(Tenant $tenant, array $serviceIds): array
    {
        if ($serviceIds === []) {
            return [];
        }

        $today = CarbonImmutable::today('Asia/Jakarta');
        [$taken, $bindings] = BookingRules::seatsTakenSql();

        return Schedule::where('idtenant', $tenant->id)
            ->whereIn('idlayanan', $serviceIds)
            ->whereBetween('tanggal', [$today->toDateString(), $today->addDays(self::DAYS - 1)->endOfDay()->toDateTimeString()])
            ->select(['id', 'idlayanan'])->selectRaw($taken.' AS seats_taken', $bindings)->toBase()->get()
            ->groupBy('idlayanan')
            ->map(fn ($slots): int => (int) round(100 * $slots->where('seats_taken', '>', 0)->count() / $slots->count()))
            ->all();
    }
}
