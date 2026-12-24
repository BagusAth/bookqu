<?php

declare(strict_types=1);

namespace App\Actions\Payment\Lifecycle;

use App\Actions\Booking\BookingPricingReservations;
use App\Actions\CustomerAccess\RequestManagementDelivery;
use App\Actions\Payout\TenantBalanceLedger;
use App\Actions\Subscription\NotifyBookingQuota;
use App\Domain\Booking\BookingState;
use App\Domain\Payment\PaymentRules;
use App\Domain\Payment\PaymentTransition;
use App\Domain\Schedule\AvailabilityRules;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\UsageLog;
use App\Models\User;
use App\Notifications\NewBookingOwnerNotification;
use App\Support\PaymentMethodLabel;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Booking-group adapter: a booking payment pays for every booking that carries its id.
 */
class BookingGroupConsequences implements PaymentConsequences
{
    public function accepts(PaymentTransition $transition): bool
    {
        return true;
    }

    public function canDeliver(Payment $payment): bool
    {
        $group = $this->lockGroup($payment);
        if ($group->contains(fn (Booking $booking) => $booking->status === BookingState::STATUS_CANCELLED)) {
            return false;
        }

        // Past its deadline plus margin an online payment no longer holds the slot, so the
        // slot may have been closed or its place given away in the meantime (BR-PAY-001).
        return ! PaymentRules::isReclaimable($payment) || ! PaymentRules::hasProviderLink($payment)
            || $group->every(fn (Booking $booking) => $booking->status !== BookingState::STATUS_PENDING
                || AvailabilityRules::canStillHold($booking));
    }

    public function deliver(Payment $payment, PaymentTransition $transition): void
    {
        app(BookingPricingReservations::class)->finish($payment, paid: true);
        $paidBookings = [];

        foreach ($this->lockGroup($payment) as $booking) {
            if ($booking->status === BookingState::STATUS_PENDING) {
                $booking->update(['status' => BookingState::STATUS_PAID]);
                BookingLog::record($booking->id, 'payment_success', $transition === PaymentTransition::SettledByOwner
                    ? 'Ditandai lunas, dibayar di tempat ('.PaymentMethodLabel::for($payment->metode).').'
                    : 'Pembayaran dicatat.');

                if (! $booking->booking_code) {
                    $booking->assignBookingCode();
                    $booking->refresh();
                }

                if ($transition === PaymentTransition::ProviderSucceeded) {
                    try {
                        UsageLog::record($booking->idtenant, 'booking');
                    } catch (\Exception $e) {
                        Log::error('Gagal catat usage log booking', ['exception_type' => $e::class, 'booking_id' => $booking->id]);
                    }
                }

                $paidBookings[] = $booking;
            } elseif ($booking->status === BookingState::STATUS_PAID) {
                $paidBookings[] = $booking;
            }
        }

        if ($paidBookings === []) {
            return;
        }

        if ($transition === PaymentTransition::ProviderSucceeded) {
            // Money collected by the platform becomes the owner's balance, minus the fees (BQ-015, ADR-0025)
            app(TenantBalanceLedger::class)->creditPaidBooking($payment);
            app(RequestManagementDelivery::class)->execute($payment, 'confirmed');
        }

        DB::afterCommit(function () use ($paidBookings, $payment, $transition) {
            if ($transition === PaymentTransition::ProviderSucceeded) {
                $this->announce($payment, $paidBookings);
            }

        });
    }

    public function withdraw(Payment $payment, PaymentTransition $transition): void
    {
        app(BookingPricingReservations::class)->finish($payment, paid: false);
        $cancelledBookings = [];

        foreach ($this->lockGroup($payment) as $booking) {
            if ($booking->status === BookingState::STATUS_PENDING) {
                $booking->update(['status' => BookingState::STATUS_CANCELLED]);
                BookingLog::record($booking->id, 'cancelled', 'Pembayaran ditutup.');
                $cancelledBookings[] = $booking;
            }
        }

        if ($cancelledBookings !== []) {
        }
    }

    public function refundBookingId(Payment $payment): ?int
    {
        $bookingId = $this->lockGroup($payment)->first()?->id;

        return $bookingId === null ? null : (int) $bookingId;
    }

    /**
     * Lock only the payment group's bookings under the verified payment tenant.
     *
     * @return Collection<int, Booking>
     */
    private function lockGroup(Payment $payment): Collection
    {
        return Booking::with(['layanan', 'tenant.user', 'payment'])
            ->where('idpayment', $payment->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

    }

    /**
     * One owner notification and one customer invoice per payment group.
     *
     * @param  array<int, Booking>  $paidBookings
     */
    private function announce(Payment $payment, array $paidBookings): void
    {
        $firstBooking = $paidBookings[0];

        $tenant = $firstBooking->tenant;
        $owner = $tenant instanceof Tenant ? $tenant->user : null;
        if ($tenant instanceof Tenant) {
            app(NotifyBookingQuota::class)->execute($tenant);
        }
        if ($owner instanceof User && $owner->email) {
            try {
                $owner->notify(new NewBookingOwnerNotification($firstBooking));
            } catch (\Exception $e) {
                Log::error('Gagal kirim notif booking ke owner', ['exception_type' => $e::class, 'booking_id' => $firstBooking->id]);
            }
        }

    }
}
