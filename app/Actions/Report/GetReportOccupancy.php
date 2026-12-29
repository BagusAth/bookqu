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
        $rated = $this->rateCells($slots);
        $busiest = $rated['busiest'];
        $quietest = $rated['quietest'];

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
                'rates' => array_map(fn (array $row): array => array_map($this->percent(...), $row), $rated['cells']),
                'seats' => array_map(fn (array $row): array => array_map(fn (array $cell): array => [$cell['taken'], $cell['capacity']], $row), $rated['cells']),
                'upcoming' => $rated['upcoming'],
                'untilNow' => $rated['untilNow'],
                'top' => $busiest !== null ? $this->percent($busiest) : 0,
                'quietest' => $quietest !== null && [$quietest['day'], $quietest['hour']] !== [$busiest['day'] ?? null, $busiest['hour'] ?? null]
                    ? [$quietest['day'], $quietest['hour']] : null,
                // Every cell as quiet as that one, so the map marks them all.
                'quietCells' => $rated['quietCells'],
                'quietHours' => self::hoursPerDay($rated['quietCells']),
            ],
            'busiestDay' => $busiest !== null ? self::DAYS[$busiest['day']] : null,
            'busiestHour' => $busiest !== null ? sprintf('%02d.00', $busiest['hour']) : null,
            'busiestRate' => $busiest !== null ? $this->percent($busiest) : null,
            'busiestTies' => $rated['busiestTies'],
            'quietestDay' => $quietest !== null ? self::DAYS[$quietest['day']] : null,
            'quietestHour' => $quietest !== null ? sprintf('%02d.00', $quietest['hour']) : null,
            'quietestRate' => $quietest !== null ? $this->percent($quietest) : null,
            'quietestTies' => $rated['ties'],
        ];
    }

    /**
     * Seats taken per weekday and start hour, the one measure behind the map, the busiest and the quietest
     * hour. Only slots that have started count, because a coming slot can still fill; a period without a
     * started slot shows what is booked so far and names no quietest hour (FR-VOUCHER-006, T-07). A slot
     * the owner closed without a booking was never on offer and is left out.
     *
     * Busiest and quietest are one cell each. Equal cells: the one with more seats on offer, then the earlier
     * day and hour. The quietest needs an open slot. `ties` and `busiestTies` count the other cells equal to that one,
     * `upcoming` holds the cells whose slots are all still to come.
     *
     * @param  Collection<int, Schedule>  $slots
     * @return array{cells: array<int, array<int, array{day: int, hour: int, taken: int, capacity: int, open: bool}>>, busiest: array{day: int, hour: int, taken: int, capacity: int, open: bool}|null, quietest: array{day: int, hour: int, taken: int, capacity: int, open: bool}|null, ties: int, busiestTies: int, quietCells: list<array{int, int}>, upcoming: array<int, array<int, true>>, untilNow: bool}
     */
    private function rateCells(Collection $slots): array
    {
        $now = CarbonImmutable::now();
        $offered = [];
        foreach ($slots as $slot) {
            $taken = (int) $slot->getAttribute('seats_taken');
            if ($slot->status !== 'tersedia' && $taken === 0) {
                continue;
            }
            $date = CarbonImmutable::parse($slot->tanggal);
            $offered[] = [
                'day' => $date->dayOfWeekIso,
                'hour' => (int) substr((string) $slot->jam_mulai, 0, 2),
                'taken' => $taken,
                'capacity' => max(1, (int) $slot->getAttribute('kapasitas')),
                'open' => $slot->status === 'tersedia',
                'started' => $date->setTimeFromTimeString(substr((string) $slot->jam_mulai, 0, 5))->lte($now),
            ];
        }
        $untilNow = in_array(true, array_column($offered, 'started'), true);

        $cells = [];
        $upcoming = [];
        foreach ($offered as $slot) {
            ['day' => $day, 'hour' => $hour] = $slot;
            if ($untilNow && ! $slot['started']) {
                $upcoming[$day][$hour] = true;

                continue;
            }
            $cells[$day][$hour] ??= ['day' => $day, 'hour' => $hour, 'taken' => 0, 'capacity' => 0, 'open' => false];
            $cells[$day][$hour]['taken'] += $slot['taken'];
            $cells[$day][$hour]['capacity'] += $slot['capacity'];
            $cells[$day][$hour]['open'] = $cells[$day][$hour]['open'] || $slot['open'];
        }
        foreach ($upcoming as $day => $hours) {
            $upcoming[$day] = array_diff_key($hours, $cells[$day] ?? []);
        }

        $fill = fn (array $cell): float => $cell['taken'] / $cell['capacity'];
        $ranked = array_merge(...array_values($cells));
        usort($ranked, fn (array $a, array $b): int => [$fill($b), $b['capacity'], $a['day'], $a['hour']] <=> [$fill($a), $a['capacity'], $b['day'], $b['hour']]);
        $busiest = ($ranked[0]['taken'] ?? 0) > 0 ? $ranked[0] : null;

        $quiet = $untilNow ? array_values(array_filter($ranked, fn (array $cell): bool => $cell['open'])) : [];
        usort($quiet, fn (array $a, array $b): int => [$fill($a), $b['capacity'], $a['day'], $a['hour']] <=> [$fill($b), $a['capacity'], $b['day'], $b['hour']]);
        $quietest = $quiet[0] ?? null;
        $quietCells = $quietest === null ? [] : array_values(array_filter($quiet, fn (array $cell): bool => $fill($cell) === $fill($quietest)));
        $ties = max(0, count($quietCells) - 1);
        $busiestTies = $busiest === null ? 0 : count(array_filter($ranked, fn (array $cell): bool => $fill($cell) === $fill($busiest))) - 1;

        return ['cells' => $cells, 'busiest' => $busiest, 'quietest' => $quietest, 'ties' => $ties, 'busiestTies' => $busiestTies,
            'quietCells' => array_map(fn (array $cell): array => [$cell['day'], $cell['hour']], $quietCells), 'upcoming' => $upcoming, 'untilNow' => $untilNow];
    }

    /**
     * The quiet hours in words, a line per day: "Kam 09, 18", and "Min 08 sampai 11" for three or more in a row.
     *
     * @param  list<array{int, int}>  $cells
     * @return list<string>
     */
    private static function hoursPerDay(array $cells): array
    {
        $days = [];
        foreach ($cells as [$day, $hour]) {
            $days[$day][] = $hour;
        }
        ksort($days);
        $lines = [];
        foreach ($days as $day => $hours) {
            sort($hours);
            $runs = [];
            foreach ($hours as $hour) {
                $last = array_key_last($runs);
                if ($last !== null && $runs[$last][1] === $hour - 1) {
                    $runs[$last][1] = $hour;
                } else {
                    $runs[] = [$hour, $hour];
                }
            }
            $lines[] = self::DAYS[$day].' '.implode(', ', array_map(fn (array $run): string => match ($run[1] - $run[0]) {
                0 => sprintf('%02d', $run[0]),
                1 => sprintf('%02d, %02d', $run[0], $run[1]),
                default => sprintf('%02d sampai %02d', $run[0], $run[1]),
            }, $runs));
        }

        return $lines;
    }

    /**
     * Whole percent of the seats taken; 0 only when nobody took one.
     *
     * @param  array{taken: int, capacity: int, ...}  $cell
     */
    private function percent(array $cell): int
    {
        return $cell['taken'] === 0 ? 0 : max(1, (int) round($cell['taken'] / $cell['capacity'] * 100));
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
}
