<?php

declare(strict_types=1);

namespace App\Domain\Notifications;

use App\Domain\Booking\BookingState;
use App\Domain\Booking\BookingTimeRange;
use App\Models\Booking;
use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

/** Which sessions the customer is reminded of by email one day ahead (BQ-207, D-039). */
final class SessionReminder
{
    /** The first reminder run of the day; a booking made after it was confirmed too recently to need a reminder. */
    public const FIRST_RUN_HOUR = 9;

    private const MINIMUM_HOURS_AHEAD = 24;

    public static function day(): CarbonImmutable
    {
        return CarbonImmutable::tomorrow('Asia/Jakarta');
    }

    /**
     * One reminder per payment and day; a booking without a payment stands alone. The date comes first, so the
     * receipts of one day and of all past days are index ranges.
     */
    public static function reference(Booking $booking): string
    {
        return self::day()->toDateString().':'.($booking->idpayment === null ? 'booking-'.$booking->id : 'payment-'.$booking->idpayment);
    }

    /**
     * A paid session of tomorrow whose customer left an email address. The booking decides: a booking recorded
     * without one has a payment that carries the address of the business.
     */
    public static function covers(Booking $booking): bool
    {
        return $booking->status === BookingState::STATUS_PAID && filled($booking->email)
            && Carbon::parse($booking->tanggalbooking)->toDateString() === self::day()->toDateString();
    }

    /** Whether the booking was made long enough ago for its confirmation to be worth repeating. */
    public static function madeInTime(Booking $booking): bool
    {
        if ($booking->created_at === null) {
            return true;
        }
        $slot = $booking->schedule;
        $start = BookingTimeRange::forBooking($booking, $slot instanceof Schedule ? $slot : null)->start;

        return $booking->created_at->lt(self::day()->subDay()->setTime(self::FIRST_RUN_HOUR, 0))
            && $booking->created_at->lte($start->subHours(self::MINIMUM_HOURS_AHEAD));
    }
}
