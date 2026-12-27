<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Models\Service;
use App\Models\Tenant;
use App\Support\RequestMemo;
use Carbon\Carbon;

/**
 * Slot runway per active service for the Jam Buka & Harga header (owner-portal §8.8,
 * AC-JBH-05): the last date customers can still book, and a warning when that is less than
 * seven days away or no free slot exists in the next seven days. Free means bookable under the
 * single availability rule (GetAvailableSchedules, INV-SCH-01).
 */
class GetSlotRunway
{
    public const WARNING_DAYS = 7;

    /** Why a service needs attention: no slot ever opened, none in the coming week, all taken, or the last slot is near. */
    public const REASON_UNOPENED = 'unopened';

    public const REASON_NO_SLOTS = 'no_slots';

    public const REASON_TAKEN = 'taken';

    public const REASON_ENDING = 'ending';

    public function __construct(private GetAvailableSchedules $availability) {}

    /**
     * @return list<array{service_id: int, service: string, open_until: ?string, warning: bool, reason: ?string, next_open: ?string, auto_open: bool}>
     */
    public function execute(Tenant $tenant): array
    {
        return RequestMemo::remember('slot-runway:'.$tenant->id, fn (): array => $this->read($tenant));
    }

    /**
     * @return list<array{service_id: int, service: string, open_until: ?string, warning: bool, reason: ?string, next_open: ?string, auto_open: bool}>
     */
    private function read(Tenant $tenant): array
    {
        $today = Carbon::today('Asia/Jakarta');
        $weekEnd = $today->copy()->addDays(self::WARNING_DAYS - 1)->toDateString();
        $warningDate = $today->copy()->addDays(self::WARNING_DAYS)->toDateString();
        $result = [];

        $services = Service::query()->where('idtenant', $tenant->id)->where('is_active', true)->orderBy('namalayanan')->get();

        $availability = $this->availability->getDateAvailabilityByService($tenant, $services->map(fn (Service $service): int => (int) $service->id)->values()->all());

        foreach ($services as $service) {
            $days = collect($availability[(int) $service->id]);
            $openDates = $days
                ->filter(fn (array $day): bool => $day['available_slots'] > 0)
                ->pluck('date');

            $openUntil = $openDates->max();
            $hasSlotThisWeek = $openDates->contains(fn (string $date): bool => $date <= $weekEnd);

            $warning = ! $hasSlotThisWeek || $openUntil === null || $openUntil < $warningDate;
            $opened = $days->where('is_blocked', false)->pluck('date');
            $reason = match (true) {
                ! $warning => null,
                $hasSlotThisWeek => self::REASON_ENDING,
                $opened->contains(fn (string $date): bool => $date <= $weekEnd) => self::REASON_TAKEN,
                $openUntil === null && $opened->isEmpty() => self::REASON_UNOPENED,
                default => self::REASON_NO_SLOTS,
            };

            $result[] = [
                'service_id' => (int) $service->id,
                'service' => (string) $service->namalayanan,
                'open_until' => $openUntil,
                'warning' => $warning,
                'reason' => $reason,
                'next_open' => $openDates->min(),
                'auto_open' => (bool) $service->auto_open_slots,
            ];
        }

        return $result;
    }
}
