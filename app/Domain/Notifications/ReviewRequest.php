<?php

declare(strict_types=1);

namespace App\Domain\Notifications;

use App\Domain\Booking\BookingState;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Whose customer is asked for a review by email: the day after the last session of a visit (BQ-216, D-047). */
final class ReviewRequest
{
    public const FIRST_RUN_HOUR = 10;

    public static function day(): CarbonImmutable
    {
        return CarbonImmutable::yesterday('Asia/Jakarta');
    }

    /** One request per payment; a booking without a payment stands alone. The date comes first, as in the reminder. */
    public static function reference(Booking $booking): string
    {
        return self::day()->toDateString().':'.($booking->idpayment === null ? 'booking-'.$booking->id : 'payment-'.$booking->idpayment);
    }

    /**
     * A visit waits for its review when a session was completed, none is still to come and none has a review.
     *
     * @param  Collection<int, Booking>  $bookings  every booking of the visit
     */
    public static function waits(Collection $bookings): bool
    {
        return $bookings->contains('status', BookingState::STATUS_COMPLETED)
            && ! $bookings->contains(fn (Booking $booking): bool => in_array($booking->status, [BookingState::STATUS_PENDING, BookingState::STATUS_PAID], true)
                || $booking->review()->exists());
    }
}
