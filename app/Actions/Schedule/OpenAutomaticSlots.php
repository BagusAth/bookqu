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
use Throwable;

/**
 * Opens the missing slots of every service that switched on automatic opening (FR-SCHEDULE-015): every
 * night, and right after the owner saves opening hours or switches it on for a service (BQ-191).
 * BulkCreateSchedules writes them, so the tenant lock, the duplicate check and closed dates stay in
 * one place. Opening starts tomorrow and is part of every plan, so an ended plan (Basic) keeps it.
 */
final class OpenAutomaticSlots
{
    /** Furthest day ahead the system opens slots (D-026). */
    public const HORIZON_DAYS = 30;

    public function __construct(private BulkCreateSchedules $bulkCreateSchedules) {}

    /**
     * Open right after the owner saved something. The settings are already stored, so a failure here is
     * reported and never undoes or refuses the save; the nightly run opens what is missing.
     *
     * @return ?int number of slots created, null when opening failed
     */
    public function afterSaving(Tenant $tenant, ?Service $service = null): ?int
    {
        // For one service: only when it was just added, switched on or made active again.
        if ($service !== null && ! ($service->auto_open_slots && $service->is_active
            && ($service->wasRecentlyCreated || $service->wasChanged(['auto_open_slots', 'is_active'])))) {
            return 0;
        }

        try {
            return $this->execute($tenant, serviceId: $service === null ? null : (int) $service->id);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /** The end of the success message after `afterSaving`. */
    public static function notice(?int $opened): string
    {
        return match ($opened) {
            null => ' Slot otomatis belum bisa dibuka sekarang dan dicoba lagi malam ini.',
            0 => '',
            default => ' '.number_format($opened, 0, ',', '.').' slot dibuka mulai besok.',
        };
    }

    /**
     * @param  ?int  $serviceId  only this service of the tenant; null for all of them
     * @return int number of slots created
     */
    public function execute(Tenant $tenant, ?Carbon $today = null, ?int $serviceId = null): int
    {
        // BulkCreateSchedules reads tenant-scoped models; run inside this tenant like bookings:expire-payments.
        $context = app(TenantContext::class);
        $previous = $context->getTenantId();
        $context->setTenantId((int) $tenant->id);
        try {
            return $this->open($tenant, $today, $serviceId);
        } finally {
            $context->setTenantId($previous);
        }
    }

    private function open(Tenant $tenant, ?Carbon $today, ?int $serviceId): int
    {
        $today = ($today ?? Carbon::today('Asia/Jakarta'))->copy()->startOfDay();

        $services = Service::query()->where('idtenant', $tenant->id)
            ->where('auto_open_slots', true)->where('is_active', true)
            ->when($serviceId !== null, fn ($query) => $query->whereKey($serviceId))->get();
        if ($services->isEmpty()) {
            return 0;
        }

        $hours = OpeningHour::query()->where('idtenant', $tenant->id)
            ->orderBy('opens_at')->get()->groupBy('day_of_week');
        $horizon = min(self::HORIZON_DAYS, $tenant->slot_open_days_ahead ?? self::HORIZON_DAYS, BookingRules::maximumAdvanceDays($tenant));

        // Offset 0: of today's shift only the part after midnight, which belongs to tomorrow.
        $days = [];
        for ($offset = 0; $offset <= $horizon; $offset++) {
            $date = $today->copy()->addDays($offset);
            foreach ($hours->get($date->dayOfWeekIso, collect()) as $interval) {
                if ($offset === 0 && (ShiftHours::minutes((string) $interval->opens_at, (string) $interval->closes_at)[1] ?? 0) <= ShiftHours::DAY_MINUTES) {
                    continue;
                }
                $days[$date->toDateString()][] = ['start' => substr((string) $interval->opens_at, 0, 5), 'end' => substr((string) $interval->closes_at, 0, 5)];
            }
        }

        $created = 0;
        foreach ($services as $service) {
            $created += $this->bulkCreateSchedules->openDays($tenant, $service, $days, max(5, (int) $service->durasi), $today->copy()->addDay()->toDateString());
        }

        return $created;
    }
}
