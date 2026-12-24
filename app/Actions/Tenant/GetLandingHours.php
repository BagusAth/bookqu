<?php

declare(strict_types=1);

namespace App\Actions\Tenant;

use App\Domain\Schedule\AvailabilityRules;
use App\Domain\Schedule\ShiftHours;
use App\Models\OpeningHour;
use App\Models\Tenant;
use Carbon\CarbonImmutable;

/**
 * The opening hours of a business in the visitor's words (D-036): today's status in the business's time, the week, the same week with equal
 * days grouped, and the share of the day for a drawing. A closed date counts as closed today.
 */
final class GetLandingHours
{
    private const string TIMEZONE = 'Asia/Jakarta';

    private const array DAYS = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    /**
     * @return array{
     *     week: list<array{day: string, label: ?string, today: bool, bars: list<array{left: float, width: float, label: string}>}>,
     *     groups: list<array{days: string, label: string, today: bool}>,
     *     today: ?array{open: bool, label: string, status: string, from: string, until: string, progress: float}
     * }
     */
    public function execute(Tenant $tenant): array
    {
        $shifts = [];
        foreach (OpeningHour::query()->where('idtenant', $tenant->id)->orderBy('day_of_week')->orderBy('opens_at')->get() as $row) {
            $minutes = ShiftHours::minutes((string) $row->opens_at, (string) $row->closes_at);
            if ($minutes !== null) {
                $shifts[(int) $row->day_of_week][] = $minutes;
            }
        }
        if ($shifts === []) {
            return ['week' => [], 'groups' => [], 'today' => null];
        }

        $now = CarbonImmutable::now(self::TIMEZONE);
        $first = min(array_map(fn (array $day): int => $day[0][0], $shifts));
        $last = max(array_map(fn (array $day): int => max(array_column($day, 1)), $shifts));
        [$start, $length] = [max(0, $first - 60), max(60, $last + 60 - max(0, $first - 60))];

        $week = [];
        foreach (self::DAYS as $number => $day) {
            $open = $shifts[$number] ?? [];
            $week[] = [
                'day' => $day,
                'label' => $open === [] ? null : implode(', ', array_map(self::range(...), $open)),
                'today' => $number === $now->dayOfWeekIso,
                'bars' => array_map(fn (array $shift): array => [
                    'left' => round(($shift[0] - $start) / $length * 100, 2),
                    'width' => round(($shift[1] - $shift[0]) / $length * 100, 2),
                    'label' => self::range($shift),
                ], $open),
            ];
        }

        return [
            'week' => $week,
            'groups' => $this->groups($week),
            'today' => $this->today($shifts[$now->dayOfWeekIso] ?? [], $now, AvailabilityRules::isDateBlocked((int) $tenant->id, $now->toDateString())),
        ];
    }

    /**
     * @param  list<array{0: int, 1: int}>  $shifts
     * @return array{open: bool, label: string, status: string, from: string, until: string, progress: float}
     */
    private function today(array $shifts, CarbonImmutable $now, bool $isBlocked): array
    {
        if ($shifts === [] || $isBlocked) {
            return ['open' => false, 'label' => 'Tutup', 'status' => 'Hari ini tutup', 'from' => '', 'until' => '', 'progress' => 0.0];
        }

        $label = implode(', ', array_map(self::range(...), $shifts));
        [$from, $until] = [$shifts[0][0], max(array_column($shifts, 1))];

        return [
            'open' => true,
            'label' => $label,
            'status' => 'Buka hari ini, '.$label,
            'from' => self::clock($from),
            'until' => self::clock($until),
            'progress' => max(0.04, min(0.96, ($now->hour * 60 + $now->minute - $from) / max(1, $until - $from))),
        ];
    }

    /**
     * @param  list<array{day: string, label: ?string, today: bool, ...}>  $week
     * @return list<array{days: string, label: string, today: bool}>
     */
    private function groups(array $week): array
    {
        $groups = [];
        foreach ($week as $day) {
            $label = $day['label'] ?? 'Tutup';
            $last = array_key_last($groups);
            if ($last !== null && $groups[$last]['label'] === $label) {
                $groups[$last]['to'] = $day['day'];
                $groups[$last]['today'] = $groups[$last]['today'] || $day['today'];
            } else {
                $groups[] = ['from' => $day['day'], 'to' => $day['day'], 'label' => $label, 'today' => $day['today']];
            }
        }

        return array_map(fn (array $group): array => [
            'days' => count($groups) === 1 ? 'Setiap hari' : ($group['from'] === $group['to'] ? $group['from'] : $group['from'].'–'.$group['to']),
            'label' => $group['label'],
            'today' => $group['today'],
        ], $groups);
    }

    /** @param array{0: int, 1: int} $shift */
    private static function range(array $shift): string
    {
        return $shift[1] - $shift[0] === ShiftHours::DAY_MINUTES && $shift[0] === 0 ? '24 jam' : self::clock($shift[0]).'–'.self::clock($shift[1]);
    }

    /** 1440 stays "24.00"; later times belong to the next day. */
    private static function clock(int $minutes): string
    {
        $minutes = $minutes > ShiftHours::DAY_MINUTES ? $minutes - ShiftHours::DAY_MINUTES : $minutes;

        return sprintf('%02d.%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
