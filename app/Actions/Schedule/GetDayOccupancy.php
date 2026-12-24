<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Domain\Booking\BookingRules;
use App\Models\OwnerBlockedDate;
use App\Models\Schedule;
use App\Models\Tenant;
use Carbon\CarbonImmutable;

/**
 * How full each day is: the share of its slots that have a booking. For the day strip of Kalender and the days
 * ahead on Beranda.
 */
final class GetDayOccupancy
{
    /**
     * @return array<string, array{weekday: string, label: string, number: int, total: int, occupancy: int, closed: ?string}>
     */
    public function execute(Tenant $tenant, CarbonImmutable $from, int $days, ?int $serviceId = null, ?int $unitId = null): array
    {
        $from = $from->startOfDay()->locale('id');
        $bounds = [$from->toDateString(), $from->addDays($days - 1)->endOfDay()->toDateTimeString()];
        $closed = OwnerBlockedDate::where('idtenant', $tenant->id)->whereBetween('tanggal', $bounds)->toBase()->pluck('alasan', 'tanggal')
            ->mapWithKeys(fn (?string $reason, string $date): array => [substr($date, 0, 10) => $reason]);
        [$taken, $bindings] = BookingRules::seatsTakenSql();
        $slots = Schedule::where('idtenant', $tenant->id)->whereBetween('tanggal', $bounds)
            ->when($serviceId !== null, fn ($query) => $query->where('idlayanan', $serviceId))
            ->when($unitId !== null, fn ($query) => $query->whereHas('layanan.units', fn ($units) => $units->whereKey($unitId)))
            ->select(['id', 'tanggal'])->selectRaw($taken.' AS seats_taken', $bindings)->toBase()->get()
            ->groupBy(fn (object $slot): string => substr((string) $slot->tanggal, 0, 10));

        $result = [];
        for ($offset = 0; $offset < $days; $offset++) {
            $day = $from->addDays($offset);
            $key = $day->toDateString();
            $rows = $slots->get($key, collect());
            $result[$key] = [
                'weekday' => $day->translatedFormat('D'), 'label' => $day->translatedFormat('l, j M'), 'number' => $day->day, 'total' => $rows->count(),
                'occupancy' => $rows->isEmpty() ? 0 : (int) round(100 * $rows->where('seats_taken', '>', 0)->count() / $rows->count()),
                'closed' => $closed->has($key) ? ($closed->get($key) ?: 'Tutup') : null,
            ];
        }

        return $result;
    }
}
