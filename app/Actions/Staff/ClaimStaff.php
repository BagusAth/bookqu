<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Actions\Booking\EvictStalePendingBookings;
use App\Actions\Schedule\SlotClaimRefused;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Booking\BookingTimeRange;
use App\Domain\Booking\StaffRoster;
use App\Domain\Schedule\SlotRefusal;
use App\Models\Booking;
use App\Models\Schedule;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Gives a claimed slot, or every slot of one checkout, to one free staff member (D-032 point 9). Runs after
 * ClaimSlots in the same transaction: the tenant lock taken there makes two bookings of one person, also for
 * different services, wait for each other.
 */
final class ClaimStaff
{
    public function __construct(private EvictStalePendingBookings $evictStalePendingBookings) {}

    /**
     * @param  iterable<Schedule>  $schedules  the locked schedules
     * @return ?int the staff id, or null when the service needs nobody
     *
     * @throws SlotClaimRefused
     */
    public function execute(StaffRoster $roster, iterable $schedules): ?int
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('ClaimStaff must run inside the booking operation\'s transaction.');
        }
        if (! $roster->required) {
            return null;
        }

        $schedules = collect($schedules)->values();
        $first = $schedules->first();
        $staffId = $roster->pick($schedules);
        if ($staffId === null || ! $first instanceof Schedule) {
            throw new SlotClaimRefused(SlotRefusal::StaffBusy, $first?->id, substr((string) $first?->jam_mulai, 0, 5));
        }

        app(TenantContext::class)->run((int) $first->idtenant, fn () => $this->releaseExpiredHolds($staffId, $schedules->all()));

        return $staffId;
    }

    /**
     * An expired hold of this person on another slot at the same time no longer counts as busy. Close it now, so
     * a late payment cannot bring it back beside the new booking.
     *
     * @param  list<Schedule>  $schedules
     */
    private function releaseExpiredHolds(int $staffId, array $schedules): void
    {
        $range = fn (Schedule $slot): BookingTimeRange => BookingTimeRange::forSlot(Carbon::parse($slot->tanggal)->toDateString(), (string) $slot->jam_mulai, (string) $slot->jam_selesai);
        $claimed = array_map($range, $schedules);
        $stale = Booking::query()->where('idstaff', $staffId)->where('status', BookingState::STATUS_PENDING)
            ->whereNot(fn ($query) => BookingRules::applyOccupiesSlotCondition($query, 'bookings.'))
            ->with('schedule')->get()
            ->filter(function (Booking $booking) use ($claimed, $range): bool {
                if (! $booking->schedule instanceof Schedule) {
                    return false;
                }
                $held = $range($booking->schedule);

                return array_any($claimed, fn (BookingTimeRange $slot): bool => $held->start < $slot->end && $slot->start < $held->end);
            });

        $this->evictStalePendingBookings->execute($stale->pluck('idschedule')->map(fn ($id): int => (int) $id)->unique()->values()->all());
    }
}
