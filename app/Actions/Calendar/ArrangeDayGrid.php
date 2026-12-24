<?php

declare(strict_types=1);

namespace App\Actions\Calendar;

use App\Domain\Booking\BookingState;

final class ArrangeDayGrid
{
    private const MAX_COLUMNS = 6;

    /**
     * @param  list<array{id: int, name: string, picture?: string, note?: string}>  $options
     * @param  list<array<string, mixed>>  $slots
     * @param  list<int>  $chosen
     * @param  list<array{string, string}>  $openings  opening intervals of the day, in order
     * @return array<string, mixed>
     */
    public function execute(array $options, array $slots, array $chosen, ?string $now, array $openings = []): array
    {
        $slotsByColumn = collect($slots)->groupBy(fn (array $slot): int => (int) ($slot['column_id'] ?? $slot['service_id']));
        $offered = collect($options)->keyBy('id');
        $minuteOf = static fn (string $time): int => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
        $nowMinute = $now === null ? null : $minuteOf($now);
        $openings = array_map(static fn (array $interval): array => array_map($minuteOf, $interval), $openings);
        $priorities = $slotsByColumn->map(fn ($column): int => $column->max(static function (array $slot) use ($nowMinute): int {
            if ($slot['bookings'] === []) {
                return 0;
            }

            $isRunning = $nowMinute !== null && $slot['startMinute'] <= $nowMinute && $nowMinute < $slot['endMinute']
                && array_any($slot['bookings'], fn (array $booking): bool => $booking['status'] === BookingState::STATUS_PAID);

            return $isRunning ? 2 : 1;
        }));
        $defaults = $offered->intersectByKeys($priorities)
            ->sortByDesc(fn (array $option): int => $priorities[$option['id']])->keys()->all();
        $selected = array_slice(array_values(array_intersect($chosen ?: $defaults, $offered->keys()->all())), 0, self::MAX_COLUMNS);
        $visible = $slotsByColumn->only($selected)->flatten(1);
        // The grid spans the opening hours, and further when a session starts earlier or ends later.
        $starts = $visible->pluck('startMinute')->merge(array_column($openings, 0));
        $closes = $visible->pluck('endMinute')->merge(array_column($openings, 1));
        $start = $starts->isEmpty() ? 8 * 60 : intdiv((int) $starts->min(), 60) * 60;
        $end = $closes->isEmpty() ? 22 * 60 : (int) ceil($closes->max() / 60) * 60;
        $hours = array_map(fn (int $minute): array => [
            'label' => sprintf('%02d.00', intdiv($minute, 60)),
            'offset' => $minute - $start,
        ], range($start, max($start, $end - 60), 60));

        $breaks = [];
        for ($index = 1; $index < count($openings); $index++) {
            if ($openings[$index][0] > $openings[$index - 1][1]) {
                $breaks[] = ['offset' => $openings[$index - 1][1] - $start, 'length' => $openings[$index][0] - $openings[$index - 1][1]];
            }
        }

        $columns = [];
        foreach ($selected as $id) {
            $track = [];
            $ends = [];
            foreach ($this->oneOfferAtATime($slotsByColumn->get($id, collect())->all()) as $slot) {
                $lane = 0;
                while (isset($ends[$lane]) && $ends[$lane] > $slot['startMinute']) {
                    $lane++;
                }
                $ends[$lane] = max($slot['endMinute'], $slot['startMinute'] + 25);
                $track[] = $slot + [
                    'offset' => $slot['startMinute'] - $start,
                    'length' => $slot['endMinute'] - $slot['startMinute'],
                    'lane' => $lane,
                ];
            }
            $columns[] = $offered[$id] + ['slots' => $track, 'lanes' => max(1, count($ends))];
        }

        return [
            'columns' => $columns,
            'options' => $options,
            'selected' => $selected,
            'hours' => $hours,
            'breaks' => $breaks,
            'minutes' => max(60, $end - $start),
            'nowOffset' => $nowMinute !== null && $nowMinute >= $start && $nowMinute < $end ? $nowMinute - $start : null,
        ];
    }

    /**
     * Services that share a unit offer overlapping empty hours. The unit is used once, so its column shows one empty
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
