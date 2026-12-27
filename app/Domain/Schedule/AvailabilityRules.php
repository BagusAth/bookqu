<?php

declare(strict_types=1);

namespace App\Domain\Schedule;

use App\Domain\Booking\BookingRules;
use App\Domain\Booking\StaffRoster;
use App\Models\Booking;
use App\Models\OwnerBlockedDate;
use App\Models\Schedule;
use App\Models\Service;
use App\Support\DateIs;
use App\Support\TenantContext;
use Carbon\Carbon;
use DateTimeInterface;

class AvailabilityRules
{
    public const STATUS_AVAILABLE = 'AVAILABLE';

    public const STATUS_BOOKED = 'BOOKED';

    public const STATUS_BLOCKED = 'BLOCKED';

    public const STATUS_UNAVAILABLE = 'UNAVAILABLE';

    /**
     * Check if a schedule slot is currently available for booking.
     */
    public static function isSlotAvailable(
        Schedule $schedule,
        ?DateTimeInterface $now = null,
        int|array|null $excludeBookingId = null
    ): bool {
        return self::getSlotAvailabilityStatus($schedule, $now, $excludeBookingId) === self::STATUS_AVAILABLE;
    }

    /**
     * Determine slot availability status: AVAILABLE, BOOKED, BLOCKED, or UNAVAILABLE.
     * Derived from refusal(), the one rule shared by listings and locked claims.
     */
    public static function getSlotAvailabilityStatus(
        Schedule $schedule,
        ?DateTimeInterface $now = null,
        int|array|null $excludeBookingId = null
    ): string {
        return self::refusal($schedule, $now, $excludeBookingId)?->availabilityStatus() ?? self::STATUS_AVAILABLE;
    }

    /**
     * Why a schedule slot cannot be booked now, or null when it can (ADR-0005 decision 1).
     * Checks, in order: ownership and requested date (when given), slot status, closed
     * date, past time, service and fulfillment eligibility, room for the participants
     * (capacity, ADR-0017), unit conflicts (FR-UNIT-003), a free staff member (D-032 point 9).
     *
     * @param  ?array<string, list<array{0: Carbon, 1: Carbon, 2: int}>>  $unitBusy  Preloaded read-only listing data; locked claims use live queries.
     * @param  ?StaffRoster  $staff  Preloaded roster, or the one of the chosen staff member; null reads the service's roster.
     */
    public static function refusal(
        Schedule $schedule,
        ?DateTimeInterface $now = null,
        int|array|null $excludeBookingId = null,
        ?int $tenantId = null,
        ?int $serviceId = null,
        ?string $date = null,
        int $participants = 1,
        ?int $seatsTaken = null,
        ?array $unitBusy = null,
        ?bool $dateBlocked = null,
        ?StaffRoster $staff = null,
    ): ?SlotRefusal {
        $now = $now ? Carbon::instance($now) : Carbon::now('Asia/Jakarta');

        if ($tenantId !== null && (int) $schedule->idtenant !== $tenantId) {
            return SlotRefusal::ForeignTenant;
        }

        if ($serviceId !== null && (int) $schedule->idlayanan !== $serviceId) {
            return SlotRefusal::ForeignService;
        }

        $slotDate = Carbon::parse($schedule->tanggal, 'Asia/Jakarta')->toDateString();

        if ($date !== null && $slotDate !== $date) {
            return SlotRefusal::WrongDate;
        }

        if ($schedule->status !== 'tersedia') {
            return SlotRefusal::NotOpen;
        }

        if ($dateBlocked ?? self::isDateBlocked((int) $schedule->idtenant, $slotDate)) {
            return SlotRefusal::DateClosed;
        }

        if (Carbon::parse($slotDate.' '.$schedule->jam_mulai, 'Asia/Jakarta')->lessThanOrEqualTo($now)) {
            return SlotRefusal::Past;
        }

        $service = $schedule->relationLoaded('layanan')
            ? $schedule->layanan
            : app(TenantContext::class)->run((int) $schedule->idtenant, fn (): ?Service => Service::find($schedule->idlayanan));

        if (! $service instanceof Service || (int) $service->idtenant !== (int) $schedule->idtenant
            || ! $service->is_active || ! $service->hasActiveFulfillment()) {
            return SlotRefusal::ServiceUnavailable;
        }

        $capacity = $seatsTaken === null ? null : BookingRules::capacityFrom($service->kapasitas);
        if (! BookingRules::hasRoomFor((int) $schedule->id, $participants, $excludeBookingId, $seatsTaken, $capacity)) {
            return BookingRules::hasRoomFor((int) $schedule->id, 1, $excludeBookingId, $seatsTaken, $capacity)
                ? SlotRefusal::NotEnoughRoom : SlotRefusal::Occupied;
        }

        $unitConflict = $unitBusy === null ? BookingRules::unitConflict($schedule, $excludeBookingId)
            : BookingRules::slotHitsBusyUnit($unitBusy, (int) $schedule->id, $slotDate, (string) $schedule->jam_mulai, (string) $schedule->jam_selesai);
        if ($unitConflict) {
            return SlotRefusal::UnitBusy;
        }

        $staff ??= StaffRoster::forService((int) $schedule->idtenant, (int) $schedule->idlayanan, $slotDate, $slotDate, $excludeBookingId);
        if (! $staff->canServe($slotDate, (string) $schedule->jam_mulai, (string) $schedule->jam_selesai)) {
            return SlotRefusal::StaffBusy;
        }

        return null;
    }

    /**
     * Whether a pending booking that lost its hold can still take its own slot: the slot and
     * date are open, the participants fit and no unit is in use elsewhere. The start time and
     * later service changes do not count, because the customer already paid for this session.
     */
    public static function canStillHold(Booking $booking): bool
    {
        $schedule = Schedule::find($booking->idschedule);

        return $schedule instanceof Schedule
            && $schedule->status === 'tersedia'
            && ! self::isDateBlocked((int) $schedule->idtenant, Carbon::parse($schedule->tanggal)->toDateString())
            && BookingRules::hasRoomFor((int) $schedule->id, (int) $booking->peserta, $booking->id)
            && ! BookingRules::unitConflict($schedule, $booking->id);
    }

    /**
     * Check if a specific date is blocked by the owner.
     */
    public static function isDateBlocked(int $tenantId, string $date): bool
    {
        return app(TenantContext::class)->run($tenantId, fn (): bool => OwnerBlockedDate::query()
            ->where('idtenant', $tenantId)
            ->where(DateIs::on('tanggal', $date))
            ->exists());
    }

    /**
     * Check if a schedule time has already passed for today.
     */
    public static function isSlotPast(string $date, string $time, string $timezone = 'Asia/Jakarta'): bool
    {
        $now = Carbon::now($timezone);
        $slotDateTime = Carbon::parse($date.' '.$time, $timezone);

        return $slotDateTime->lessThanOrEqualTo($now);
    }
}
