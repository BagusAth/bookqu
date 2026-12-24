<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Domain\Booking\BookingRules;
use App\Models\OpeningHour;
use App\Models\OwnerBlockedDate;
use App\Models\Staff;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * How full each person's working hours are in the coming seven days. "Taken" follows the single occupancy
 * rule (BookingRules, INV-BOOK-03); closed dates do not count as working time.
 */
final class GetStaffLoad
{
    public const DAYS = 7;

    /**
     * @param  Collection<int, Staff>  $staff
     * @return array{load: array<int, int>, closed: string|null} percent per staff id (absent without working hours), and the next closed date
     */
    public function execute(int $tenantId, Collection $staff): array
    {
        $today = CarbonImmutable::today('Asia/Jakarta');
        $last = $today->addDays(self::DAYS - 1);
        $busy = BookingRules::staffBusyRanges($tenantId, $staff->map(fn (Staff $member): int => (int) $member->id)->values()->all(), $today->toDateString(), $last->toDateString());
        $open = [];
        foreach (OpeningHour::where('idtenant', $tenantId)->get() as $interval) {
            $open[(int) $interval->day_of_week] = ($open[(int) $interval->day_of_week] ?? 0) + self::minutes((string) $interval->opens_at, (string) $interval->closes_at);
        }
        $closed = OwnerBlockedDate::where('idtenant', $tenantId)->whereBetween('tanggal', [$today->toDateString(), $last->endOfDay()->toDateTimeString()])
            ->orderBy('tanggal')->get()->map(fn (OwnerBlockedDate $blocked): string => CarbonImmutable::parse($blocked->tanggal)->toDateString())->all();

        $load = [];
        foreach ($staff as $member) {
            [$work, $taken] = [0, 0];
            for ($offset = 0; $offset < self::DAYS; $offset++) {
                $day = $today->addDays($offset);
                if (in_array($day->toDateString(), $closed, true)) {
                    continue;
                }
                $own = $member->working_hours[$day->dayOfWeekIso] ?? null;
                $work += $member->working_hours === null ? ($open[$day->dayOfWeekIso] ?? 0) : ($own === null ? 0 : self::minutes($own['start'], $own['end']));
                $sessions = [];
                foreach ($busy[(int) $member->id][$day->toDateString()] ?? [] as [$start, $end, $schedule]) {
                    $sessions[$schedule] = (int) $start->diffInMinutes($end);
                }
                $taken += array_sum($sessions);
            }
            if ($work > 0) {
                $load[(int) $member->id] = min(100, (int) round(100 * $taken / $work));
            }
        }

        return ['load' => $load, 'closed' => $closed === [] ? null : CarbonImmutable::parse($closed[0])->locale('id')->translatedFormat('l, j F')];
    }

    private static function minutes(string $start, string $end): int
    {
        $clock = fn (string $time): int => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);

        return max(0, $clock($end) - $clock($start));
    }
}
