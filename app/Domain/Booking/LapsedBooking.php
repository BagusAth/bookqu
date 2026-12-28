<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Domain\Payment\PaymentState;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;

/**
 * "Waktu bayar habis": still pending, never paid, and no longer holding its slot (BookingRules::heldPendingIds). The hour
 * can be booked again, so such a booking is shown but not counted as a booking of its day.
 */
final class LapsedBooking
{
    /**
     * @param  Collection<int, Booking>  $bookings  bookings of this tenant; load `payment` first
     * @return list<int>
     */
    public static function ids(int $tenantId, Collection $bookings): array
    {
        $unpaid = $bookings->filter(fn (Booking $booking): bool => $booking->status === BookingState::STATUS_PENDING
            && ! ($booking->payment instanceof Payment && $booking->payment->status === PaymentState::STATUS_SUKSES))
            ->map(fn (Booking $booking): int => (int) $booking->id)->values()->all();

        return array_values(array_diff($unpaid, BookingRules::heldPendingIds($tenantId, $unpaid)));
    }

    /**
     * Leaves the same bookings out of a query on `bookings`.
     *
     * @template TQuery of Builder|QueryBuilder
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    public static function exclude(mixed $query): mixed
    {
        return $query->where(function ($kept): void {
            $kept->where('bookings.status', '!=', BookingState::STATUS_PENDING)
                ->orWhere(fn ($held) => BookingRules::applyOccupiesSlotCondition($held))
                ->orWhereExists(fn ($paid) => $paid->selectRaw('1')->from('payments')
                    ->whereColumn('payments.id', 'bookings.idpayment')->where('payments.status', PaymentState::STATUS_SUKSES));
        });
    }
}
