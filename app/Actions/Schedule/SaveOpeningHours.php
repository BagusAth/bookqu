<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Domain\Schedule\ShiftHours;
use App\Models\OpeningHour;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Replace a tenant's weekly opening hours and how far ahead slots may be opened
 * (FR-SCHEDULE-011). Opening hours open slots only for services with automatic opening
 * (FR-SCHEDULE-015, D-026); the switch here sets it for every active service.
 */
class SaveOpeningHours
{
    private const array DAYS = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public function __construct(private OpenAutomaticSlots $openAutomaticSlots) {}

    /**
     * @param  array<int, list<array{opens_at: string, closes_at: string}>>  $days  intervals by ISO weekday (1 = Monday)
     * @param  ?bool  $autoOpenSlots  The page-level "Buka slot otomatis" switch (FR-SCHEDULE-015): on or off for every
     *                                active service of the tenant; null leaves each service's own choice.
     * @return ?int slots opened right away for the services that open automatically; null when that failed
     */
    public function execute(Tenant $tenant, array $days, ?int $slotOpenDaysAhead, ?bool $autoOpenSlots = null): ?int
    {
        $rows = [];
        $week = [];
        foreach ($days as $day => $intervals) {
            foreach ($intervals as $interval) {
                $opens = substr($interval['opens_at'], 0, 5);
                $closes = ShiftHours::closing(substr($interval['closes_at'], 0, 5), $opens);
                $minutes = ShiftHours::minutes($opens, $closes);
                if ($minutes === null) {
                    throw ValidationException::withMessages([
                        "days.$day" => 'Jam buka dan jam tutup '.self::DAYS[(int) $day].' tidak boleh sama.',
                    ]);
                }
                $offset = ((int) $day - 1) * ShiftHours::DAY_MINUTES;
                $week[] = ['day' => (int) $day, 'start' => $offset + $minutes[0], 'end' => $offset + $minutes[1]];
                $rows[] = ['idtenant' => $tenant->id, 'day_of_week' => (int) $day, 'opens_at' => $opens.':00', 'closes_at' => $closes.':00'];
            }
        }

        $this->refuseOverlap($week);

        app(TenantContext::class)->run((int) $tenant->id, fn () => DB::transaction(function () use ($tenant, $rows, $slotOpenDaysAhead, $autoOpenSlots): void {
            OpeningHour::query()->where('idtenant', $tenant->id)->delete();
            foreach ($rows as $row) {
                OpeningHour::create($row);
            }
            $tenant->forceFill(['slot_open_days_ahead' => $slotOpenDaysAhead])->save();
            if ($autoOpenSlots !== null) {
                Service::query()->where('idtenant', $tenant->id)->where('is_active', true)
                    ->update(['auto_open_slots' => $autoOpenSlots]);
            }
        }));

        return $this->openAutomaticSlots->afterSaving($tenant);
    }

    /**
     * Intervals may not overlap, also not when one runs past midnight into the next weekday. The week repeats,
     * so Sunday's tail is compared with Monday.
     *
     * @param  list<array{day: int, start: int, end: int}>  $week  minutes since Monday 00:00
     */
    private function refuseOverlap(array $week): void
    {
        $nextWeek = array_map(fn (array $interval): array => [
            'day' => $interval['day'], 'start' => $interval['start'] + 7 * ShiftHours::DAY_MINUTES, 'end' => $interval['end'] + 7 * ShiftHours::DAY_MINUTES,
        ], $week);
        $previous = null;
        foreach (collect([...$week, ...$nextWeek])->sortBy('start') as $interval) {
            if ($previous !== null && $interval['start'] < $previous['end']) {
                throw ValidationException::withMessages(['days.'.$interval['day'] => $previous['day'] === $interval['day']
                    ? 'Jam buka '.self::DAYS[$interval['day']].' tidak boleh tumpang tindih.'
                    : 'Jam buka '.self::DAYS[$interval['day']].' tumpang tindih dengan '.self::DAYS[$previous['day']].', yang tutup lewat tengah malam.']);
            }
            $previous = $interval;
        }
    }
}
