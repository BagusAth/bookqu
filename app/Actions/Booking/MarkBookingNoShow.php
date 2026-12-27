<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Schedule\ClaimSlots;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Marks a paid booking whose session has ended as `no_show` (FR-BOOKING-020, ADR-0018).
 * The confirmed sessions of the same run change together, once the last of them has ended
 * (`BookingRules::outcomeFollowers`); payment, balance and refunds stay untouched.
 */
class MarkBookingNoShow
{
    /** @return array{success: bool, error?: string, booking?: Booking} */
    public function execute(Booking $booking): array
    {
        return app(TenantContext::class)->run((int) $booking->idtenant, fn (): array => DB::transaction(function () use ($booking): array {
            ClaimSlots::lockTenant((int) $booking->idtenant);
            $booking->refresh();

            if (! BookingState::canTransition($booking->status, BookingState::STATUS_NO_SHOW)) {
                return ['success' => false, 'error' => 'Hanya booking terkonfirmasi yang bisa ditandai tidak datang.'];
            }
            if ($booking->status === BookingState::STATUS_NO_SHOW) {
                return ['success' => true, 'booking' => $booking];
            }

            $followers = BookingRules::outcomeFollowers($booking, $booking->paymentGroup(), BookingState::STATUS_NO_SHOW);
            if (! BookingRules::sessionHasEnded([$booking->load('schedule'), ...$followers])) {
                return ['success' => false, 'error' => 'Booking baru bisa ditandai tidak datang setelah sesinya selesai.'];
            }
            if (BookingRules::hasUndecidedRequest($booking)) {
                return ['success' => false, 'error' => 'Putuskan dulu permintaan refund atau pembatalan untuk booking ini.'];
            }

            foreach ([$booking, ...$followers] as $index => $member) {
                $member->update(['status' => BookingState::STATUS_NO_SHOW]);
                BookingLog::record($member->id, BookingState::STATUS_NO_SHOW, 'Pelanggan tidak datang.', $index === 0 ? [] : ['follows_group' => true]);
            }

            return ['success' => true, 'booking' => $booking];
        }));
    }
}
