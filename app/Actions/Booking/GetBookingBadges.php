<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Models\Booking;
use App\Models\Payment;
use App\Support\StatusBadge;
use Illuminate\Support\Collection;

/**
 * The status label of bookings on every owner page, so a booking whose payment time has ended reads the
 * same on Beranda, Kalender, Booking, Pelanggan and in the search (BQ-191). One query for all of them;
 * load `payment` first.
 */
final class GetBookingBadges
{
    /**
     * @param  Collection<int, Booking>  $bookings  bookings of this tenant
     * @return array<int, array{0: string, 1: string}> label and tone by booking id
     */
    public function execute(int $tenantId, Collection $bookings): array
    {
        $held = BookingRules::heldPendingIds($tenantId, array_values($bookings
            ->filter(fn (Booking $booking): bool => $booking->status === BookingState::STATUS_PENDING)
            ->map(fn (Booking $booking): int => (int) $booking->id)->all()));

        $badges = [];
        foreach ($bookings as $booking) {
            $payment = $booking->status === BookingState::STATUS_PENDING ? $booking->payment : null;
            $badges[(int) $booking->id] = StatusBadge::forBooking((string) $booking->status, in_array((int) $booking->id, $held, true),
                $payment instanceof Payment ? (string) $payment->status : null);
        }

        return $badges;
    }
}
