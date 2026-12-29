<?php

declare(strict_types=1);

namespace App\Actions\Calendar;

/**
 * One day, one row per service or unit and time from left to right (owner-portal §8.2). Every row with an hour is shown:
 * more services make the grid taller, they are never left out.
 */
final class ArrangeDayGrid
{
    /** Room for the name of a session: an hour is at least this wide, and wider when sessions are short. */
    private const HOUR_WIDTH = 58;

    private const WIDEST_HOUR = 160;

    /**
     * @param  list<array{id: int, name: string, picture?: string, note?: string, active?: bool}>  $options
     * @param  list<array<string, mixed>>  $slots
     * @param  list<array{string, string}>  $openings  opening intervals of the day, in order
     * @return array<string, mixed>
     */
    public function execute(array $options, array $slots, ?string $now, array $openings = []): array
    {
        $slotsByRow = collect($slots)->groupBy(fn (array $slot): int => (int) ($slot['column_id'] ?? $slot['service_id']));
        $minuteOf = static fn (string $time): int => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
        $nowMinute = $now === null ? null : $minuteOf($now);
        $openings = array_map(static fn (array $interval): array => array_map($minuteOf, $interval), $openings);
        $shown = collect($options)->filter(fn (array $option): bool => $slotsByRow->has($option['id']))->values();
        $visible = $slotsByRow->only($shown->pluck('id')->all())->flatten(1);
        // The grid spans the opening hours, and further when a session starts earlier or ends later.
        $starts = $visible->pluck('startMinute')->merge(array_column($openings, 0));
        $closes = $visible->pluck('endMinute')->merge(array_column($openings, 1));
        $start = $starts->isEmpty() ? 8 * 60 : intdiv((int) $starts->min(), 60) * 60;
        $end = $closes->isEmpty() ? 22 * 60 : (int) ceil($closes->max() / 60) * 60;
        $hours = array_map(fn (int $minute): array => [
            'label' => sprintf('%02d.00', intdiv($minute, 60) % 24),
            'offset' => $minute - $start,
        ], range($start, max($start, $end - 60), 60));

        $breaks = [];
        for ($index = 1; $index < count($openings); $index++) {
            if ($openings[$index][0] > $openings[$index - 1][1]) {
                $breaks[] = ['offset' => $openings[$index - 1][1] - $start, 'length' => $openings[$index][0] - $openings[$index - 1][1]];
            }
        }

        $rows = $shown->map(function (array $option) use ($slotsByRow, $start): array {
            $track = [];
            $ends = [];
            foreach ($this->oneOfferAtATime($slotsByRow->get($option['id'])->all()) as $slot) {
                $lane = 0;
                while (isset($ends[$lane]) && $ends[$lane] > $slot['startMinute']) {
                    $lane++;
                }
                $ends[$lane] = $slot['endMinute'];
                $track[] = $slot + [
                    'offset' => $slot['startMinute'] - $start,
                    'length' => $slot['endMinute'] - $slot['startMinute'],
                    'lane' => $lane,
                ];
            }

            return $option + ['slots' => $track, 'lanes' => max(1, count($ends))];
        })->all();
        $shortest = max(15, (int) $visible->map(fn (array $slot): int => $slot['endMinute'] - $slot['startMinute'])->min());

        return [
            'rows' => $rows,
            // Open for business but without an hour on this day: named, so nobody has to wonder where it went.
            'idle' => collect($options)->filter(fn (array $option): bool => ($option['active'] ?? true) && ! $slotsByRow->has($option['id']))->pluck('name')->values()->all(),
            'states' => $this->countStates($visible->pluck('bookings')->flatten(1)->unique('url')->pluck('state')->countBy()->all()),
            'hours' => $hours,
            'breaks' => $breaks,
            'minutes' => max(60, $end - $start),
            'hourWidth' => (int) min(self::WIDEST_HOUR, max(self::HOUR_WIDTH, self::HOUR_WIDTH * 60 / $shortest)),
            'nowOffset' => $nowMinute !== null && $nowMinute >= $start && $nowMinute < $end ? $nowMinute - $start : null,
        ];
    }

    /**
     * Bookings per state in the order an owner reads them; states without a booking are left out.
     *
     * @param  array<string, int>  $counts
     * @return array<string, int>
     */
    private function countStates(array $counts): array
    {
        return array_filter(array_merge(array_fill_keys(['now', 'paid', 'due', 'pending', 'done', 'off', 'cancelled', 'lapsed'], 0), $counts));
    }

    /**
     * Services that share a unit offer overlapping empty hours. The unit is used once, so its row shows one empty
     * block and names the other services in `others`; an empty hour under a booking is left out.
     *
     * @param  array<int, array<string, mixed>>  $slots
     * @return list<array<string, mixed>>
     */
    private function oneOfferAtATime(array $slots): array
    {
        $ranked = collect($slots)->sortBy([
            fn (array $a, array $b): int => ($b['bookings'] !== []) <=> ($a['bookings'] !== []),
            fn (array $a, array $b): int => ($b['walkIn'] ?? false) <=> ($a['walkIn'] ?? false),
            fn (array $a, array $b): int => $a['startMinute'] <=> $b['startMinute'],
        ]);
        $shown = [];
        foreach ($ranked as $slot) {
            $covering = $slot['bookings'] !== [] || ! isset($slot['column_id']) ? null
                : array_find_key($shown, fn (array $other): bool => $other['startMinute'] < $slot['endMinute'] && $slot['startMinute'] < $other['endMinute']);
            if ($covering === null) {
                $shown[] = $slot + ['others' => []];
            } elseif ($shown[$covering]['bookings'] === [] && ($slot['walkIn'] ?? false)) {
                $shown[$covering]['others'][] = ['service' => $slot['service'], 'time' => $slot['time'], 'picture' => $slot['picture'], 'url' => $slot['walkInUrl']];
            }
        }

        return array_values(collect($shown)->sortBy('startMinute')->all());
    }
}
