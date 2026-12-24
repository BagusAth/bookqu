<?php

declare(strict_types=1);

namespace App\Domain\Schedule;

use App\Domain\Booking\BookingRules;
use App\Domain\Payment\PaymentState;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Service;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class ScheduleConflictRules
{
    /**
     * Check if a schedule slot conflicts (overlaps) with existing schedule slots for the same tenant and service.
     */
    public static function hasScheduleConflict(
        int $tenantId,
        int $serviceId,
        string $date,
        string $jamMulai,
        string $jamSelesai,
        ?int $excludeScheduleId = null
    ): bool {
        return app(TenantContext::class)->run($tenantId, fn (): bool => Schedule::query()
            ->where('idtenant', $tenantId)
            ->where('idlayanan', $serviceId)
            ->whereDate('tanggal', $date)
            ->where(function ($query) use ($jamMulai, $jamSelesai) {
                $query->where('jam_mulai', '<=', $jamSelesai)
                    ->where('jam_selesai', '>=', $jamMulai);
            })
            ->when($excludeScheduleId !== null, fn ($q) => $q->where('id', '!=', $excludeScheduleId))
            ->exists());
    }

    /**
     * Check if two time ranges overlap.
     */
    public static function hasTimeOverlap(string $startA, string $endA, string $startB, string $endB): bool
    {
        return $startA <= $endB && $endA >= $startB;
    }

    /**
     * Start and end times of the service's existing slots on one date.
     *
     * @return list<array{jam_mulai: string, jam_selesai: string}>
     */
    public static function slotTimesOnDate(int $tenantId, int $serviceId, string $date): array
    {
        return app(TenantContext::class)->run($tenantId, fn (): array => Schedule::query()
            ->where('idtenant', $tenantId)
            ->where('idlayanan', $serviceId)
            ->whereDate('tanggal', $date)
            ->get(['jam_mulai', 'jam_selesai'])
            ->map(fn (Schedule $slot): array => [
                'jam_mulai' => (string) $slot->jam_mulai,
                'jam_selesai' => (string) $slot->jam_selesai,
            ])
            ->values()
            ->all());
    }

    /**
     * `slotTimesOnDate` for a range of dates with one read, keyed by date. A date without slots has no key.
     *
     * @return array<string, list<array{jam_mulai: string, jam_selesai: string}>>
     */
    public static function slotTimesByDate(int $tenantId, int $serviceId, string $firstDate, string $lastDate): array
    {
        return app(TenantContext::class)->run($tenantId, function () use ($tenantId, $serviceId, $firstDate, $lastDate): array {
            $slots = [];
            foreach (Schedule::query()->where('idtenant', $tenantId)->where('idlayanan', $serviceId)
                ->whereBetween('tanggal', [$firstDate, $lastDate.' 23:59:59'])->get(['tanggal', 'jam_mulai', 'jam_selesai']) as $slot) {
                $slots[Carbon::parse($slot->tanggal)->toDateString()][] = ['jam_mulai' => (string) $slot->jam_mulai, 'jam_selesai' => (string) $slot->jam_selesai];
            }

            return $slots;
        });
    }

    /**
     * Whether a time range overlaps any of the given slots, with the same bounds as hasScheduleConflict().
     *
     * @param  list<array{jam_mulai: string, jam_selesai: string}>  $slots
     */
    public static function overlapsAny(array $slots, string $jamMulai, string $jamSelesai): bool
    {
        foreach ($slots as $slot) {
            if (self::hasTimeOverlap($slot['jam_mulai'], $slot['jam_selesai'], $jamMulai, $jamSelesai)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Bookings of the tenant on a date that still occupy their slot under the single
     * occupancy rule (INV-BOOK-03). A date with any of them cannot be closed (BQ-108).
     *
     * @return Collection<int, Booking>
     */
    public static function activeBookingsOnDate(int $tenantId, string $date): Collection
    {
        return app(TenantContext::class)->run($tenantId, fn (): Collection => Booking::with('layanan')
            ->where('bookings.idtenant', $tenantId)
            ->whereDate('bookings.tanggalbooking', $date)
            ->where(fn ($query) => BookingRules::applyOccupiesSlotCondition($query, 'bookings.'))
            ->orderBy('bookings.jam')
            ->orderBy('bookings.id')
            ->get());
    }

    /**
     * A slot can be deleted when no booking occupies it under the single occupancy rule
     * (INV-BOOK-03) and none of its bookings carries records to keep (INV-SCH-02).
     * Unpaid cancelled bookings and pending bookings past their payment deadline plus
     * settlement margin do not block it.
     */
    public static function canDeleteSchedule(Schedule $schedule): bool
    {
        return ! BookingRules::isSlotOccupied((int) $schedule->id)
            && ! self::hasRecordsToKeep($schedule);
    }

    /**
     * Whether deleting the slot would erase money history (INV-SCH-02, BR-CORE-011): bookings,
     * refunds and refund requests go with the slot. True when a booking of the slot belongs to
     * a settled payment, a refund or a refund request, directly or through its payment group.
     * Paid, completed and no-show bookings already block deletion through the occupancy rule.
     */
    public static function hasRecordsToKeep(Schedule $schedule): bool
    {
        return app(TenantContext::class)->run((int) $schedule->idtenant, fn (): bool => Booking::query()
            ->where('bookings.idtenant', $schedule->idtenant)
            ->where('bookings.idschedule', $schedule->id)
            ->where(fn ($query) => $query
                ->whereHas('payment', fn ($payment) => $payment->where('status', PaymentState::STATUS_SUKSES))
                ->orWhereExists(fn ($refunds) => $refunds->selectRaw('1')->from('refunds')
                    ->where(fn ($link) => $link->whereColumn('refunds.booking_id', 'bookings.id')
                        ->orWhereColumn('refunds.payment_id', 'bookings.idpayment')))
                ->orWhereExists(fn ($requests) => $requests->selectRaw('1')->from('refund_requests')
                    ->whereColumn('refund_requests.idtenant', 'bookings.idtenant')
                    ->where(fn ($link) => $link->whereColumn('refund_requests.booking_id', 'bookings.id')
                        ->orWhereColumn('refund_requests.idpayment', 'bookings.idpayment'))))
            ->exists());
    }
}
