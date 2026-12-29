<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Models\Booking;
use App\Models\BookingLog;

/**
 * The reason the business wrote for its customer when it cancelled (D-047). Reasons from before the form said that the
 * customer reads them carry no mark and stay with the business.
 */
final class GetCancellationReason
{
    public const SHARED = 'reason_for_customer';

    public function execute(Booking $booking): ?string
    {
        $log = BookingLog::where('booking_id', $booking->id)->where('event', 'cancelled')->latest('id')->first();
        $metadata = (array) $log?->getAttribute('metadata');

        return $log !== null && ($metadata[self::SHARED] ?? false) === true && filled($log->description) ? (string) $log->description : null;
    }
}
