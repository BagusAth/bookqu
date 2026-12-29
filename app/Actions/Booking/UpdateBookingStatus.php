<?php

namespace App\Actions\Booking;

use App\Actions\Payment\PaymentLifecycle;
use App\Actions\Schedule\ClaimSlots;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Payment\PaymentRules;
use App\Domain\Payment\PaymentState;
use App\Domain\Payment\PaymentTransition;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Payment;
use App\Notifications\BookingStatusChangedOwnerNotification;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UpdateBookingStatus
{
    public function __construct(
        protected CancelBooking $cancelBooking,
        protected PaymentLifecycle $paymentLifecycle,
        protected MarkBookingNoShow $markBookingNoShow,
        protected GetBookingTimeRanges $ranges,
    ) {}

    /**
     * Update booking status (used primarily by owner). `completed` and `no_show` also apply to the
     * other sessions of the same run of hours (`BookingRules::outcomeFollowers`).
     *
     * @param  string  $newStatus  'paid'|'completed'|'cancelled'|'no_show'
     * @param  string  $actor  'owner'
     * @param  bool  $notify  false for bulk and automatic completion (FR-BOOKING-024/025), which report one result instead of one mail per booking
     * @param  string  $settlementMethod  how the customer paid at the business, one of PaymentState::SETTLEMENT_METHODS
     * @param  bool  $wholeRun  false when the caller decides itself which other sessions of the run are completed (CompleteBookings)
     * @return array{success: bool, error?: string, booking?: Booking}
     */
    public function execute(Booking $booking, string $newStatus, string $actor = 'owner', ?string $reason = null, bool $notify = true, string $settlementMethod = PaymentState::METODE_CASH, bool $wholeRun = true): array
    {
        if ($newStatus === BookingState::STATUS_CANCELLED) {
            return $this->cancelBooking->execute($booking, $actor, $reason);
        }
        if ($newStatus === BookingState::STATUS_NO_SHOW) {
            return $this->markBookingNoShow->execute($booking);
        }

        return app(TenantContext::class)->run((int) $booking->idtenant, fn (): array => DB::transaction(function () use ($booking, $newStatus, $actor, $notify, $settlementMethod, $wholeRun): array {
            ClaimSlots::lockTenant((int) $booking->idtenant);
            $booking->refresh();

            return $this->updateLocked($booking, $newStatus, $actor, $notify, $settlementMethod, $wholeRun);
        }));
    }

    /** The line in the booking history. */
    public static function logText(string $status): string
    {
        return $status === BookingState::STATUS_COMPLETED ? 'Ditandai selesai.' : 'Booking dikonfirmasi.';
    }

    /** @return array{success: bool, error?: string, booking?: Booking} */
    private function updateLocked(Booking $booking, string $newStatus, string $actor, bool $notify, string $settlementMethod, bool $wholeRun): array
    {
        if (! BookingState::canTransition($booking->status, $newStatus)) {
            return ['success' => false, 'error' => 'Status booking ini “'.BookingState::formatLabel($booking->status).'”, jadi tidak bisa diubah menjadi “'.BookingState::formatLabel($newStatus).'”.'];
        }
        $changes = $booking->status !== $newStatus;
        $payment = $booking->payment;
        if ($booking->idpayment !== null && ! $payment instanceof Payment) {
            return ['success' => false, 'error' => 'Pembayaran booking tidak tersedia.'];
        }
        if ($payment instanceof Payment) {
            if ((int) $payment->idtenant !== (int) $booking->idtenant) {
                return ['success' => false, 'error' => 'Pembayaran booking tidak tersedia.'];
            }
            $holdEnd = BookingRules::onlinePaymentHoldEnd($booking, $payment);
            if ($holdEnd !== null) {
                return ['success' => false, 'error' => 'Menunggu pembayaran online, berakhir '.$holdEnd->setTimezone('Asia/Jakarta')->format('H.i').' WIB.'];
            }
            if (PaymentRules::hasProviderLink($payment)
                && ($booking->status === BookingState::STATUS_PENDING || $payment->status !== PaymentState::STATUS_SUKSES)) {
                return ['success' => false, 'error' => 'Pembayaran online tidak dapat dicatat lunas secara manual.'];
            }
        }

        if ($newStatus === BookingState::STATUS_COMPLETED && $booking->status !== BookingState::STATUS_COMPLETED
            && ! BookingRules::sessionHasStarted($this->ranges->execute([$booking])['timeRange'])) {
            return ['success' => false, 'error' => 'Booking baru bisa ditandai selesai setelah sesinya dimulai.'];
        }

        if ($newStatus === BookingState::STATUS_COMPLETED && $booking->status !== BookingState::STATUS_COMPLETED
            && BookingRules::hasUndecidedRequest($booking)) {
            return ['success' => false, 'error' => 'Putuskan dulu permintaan refund atau pembatalan untuk booking ini.'];
        }

        // Marking paid or completed records an open payment as settled by the owner for the
        // whole payment group (ADR-0004 decision 6); a slot of a group is never settled alone.
        if (in_array($newStatus, [BookingState::STATUS_PAID, BookingState::STATUS_COMPLETED], true)
            && $payment instanceof Payment && $payment->status !== PaymentState::STATUS_SUKSES) {
            $settlement = $this->paymentLifecycle->transition(
                $payment,
                PaymentTransition::SettledByOwner,
                $settlementMethod
            );

            if ($settlement->status() !== PaymentState::STATUS_SUKSES) {
                return [
                    'success' => false,
                    'error' => 'Pembayaran untuk booking ini tidak dapat dicatat lunas.',
                ];
            }

            $booking->refresh();
        }

        if ($booking->status !== $newStatus) {
            $booking->update(['status' => $newStatus]);
            BookingLog::record($booking->id, $newStatus, self::logText($newStatus));
        }

        if (in_array($newStatus, [BookingState::STATUS_PAID, BookingState::STATUS_COMPLETED], true) && ! $booking->booking_code) {
            $booking->assignBookingCode();
        }

        // The checks above on the payment and on undecided requests hold for every booking of the payment.
        if ($wholeRun && $changes && $newStatus === BookingState::STATUS_COMPLETED) {
            foreach (BookingRules::outcomeFollowers($booking, $booking->paymentGroup(), $newStatus) as $follower) {
                $follower->update(['status' => $newStatus]);
                BookingLog::record($follower->id, $newStatus, self::logText($newStatus), ['follows_group' => true]);
                $follower->assignBookingCode();
            }
        }

        DB::afterCommit(function () use ($booking, $newStatus, $actor, $notify, $changes): void {
            if (! $notify || ! $changes) {
                return;
            }

            // Notifikasi perubahan status
            try {
                $booking->load(['tenant.user', 'layanan']);
                $owner = $booking->tenant?->user;
                if ($owner) {
                    $owner->notify(new BookingStatusChangedOwnerNotification(
                        $booking,
                        $newStatus,
                        ['updated_by' => $actor]
                    ));
                }
            } catch (\Throwable $e) {
                Log::warning('UpdateBookingStatus: Notification failed', ['exception_type' => $e::class, 'booking_id' => $booking->id]);
            }
        });

        return ['success' => true, 'booking' => $booking];
    }
}
