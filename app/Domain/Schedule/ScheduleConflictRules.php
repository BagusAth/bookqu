<?php

declare(strict_types=1);

namespace App\Domain\Schedule;

use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingTimeRange;
use App\Domain\Payment\PaymentState;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Service;
use App\Support\DateIs;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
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
        $range = BookingTimeRange::forSlot($date, $jamMulai, $jamSelesai);

        return self::overlapsAny(self::slotRanges($tenantId, $serviceId, $date, $date, $excludeScheduleId), $range->start, $range->end ?? $range->start);
    }

    /**
     * Check if two time ranges overlap.
     */
    public static function hasTimeOverlap(string $startA, string $endA, string $startB, string $endB): bool
    {
        return $startA <= $endB && $endA >= $startB;
    }

    /**
     * Time ranges of the service's existing slots that can touch the dates, per date on which they start:
     * the day before is included because a slot may end after midnight.
     *
     * @return array<string, list<array{0: int, 1: int}>> start and end timestamps
     */
    public static function slotRanges(int $tenantId, int $serviceId, string $firstDate, string $lastDate, ?int $excludeScheduleId = null): array
    {
        $ranges = [];
        $slots = app(TenantContext::class)->run($tenantId, fn (): Collection => Schedule::query()
            ->where('idtenant', $tenantId)
            ->where('idlayanan', $serviceId)
            ->whereBetween('tanggal', [
                CarbonImmutable::parse($firstDate)->subDay()->toDateString(),
                CarbonImmutable::parse($lastDate)->addDay()->toDateString().' 23:59:59',
            ])
            ->when($excludeScheduleId !== null, fn ($query) => $query->where('id', '!=', $excludeScheduleId))
            ->get(['tanggal', 'jam_mulai', 'jam_selesai']));
        foreach ($slots as $slot) {
            $date = CarbonImmutable::parse($slot->tanggal)->toDateString();
            $range = BookingTimeRange::forSlot($date, (string) $slot->jam_mulai, (string) $slot->jam_selesai);
            $ranges[$date][] = [$range->start->getTimestamp(), ($range->end ?? $range->start)->getTimestamp()];
        }

        return $ranges;
    }

    /**
     * Whether a new slot overlaps an existing one, also across midnight.
     *
     * @param  array<string, list<array{0: int, 1: int}>>  $ranges  from slotRanges()
     */
    public static function overlapsAny(array $ranges, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        [$from, $to] = [$start->getTimestamp(), $end->getTimestamp()];
        foreach ([-1, 0, 1] as $day) {
            foreach ($ranges[$start->addDays($day)->toDateString()] ?? [] as [$busyFrom, $busyTo]) {
                if ($from < $busyTo && $busyFrom < $to) {
                    return true;
                }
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
            ->where(DateIs::on('bookings.tanggalbooking', $date))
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
