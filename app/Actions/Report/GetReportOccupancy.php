<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Domain\Booking\BookingRules;
use App\Domain\Booking\UnitUtilisation;
use App\Models\Schedule;
use App\Models\Unit;
use App\Support\ReportPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Seats held over the slots of the period (`BookingRules`), for the Okupansi tab, its comparison and
 * the quiet-hour promo hint (definitions in GetReport).
 */
final class GetReportOccupancy
{
    public const DAYS = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];

    /** @return Collection<int, Schedule> */
    public function slots(int $tenantId, ReportPeriod $period): Collection
    {
        [$taken, $bindings] = BookingRules::seatsTakenSql();

        return Schedule::query()
            ->join('services', fn ($join) => $join->on('services.id', '=', 'schedules.idlayanan')->on('services.idtenant', '=', 'schedules.idtenant'))
            ->where('schedules.idtenant', $tenantId)
            ->whereBetween('schedules.tanggal', $period->dateTimeBounds())
            ->select(['schedules.id', 'schedules.idlayanan', 'schedules.tanggal', 'schedules.jam_mulai', 'schedules.jam_selesai', 'schedules.status', 'services.kapasitas'])
            ->selectRaw($taken.' AS seats_taken', $bindings)
            ->get();
    }

    /**
     * @param  Collection<int, Schedule>  $slots
     * @return array<string, mixed>
     */
    public function execute(Collection $slots): array
    {
        $isOccupied = fn (Schedule $slot): bool => (int) $slot->getAttribute('seats_taken') > 0;
        $total = $slots->count();
        $booked = $slots->filter($isOccupied)->count();
        $free = $slots->filter(fn (Schedule $slot): bool => ! $isOccupied($slot) && $slot->status === 'tersedia')->count();
        $seats = $slots->sum(fn (Schedule $slot): int => (int) $slot->getAttribute('seats_taken'));
        $capacity = $slots->sum(fn (Schedule $slot): int => (int) $slot->getAttribute('kapasitas'));

        $hours = $slots->map(fn (Schedule $slot): int => (int) substr((string) $slot->jam_mulai, 0, 2))->unique()->sort()->values()->all();
        $cells = [];
        foreach (array_keys(self::DAYS) as $day) {
            $cells[$day] = array_fill_keys($hours, 0);
        }
        foreach ($slots->filter($isOccupied) as $slot) {
            $day = CarbonImmutable::parse($slot->tanggal)->dayOfWeekIso;
            $cells[$day][(int) substr((string) $slot->jam_mulai, 0, 2)]++;
        }
        $rates = $this->cellRates($slots);

        $perDay = array_map('array_sum', $cells);
        $perHour = array_fill_keys($hours, 0);
        foreach ($cells as $row) {
            foreach ($row as $hour => $count) {
                $perHour[$hour] += $count;
            }
        }
        $quiet = $this->quietestCell($slots);
        arsort($perDay);
        arsort($perHour);

        return [
            'total' => $total,
            'booked' => $booked,
            'free' => $free,
            'seats' => $seats,
            'capacity' => $capacity,
            'rate' => $capacity > 0 ? round($seats / $capacity * 100, 1) : 0.0,
            'heatmap' => [
                'days' => self::DAYS,
                'hours' => $hours,
                'cells' => $cells,
                'rates' => $rates,
                'quietest' => $quiet !== null ? [$quiet['day'], $quiet['hour']] : null,
                'max' => max([0, ...array_map(fn (array $row): int => $row === [] ? 0 : max($row), $cells)]),
            ],
            'busiestDay' => $booked > 0 ? self::DAYS[array_key_first($perDay)] : null,
            'busiestHour' => $booked > 0 ? sprintf('%02d.00', array_key_first($perHour)) : null,
            'quietestDay' => $quiet !== null ? self::DAYS[$quiet['day']] : null,
            'quietestHour' => $quiet !== null ? sprintf('%02d.00', $quiet['hour']) : null,
        ];
    }

    /**
     * Seats taken per weekday and start hour in whole percent; an hour without a slot is absent.
     *
     * @param  Collection<int, Schedule>  $slots
     * @return array<int, array<int, int>>
     */
    private function cellRates(Collection $slots): array
    {
        $seats = [];
        foreach ($slots as $slot) {
            $day = CarbonImmutable::parse($slot->tanggal)->dayOfWeekIso;
            $hour = (int) substr((string) $slot->jam_mulai, 0, 2);
            $seats[$day][$hour] ??= [0, 0];
            $seats[$day][$hour][0] += (int) $slot->getAttribute('seats_taken');
            $seats[$day][$hour][1] += max(1, (int) $slot->getAttribute('kapasitas'));
        }

        return array_map(
            fn (array $hours): array => array_map(fn (array $cell): int => (int) round($cell[0] / $cell[1] * 100), $hours),
            $seats,
        );
    }

    /**
     * Current active unit links applied to the selected period. Merge overlapping slots so a shared
     * unit has one minute of capacity per minute, including where multiple services offer it.
     *
     * @param  Collection<int, Schedule>  $slots
     * @return list<array{name: string, offeredMinutes: int, usedMinutes: int, rate: float}>
     */
    public function unitUtilisation(int $tenantId, Collection $slots): array
    {
        $slotsByService = $slots->groupBy('idlayanan');
        $rows = [];
        $units = Unit::where('idtenant', $tenantId)->where('is_active', true)
            ->with(['services' => fn ($query) => $query->where('services.idtenant', $tenantId)->select('services.id')])
            ->get();
        foreach ($units as $unit) {
            $unitSlots = $unit->services->flatMap(fn ($service) => $slotsByService->get($service->getKey(), []));
            $rows[] = ['name' => $unit->name] + UnitUtilisation::forSlots($unitSlots);
        }
        usort($rows, fn (array $a, array $b): int => [$b['usedMinutes'], $a['name']] <=> [$a['usedMinutes'], $b['name']]);

        return $rows;
    }

    /**
     * The weekday and start hour whose slots filled least (FR-VOUCHER-006, quiet-hour promo hint,
     * T-07). Day and hour are chosen together, only among slots that were open and have already
     * started, so an hour without slots or a future slot nobody could book yet is never suggested.
     * Ties go to the cell with more seats on offer, then to the earlier day and hour.
     *
     * @param  Collection<int, Schedule>  $slots
     * @return array{day: int, hour: int}|null
     */
    private function quietestCell(Collection $slots): ?array
    {
        $now = CarbonImmutable::now();
        $cells = [];
        foreach ($slots as $slot) {
            $date = CarbonImmutable::parse($slot->tanggal);
            $start = $date->setTimeFromTimeString(substr((string) $slot->jam_mulai, 0, 5));
            if ($slot->status !== 'tersedia' || $start->gt($now)) {
                continue;
            }
            $key = $date->dayOfWeekIso.'-'.(int) substr((string) $slot->jam_mulai, 0, 2);
            $cells[$key] ??= ['day' => $date->dayOfWeekIso, 'hour' => (int) substr((string) $slot->jam_mulai, 0, 2), 'taken' => 0, 'capacity' => 0];
            $cells[$key]['taken'] += (int) $slot->getAttribute('seats_taken');
            $cells[$key]['capacity'] += max(1, (int) $slot->getAttribute('kapasitas'));
        }
        if ($cells === []) {
            return null;
        }

        usort($cells, fn (array $a, array $b): int => [$a['taken'] / $a['capacity'], -$a['capacity'], $a['day'], $a['hour']]
            <=> [$b['taken'] / $b['capacity'], -$b['capacity'], $b['day'], $b['hour']]);

        return ['day' => $cells[0]['day'], 'hour' => $cells[0]['hour']];
    }
}
