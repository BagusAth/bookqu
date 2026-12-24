<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Domain\Booking\BookingRules;
use App\Domain\Schedule\ShiftHours;
use App\Models\OpeningHour;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\TenantContext;
use Carbon\Carbon;

/**
 * Opens the missing slots of every service that switched on automatic opening (FR-SCHEDULE-015).
 * Each opening interval of each day goes through BulkCreateSchedules, so the tenant lock, the
 * duplicate check, closed dates, the days-ahead limit and the plan check stay in one place.
 */
final class OpenAutomaticSlots
{
    /** Furthest day ahead the system opens slots (D-026). */
    public const HORIZON_DAYS = 30;

    public function __construct(private BulkCreateSchedules $bulkCreateSchedules) {}

    /** @return int number of slots created */
    public function execute(Tenant $tenant, ?Carbon $today = null): int
    {
        // BulkCreateSchedules reads tenant-scoped models; run inside this tenant like bookings:expire-payments.
        $context = app(TenantContext::class);
        $previous = $context->getTenantId();
        $context->setTenantId((int) $tenant->id);
        try {
            return $this->open($tenant, $today);
        } finally {
            $context->setTenantId($previous);
        }
    }

    private function open(Tenant $tenant, ?Carbon $today): int
    {
        $today = ($today ?? Carbon::today('Asia/Jakarta'))->copy()->startOfDay();

        $services = Service::query()->where('idtenant', $tenant->id)
            ->where('auto_open_slots', true)->where('is_active', true)->get();
        if ($services->isEmpty()) {
            return 0;
        }

        $hours = OpeningHour::query()->where('idtenant', $tenant->id)
            ->orderBy('opens_at')->get()->groupBy('day_of_week');
        $horizon = min(self::HORIZON_DAYS, $tenant->slot_open_days_ahead ?? self::HORIZON_DAYS, BookingRules::maximumAdvanceDays($tenant));

        $created = 0;
        // Offset 0: of today's shift only the part after midnight, which belongs to tomorrow.
        $tomorrow = $today->copy()->addDay()->toDateString();
        for ($offset = 0; $offset <= $horizon; $offset++) {
            $date = $today->copy()->addDays($offset);
            foreach ($hours->get($date->dayOfWeekIso, collect()) as $interval) {
                if ($offset === 0 && (ShiftHours::minutes((string) $interval->opens_at, (string) $interval->closes_at)[1] ?? 0) <= ShiftHours::DAY_MINUTES) {
                    continue;
                }
                foreach ($services as $service) {
                    $result = $this->bulkCreateSchedules->execute($tenant, [
                        'jenisslot' => 'harian',
                        'idlayanan' => (int) $service->id,
                        'tanggal' => $date->toDateString(),
                        'jammulai' => substr((string) $interval->opens_at, 0, 5),
                        'jamselesai' => substr((string) $interval->closes_at, 0, 5),
                        'intervalslot' => max(5, (int) $service->durasi),
                        'slot_sejak' => $tomorrow,
                    ]);
                    $created += $result['created_count'];
                }
            }
        }

        return $created;
    }
}
