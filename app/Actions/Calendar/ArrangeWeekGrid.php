<?php

declare(strict_types=1);

namespace App\Actions\Calendar;

use Carbon\CarbonImmutable;

/**
 * Seven days, one row per service (owner-portal §8.2): in every cell the hours of that day as a thin strip, the number
 * of bookings and the hours still free. Names stand in the cell that is opened, so a busy week stays readable.
 */
final class ArrangeWeekGrid
{
    /** A cell names this many free hours; more are counted. */
    private const NAMED_HOURS = 2;

    /** A session this long has room for its start hour in the strip of a phone. */
    private const NAMED_MINUTES = 90;

    /**
     * @param  array<string, array<string, mixed>>  $days  from GetOwnerCalendarData, by date
     * @param  list<array{id: int, name: string, picture: string, note: string, active: bool}>  $services
     * @param  string  $offer  which slots without a booking are shown: 'Tersedia' or 'Ditutup'
     * @return array{rows: list<array<string, mixed>>, idle: list<string>, states: list<string>, hours: string, ticks: list<array{label: string, left: float}>, now: ?float} `states` are the marks in use, `hours` the span of every strip, `ticks` its hours and `now` the present time in it, both in percent
     */
    public function execute(array $days, array $services, string $offer = 'Tersedia'): array
    {
        $shown = array_map(fn (array $day): array => array_values(array_filter($day['slots'],
            fn (array $slot): bool => $slot['bookings'] !== [] || $slot['state'] === $offer)), $days);
        $all = array_merge(...array_values($shown));
        $start = $all === [] ? 8 * 60 : intdiv(min(array_column($all, 'startMinute')), 60) * 60;
        // A session past midnight is cut at the end of its day.
        $end = $all === [] ? 17 * 60 : min(24 * 60, max($start + 60, (int) ceil(max(array_column($all, 'endMinute')) / 60) * 60));

        $slots = array_map(fn (array $list): array => collect($list)->groupBy('service_id')->all(), $shown);
        $bookings = array_map(fn (array $day): array => collect($day['weekBookings'])->groupBy('service_id')->all(), $days);
        $offered = array_map(fn (array $day): array => array_fill_keys(array_column($day['slots'], 'service_id'), true), $days);

        $rows = [];
        $idle = [];
        foreach ($services as $service) {
            $cells = [];
            foreach ($days as $date => $day) {
                $cells[$date] = $this->cell(
                    collect($slots[$date][$service['id']] ?? [])->all(),
                    collect($bookings[$date][$service['id']] ?? [])->all(),
                    isset($offered[$date][$service['id']]), $start, $end);
            }
            if (array_any($cells, fn (array $cell): bool => $cell['open'] || $cell['bookings'] !== [])) {
                $rows[] = $service + ['cells' => $cells];
            } elseif ($service['active']) {
                $idle[] = $service['name'];
            }
        }

        $marks = collect($rows)->flatMap(fn (array $row): array => array_merge(...array_column(array_values($row['cells']), 'bars')))->pluck('state')->unique()->all();
        $clock = fn (int $minute): string => sprintf('%02d.00', intdiv($minute, 60));

        $scale = 100 / ($end - $start);
        $ticks = [['label' => $clock($start), 'left' => 0.0]];
        for ($minute = (intdiv($start, 240) + 1) * 240; $minute < $end; $minute += 240) {
            // Too near the first or the last hour the words would lie over each other.
            if (($minute - $start) * $scale >= 14 && ($end - $minute) * $scale >= 6) {
                $ticks[] = ['label' => $clock($minute), 'left' => round(($minute - $start) * $scale, 2)];
            }
        }
        $time = CarbonImmutable::now();
        $now = $time->hour * 60 + $time->minute;

        return ['rows' => $rows, 'idle' => $idle, 'states' => array_values($marks), 'hours' => $clock($start).' sampai '.$clock($end),
            'ticks' => $ticks, 'now' => $now >= $start && $now <= $end ? round(($now - $start) * $scale, 2) : null];
    }

    /**
     * @param  array<int, array<string, mixed>>  $slots  with a booking, or without one and to be shown
     * @param  array<int, array<string, mixed>>  $bookings  every booking of the service on the day, cancelled ones too
     * @return array{open: bool, count: int, bars: list<array{state: string, left: float, width: float, hour: ?string}>, free: list<array<string, mixed>>, freeLabel: ?string, bookings: array<int, array<string, mixed>>, items: list<array<string, mixed>>}
     */
    private function cell(array $slots, array $bookings, bool $open, int $start, int $end): array
    {
        $free = array_values(array_filter($slots, fn (array $slot): bool => $slot['bookings'] === []));
        $taken = array_filter($slots, fn (array $slot): bool => $slot['bookings'] !== []);
        $scale = 100 / ($end - $start);
        $starts = array_map(fn (array $slot): string => str_replace(':', '.', $slot['start']), $free);
        $items = [
            ...array_map(fn (array $booking): array => ['at' => $booking['time'], 'booking' => $booking, 'slot' => null], $bookings),
            ...array_map(fn (array $slot): array => ['at' => $slot['start'], 'booking' => null, 'slot' => $slot], $free),
        ];
        usort($items, fn (array $a, array $b): int => $a['at'] <=> $b['at']);

        return [
            'open' => $open,
            'count' => count(array_filter($bookings, fn (array $booking): bool => $booking['counts'])),
            // Free hours first, so a booking that overlaps one lies over it.
            'bars' => array_map(fn (array $slot): array => [
                'state' => $slot['blockState'] ?? ($slot['closed'] ? 'closed' : 'free'),
                'left' => round(($slot['startMinute'] - $start) * $scale, 2),
                'width' => round((min($end, $slot['endMinute']) - $slot['startMinute']) * $scale, 2),
                'hour' => $slot['startMinute'] % 60 === 0 && $slot['endMinute'] - $slot['startMinute'] >= self::NAMED_MINUTES ? sprintf('%02d', intdiv($slot['startMinute'], 60)) : null,
            ], [...$free, ...$taken]),
            'free' => $free,
            'freeLabel' => match (true) {
                $free === [] => null,
                count($free) <= self::NAMED_HOURS => implode(', ', $starts),
                default => count($free).' slot',
            },
            'bookings' => $bookings,
            'items' => $items,
        ];
    }
}
