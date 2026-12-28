<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Booking\BookingTimeRange;
use App\Models\Booking;
use App\Models\Payment;
use App\Support\StatusBadge;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * The status label of bookings on every owner page, so a booking whose payment time has ended reads the
 * same on Beranda, Kalender, Booking, Pelanggan and in the search (BQ-191), and so does a session that is over
 * and not marked yet (BQ-214). Two queries for all of them; load `payment` first.
 */
final class GetBookingBadges
{
    public function __construct(private GetBookingTimeRanges $ranges) {}

    /**
     * @param  Collection<int, Booking>  $bookings  bookings of this tenant
     * @return array<int, array{0: string, 1: string}> label and tone by booking id
     */
    public function execute(int $tenantId, Collection $bookings): array
    {
        $held = BookingRules::heldPendingIds($tenantId, array_values($bookings
            ->filter(fn (Booking $booking): bool => $booking->status === BookingState::STATUS_PENDING)
            ->map(fn (Booking $booking): int => (int) $booking->id)->all()));

        $now = Carbon::now('Asia/Jakarta');
        $confirmed = $bookings->filter(fn (Booking $booking): bool => $booking->status === BookingState::STATUS_PAID);
        $ranges = $confirmed->isEmpty() ? [] : $this->ranges->execute($confirmed)['sessionRanges'];

        $badges = [];
        foreach ($bookings as $booking) {
            $payment = $booking->status === BookingState::STATUS_PENDING ? $booking->payment : null;
            $badges[(int) $booking->id] = StatusBadge::forBooking((string) $booking->status, in_array((int) $booking->id, $held, true),
                $payment instanceof Payment ? (string) $payment->status : null,
                isset($ranges[(int) $booking->id]) && self::hasEnded($ranges[(int) $booking->id], $now));
        }

        return $badges;
    }

    /** Without a slot the end is unknown: over once its date has passed, as in the tab "Perlu tindakan". */
    private static function hasEnded(BookingTimeRange $range, Carbon $now): bool
    {
        return $range->end !== null ? $range->end->lte($now) : $range->start->toDateString() < $now->toDateString();
    }
}
