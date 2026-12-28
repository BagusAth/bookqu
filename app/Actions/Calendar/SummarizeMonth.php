<?php

declare(strict_types=1);

namespace App\Actions\Calendar;

use Carbon\CarbonImmutable;

/** What stands beside the month (owner-portal §8.3): how many bookings, the busiest days and the days without a slot. */
final class SummarizeMonth
{
    private const BUSIEST = 3;

    /**
     * @param  array<string, array<string, mixed>>  $days  the days of one month from GetOwnerCalendarData, by date
     * @param  bool  $allSlots  whether the days hold every slot; with a filter on state nothing is said about missing slots
     * @return array{month: string, bookings: int, text: string, busiest: list<array{date: string, number: int, label: string, occupancy: int, booked: int}>, empty: ?array{title: string, from: ?string}}
     */
    public function execute(array $days, string $today, bool $allSlots): array
    {
        $first = CarbonImmutable::parse((string) array_key_first($days))->locale('id');
        $month = $first->translatedFormat('F');
        $filled = array_filter($days, fn (array $day): bool => $day['booked'] > 0);
        $busiest = array_filter($days, fn (array $day): bool => $day['closed'] === null && $day['occupancy'] > 0);
        uasort($busiest, fn (array $a, array $b): int => [$b['occupancy'], $b['booked'], $a['number']] <=> [$a['occupancy'], $a['booked'], $b['number']]);
        $busiest = array_slice($busiest, 0, self::BUSIEST, true);

        return [
            'month' => $month,
            'bookings' => array_sum(array_column($days, 'booked')),
            'text' => match (count($filled)) {
                0 => 'Belum ada booking di bulan ini.',
                1 => 'Semuanya di tanggal '.reset($filled)['number'].' '.$month.'.',
                default => 'Terisi '.count($filled).' hari, mulai '.reset($filled)['number'].' '.$month.'.',
            },
            'busiest' => array_map(fn (string $date, array $day): array => ['date' => $date, 'number' => $day['number'], 'label' => $day['label'], 'occupancy' => $day['occupancy'], 'booked' => $day['booked']], array_keys($busiest), $busiest),
            'empty' => $allSlots ? $this->withoutSlots($days, $first->translatedFormat('M'), $today) : null,
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $days
     * @return array{title: string, from: ?string}|null `from` is the first such day that can still be opened
     */
    private function withoutSlots(array $days, string $month, string $today): ?array
    {
        $without = array_filter($days, fn (array $day): bool => $day['total'] === 0 && $day['closed'] === null);
        if ($without === []) {
            return null;
        }
        $numbers = array_column($without, 'number');
        [$from, $to] = [min($numbers), max($numbers)];

        return [
            'title' => match (true) {
                $from === $to => $from.' '.$month.' tanpa jam',
                $to - $from + 1 === count($numbers) => $from.' sampai '.$to.' '.$month.' tanpa jam',
                default => count($numbers).' hari tanpa jam',
            },
            'from' => array_find(array_keys($without), fn (string $date): bool => $date >= $today),
        ];
    }
}
