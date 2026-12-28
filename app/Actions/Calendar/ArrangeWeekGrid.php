<?php

declare(strict_types=1);

namespace App\Actions\Calendar;

/**
 * Seven days on one time scale (owner-portal §8.3): sessions with a booking side by side in at most two lanes, and the
 * free hours beside them. What does not fit is counted in one block that leads to the day, so a busy week stays readable.
 */
final class ArrangeWeekGrid
{
    /** A session shorter than this still takes this much room, so it can be read and pressed. */
    private const MIN_MINUTES = 30;

    private const OUTSIDE_PER_DAY = 2;

    /**
     * @param  array<string, array<string, mixed>>  $days  from GetOwnerCalendarData, by date
     * @param  string  $offer  which slots without a booking are shown: 'Tersedia' or 'Ditutup'
     * @return array{hours: list<array{label: string, offset: int}>, minutes: int, shortest: int, nowOffset: ?int, hasOutside: bool, days: array<string, array<string, mixed>>}
     */
    public function execute(array $days, string $today, string $now, string $offer = 'Tersedia'): array
    {
        $shown = array_map(fn (array $day): array => array_values(array_filter($day['slots'],
            fn (array $slot): bool => $slot['bookings'] !== [] || $slot['state'] === $offer)), $days);
        $all = array_merge(...array_values($shown));
        // A session past midnight is cut at the end of its day.
        $start = $all === [] ? 8 * 60 : intdiv(min(array_column($all, 'startMinute')), 60) * 60;
        $end = $all === [] ? 17 * 60 : min(24 * 60, max($start + 60, (int) ceil(max(array_column($all, 'endMinute')) / 60) * 60));
        $nowMinute = (int) substr($now, 0, 2) * 60 + (int) substr($now, 3, 2);

        $grid = [];
        foreach ($days as $date => $day) {
            $grid[$date] = $this->day($shown[$date], $start, $end) + [
                'outside' => array_slice($day['bookings'], 0, self::OUTSIDE_PER_DAY),
                'outsideMore' => max(0, count($day['bookings']) - self::OUTSIDE_PER_DAY),
            ];
        }

        return [
            'hours' => array_map(fn (int $minute): array => ['label' => sprintf('%02d.00', intdiv($minute, 60)), 'offset' => $minute - $start], range($start, $end - 60, 60)),
            'minutes' => $end - $start,
            'shortest' => $all === [] ? 60 : (int) min(array_map(fn (array $slot): int => $slot['endMinute'] - $slot['startMinute'], $all)),
            'nowOffset' => isset($days[$today]) && $nowMinute >= $start && $nowMinute < $end ? $nowMinute - $start : null,
            'hasOutside' => array_any($grid, fn (array $day): bool => $day['outside'] !== []),
            'days' => $grid,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $slots
     * @return array{sessions: list<array<string, mixed>>, more: list<array<string, mixed>>, offers: list<array<string, mixed>>}
     */
    private function day(array $slots, int $start, int $end): array
    {
        usort($slots, fn (array $a, array $b): int => [$a['startMinute'], $a['endMinute']] <=> [$b['startMinute'], $b['endMinute']]);
        $place = fn (array $slot): array => $slot + [
            'from' => $slot['startMinute'],
            'to' => min($end, max($slot['endMinute'], $slot['startMinute'] + self::MIN_MINUTES)),
        ];
        $booked = array_map($place, array_values(array_filter($slots, fn (array $slot): bool => $slot['bookings'] !== [])));
        $offers = $this->offers(array_map($place, array_values(array_filter($slots, fn (array $slot): bool => $slot['bookings'] === []))));
        $overlap = fn (array $a, array $b): bool => $a['from'] < $b['to'] && $b['from'] < $a['to'];

        [$sessions, $more] = [[], []];
        foreach ($this->clusters($booked) as $cluster) {
            $beside = array_any($cluster, fn (array $slot): bool => array_any($offers, fn (array $offer): bool => $overlap($slot, $offer)));
            $freeAt = [0, 0];
            $crowded = [];
            $placed = [];
            foreach ($cluster as $slot) {
                $lane = match (true) {
                    $freeAt[0] <= $slot['from'] => 0,
                    $freeAt[1] <= $slot['from'] => 1,
                    default => null,
                };
                if ($lane === null) {
                    $crowded[] = $slot;

                    continue;
                }
                $freeAt[$lane] = $slot['to'];
                $placed[] = ['lane' => $lane] + $slot;
            }
            // With more than two at once, the second lane becomes one block that counts the rest.
            if ($crowded !== []) {
                $rest = [...array_filter($placed, fn (array $slot): bool => $slot['lane'] === 1), ...$crowded];
                $placed = array_filter($placed, fn (array $slot): bool => $slot['lane'] === 0);
                usort($rest, fn (array $a, array $b): int => $a['from'] <=> $b['from']);
                foreach ($this->clusters($rest) as $group) {
                    $more[] = ['from' => $group[0]['from'], 'to' => max(array_column($group, 'to')), 'count' => count($group), 'lane' => 1, 'lanes' => 2, 'beside' => $beside];
                }
            }
            $lanes = $crowded !== [] || array_any($placed, fn (array $slot): bool => $slot['lane'] === 1) ? 2 : 1;
            foreach ($placed as $slot) {
                $sessions[] = ['lanes' => $lanes, 'beside' => $beside] + $slot;
            }
        }
        $offers = array_map(fn (array $offer): array => ['beside' => array_any($booked, fn (array $slot): bool => $overlap($slot, $offer))] + $offer, $offers);
        $offset = fn (array $block): array => ['offset' => $block['from'] - $start, 'length' => $block['to'] - $block['from']] + $block;

        return ['sessions' => array_map($offset, $sessions), 'more' => array_map($offset, $more), 'offers' => array_map($offset, $offers)];
    }

    /**
     * One free block at a time: the other services that are free in the same hours are named in its panel.
     *
     * @param  list<array<string, mixed>>  $slots  in order of start
     * @return list<array<string, mixed>>
     */
    private function offers(array $slots): array
    {
        $offers = [];
        foreach ($slots as $slot) {
            $last = array_key_last($offers);
            if ($last === null || $slot['from'] >= $offers[$last]['to']) {
                $offers[] = $slot + ['others' => [], 'othersLabel' => 'Layanan lain yang juga kosong', 'also' => 0];

                continue;
            }
            $offers[$last]['also']++;
            if ($slot['walkIn']) {
                $offers[$last]['others'][] = ['service' => $slot['service'], 'time' => $slot['time'], 'picture' => $slot['picture'], 'url' => $slot['walkInUrl']];
            }
        }

        return $offers;
    }

    /**
     * Blocks that overlap directly or through one another belong together.
     *
     * @param  list<array<string, mixed>>  $slots  in order of start
     * @return list<non-empty-list<array<string, mixed>>>
     */
    private function clusters(array $slots): array
    {
        $clusters = [];
        $until = -1;
        foreach ($slots as $slot) {
            if ($slot['from'] >= $until) {
                $clusters[] = [];
            }
            $clusters[count($clusters) - 1][] = $slot;
            $until = max($until, $slot['to']);
        }

        return $clusters;
    }
}
