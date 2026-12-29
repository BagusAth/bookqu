<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Actions\CustomerAccess\ResolveCustomerAccess;
use App\Actions\Payment\Lifecycle\BookingGroupConsequences;
use App\Actions\Payment\Lifecycle\PaymentConsequences;
use App\Actions\Payment\Lifecycle\SubscriptionConsequences;
use App\Actions\Payout\TenantBalanceLedger;
use App\Domain\CustomerAccess\AccessContext;
use App\Domain\CustomerAccess\AccessOperation;
use App\Domain\Payment\PaymentRules;
use App\Domain\Payment\PaymentState;
use App\Domain\Payment\PaymentTransition;
use App\Domain\Payment\PaymentTransitionOutcome;
use App\Domain\Payment\RefundCause;
use App\Domain\Payment\RefundRequestState;
use App\Infrastructure\Payments\PaymentGatewayManager;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\PaymentRefundOwedOwnerNotification;
use App\Support\TenantContext;
use App\Support\TenantDiscovery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The Payment lifecycle module (ADR-0004): the only code that writes `payments.status`
 * and the only code that creates refunds.
 *
 * Every request runs in one transaction (joining the caller's when one is open), locks
 * the payment's tenant row and then the payment row (ADR-0005 decision 4), validates the
 * transition with PaymentState, and is idempotent. Consequences fan out through the
 * booking-group or subscription adapter; mail, notifications, cache invalidation and
 * gateway cancellation run after commit.
 */
class PaymentLifecycle
{
    public function __construct(
        protected BookingGroupConsequences $bookingGroup,
        protected SubscriptionConsequences $subscription,
        protected TenantContext $tenantContext,
        protected PaymentGatewayManager $gateways,
    ) {}

    /**
     * Request a status transition for an existing payment.
     *
     * @param  string|null  $method  Payment method reported by the provider, or `cash` / `transfer` for owner settlement.
     */
    public function transition(Payment $payment, PaymentTransition $transition, ?string $method = null, ?AccessContext $access = null): PaymentTransitionResult
    {
        return $this->withinPaymentTenant($payment, function (?int $tenantId) use ($payment, $transition, $method, $access): PaymentTransitionResult {
            if ($access !== null) {
                app(ResolveCustomerAccess::class)->underLock($access, AccessOperation::Payment, $payment);
            }
            $locked = $this->lock($payment, $tenantId);

            if ($locked === null) {
                return new PaymentTransitionResult(PaymentTransitionOutcome::Rejected, $payment, 'payment-not-found');
            }

            $consequences = $this->consequencesFor($locked);

            if (! $consequences->accepts($transition)) {
                return new PaymentTransitionResult(PaymentTransitionOutcome::Rejected, $locked, 'transition-not-applicable');
            }

            if ($transition === PaymentTransition::SettledByOwner && PaymentRules::hasProviderLink($locked)) {
                return new PaymentTransitionResult(PaymentTransitionOutcome::Rejected, $locked, 'provider-linked-payment');
            }

            $target = $transition->targetStatus();

            if ($locked->status === $target) {
                if ($transition === PaymentTransition::ProviderSucceeded && $locked->metode === PaymentState::METODE_CASH
                    && PaymentRules::hasProviderLink($locked)) {
                    return $this->refundOwed($locked, $consequences, 'double-payment');
                }

                return new PaymentTransitionResult(PaymentTransitionOutcome::AlreadyFinal, $locked);
            }

            if (PaymentState::isTerminal((string) $locked->status)) {
                if ($transition === PaymentTransition::ProviderSucceeded) {
                    return $this->refundOwed($locked, $consequences, 'late-success');
                }

                return new PaymentTransitionResult(PaymentTransitionOutcome::AlreadyFinal, $locked);
            }

            if (! PaymentState::canTransition((string) $locked->status, $target)) {
                return new PaymentTransitionResult(PaymentTransitionOutcome::Rejected, $locked, 'invalid-transition');
            }

            if ($target === PaymentState::STATUS_SUKSES && ! $consequences->canDeliver($locked)) {
                if ($transition === PaymentTransition::ProviderSucceeded) {
                    $this->fail($locked, $consequences, $transition, $method);

                    return $this->refundOwed($locked, $consequences, 'purchase-undeliverable');
                }

                return new PaymentTransitionResult(PaymentTransitionOutcome::Rejected, $locked, 'purchase-undeliverable');
            }

            if ($target === PaymentState::STATUS_SUKSES) {
                // Money received at the business belongs to no provider: it is never credited or refunded by BookQu.
                $locked->update($transition === PaymentTransition::SettledByOwner ? [
                    'status' => PaymentState::STATUS_SUKSES,
                    'metode' => in_array($method, PaymentState::SETTLEMENT_METHODS, true) ? $method : PaymentState::METODE_CASH,
                    'provider' => 'manual',
                ] : [
                    'status' => PaymentState::STATUS_SUKSES,
                    'metode' => $method ?? $locked->metode ?? PaymentState::METODE_MIDTRANS,
                ]);
                $consequences->deliver($locked, $transition);
            } else {
                $this->fail($locked, $consequences, $transition, $method);
            }

            if ($transition->cancelsGatewayLink()) {
                DB::afterCommit(fn () => $this->requestGatewayCancellation($locked, $transition));
            }

            return new PaymentTransitionResult(PaymentTransitionOutcome::Changed, $locked);
        });
    }

    /**
     * Record a payment that is settled when it is created: free bookings (`gratis`) and
     * walk-ins recorded by the owner.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function recordSettled(array $attributes): Payment
    {
        return Payment::create(array_merge($attributes, ['status' => PaymentState::STATUS_SUKSES]));
    }

    /**
     * Record the refund owed when a customer cancels a booking whose payment succeeded.
     * At most one refund exists per payment (INV-PAY-06); returns null when none is owed.
     */
    public function refundCancelledBooking(Booking $booking, ?string $reason = null, bool $businessCancellation = false, ?RefundRequest $request = null, ?RefundRequestState $decision = null): ?Refund
    {
        if (! $booking->idpayment) {
            return null;
        }

        $payment = $this->tenantContext->run((int) $booking->idtenant, fn (): ?Payment => Payment::find($booking->idpayment));

        if ($payment === null) {
            return null;
        }

        return $this->withinPaymentTenant($payment, function (?int $tenantId) use ($payment, $booking, $reason, $businessCancellation, $request, $decision): ?Refund {
            $locked = $this->lock($payment, $tenantId);

            if ($locked === null
                || $locked->status !== PaymentState::STATUS_SUKSES
                || (int) $locked->idtenant !== (int) $booking->idtenant
                || (float) $locked->jumlah <= 0
                || (($businessCancellation || $request !== null) && PaymentRules::providerOf($locked) === 'manual')
                || ($request !== null && ((int) $request->idtenant !== (int) $locked->idtenant || (int) $request->idpayment !== $locked->id))
                || Refund::where('payment_id', $locked->id)->exists()) {
                return null;
            }

            $refund = Refund::create([
                'booking_id' => $booking->id,
                'payment_id' => $locked->id,
                'jumlah' => $decision?->amount((float) $locked->jumlah) ?? $locked->jumlah,
                'status' => 'pending',
                'cause' => ($businessCancellation ? RefundCause::BusinessCancel : RefundCause::CustomerRequest)->value,
                'refund_request_id' => $request?->id,
                'catatan' => $reason ?? 'Refund otomatis dari pembatalan booking oleh customer.',
            ]);
            // The full refunded amount leaves the owner's balance; the fees stay with the owner (D-032 point 18)
            app(TenantBalanceLedger::class)->debitRefund($locked, $refund);

            return $refund;
        });
    }

    private function fail(Payment $payment, PaymentConsequences $consequences, PaymentTransition $transition, ?string $method): void
    {
        $payment->update([
            'status' => PaymentState::STATUS_GAGAL,
            'metode' => $method ?? $payment->metode,
            // BookQu closed it, not the provider: money may still have arrived, so the provider is asked again (ADR-0027)
            'provider_check_at' => $transition->cancelsGatewayLink() ? PaymentRules::nextProviderCheck($payment) : null,
        ]);
        $consequences->withdraw($payment, $transition);
    }

    /**
     * Money arrived for a purchase that can no longer be delivered: the purchase stays
     * withdrawn, one refund is recorded and the owner and platform are alerted.
     */
    private function refundOwed(Payment $payment, PaymentConsequences $consequences, string $reason): PaymentTransitionResult
    {
        $refund = Refund::where('payment_id', $payment->id)->first();

        if ($refund !== null) {
            return new PaymentTransitionResult(PaymentTransitionOutcome::RefundOwed, $payment, $reason);
        }

        $refund = Refund::create([
            'booking_id' => $consequences->refundBookingId($payment),
            'payment_id' => $payment->id,
            'jumlah' => $payment->jumlah,
            'status' => 'pending',
            'cause' => ($reason === 'double-payment' ? RefundCause::DoublePayment : RefundCause::LateSuccess)->value,
            'catatan' => $reason === 'double-payment' ? 'Pembayaran online diterima setelah pelunasan tunai.'
                : 'Pembayaran diterima setelah pesanan dibatalkan atau kedaluwarsa.',
        ]);
        // This money normally never entered the balance, so nothing moves; if it did, its fees come back too.
        app(TenantBalanceLedger::class)->debitRefund($payment, $refund);

        $consequences->refundOwed($payment);

        DB::afterCommit(function () use ($payment, $refund, $reason) {
            Log::critical('PaymentLifecycle: provider payment needs a refund', [
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
                'refund_id' => $refund->id,
                'reason' => $reason,
            ]);

            try {
                $owner = Tenant::with('user')->find($payment->idtenant)?->user;
                if ($owner instanceof User) {
                    $owner->notify(new PaymentRefundOwedOwnerNotification($payment, $refund));
                }
            } catch (\Throwable $e) {
                Log::error('PaymentLifecycle: refund-owed notification failed', ['exception_type' => $e::class, 'payment_id' => $payment->id]);
            }
        });

        return new PaymentTransitionResult(PaymentTransitionOutcome::RefundOwed, $payment, $reason);
    }

    /**
     * Best-effort gateway cancellation of the open checkout after commit (ADR-0004
     * decision 9, ADR-0007 decision 6). A failure is logged and never reverses the
     * local decision; a later success becomes a late success.
     */
    private function requestGatewayCancellation(Payment $payment, PaymentTransition $transition): void
    {
        $provider = PaymentRules::providerOf($payment);

        if (! in_array($provider, [PaymentState::METODE_SINGAPAY, PaymentState::METODE_MIDTRANS], true)) {
            return;
        }

        try {
            $this->gateways->driver($provider)->cancel($payment);
        } catch (\Throwable $e) {
            Log::warning('PaymentLifecycle: gateway cancellation failed', [
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
                'provider' => $provider,
                'transition' => $transition->value,
                'exception_type' => $e::class,
            ]);
        }
    }

    private function consequencesFor(Payment $payment): PaymentConsequences
    {
        return $payment->tipe === PaymentState::TIPE_SUBSCRIPTION ? $this->subscription : $this->bookingGroup;
    }

    /**
     * Lock the tenant row, then lock and reload the payment.
     */
    private function lock(Payment $payment, ?int $tenantId): ?Payment
    {
        if ($tenantId === null) {
            return null;
        }
        Tenant::lockForUpdate()->find($tenantId);

        return Payment::lockForUpdate()->find($payment->id);
    }

    /**
     * Run the work in one transaction with the tenant context set to the payment's
     * tenant, restoring the caller's context afterwards.
     *
     * @template TResult
     *
     * @param  callable(?int): TResult  $work  Receives the payment's tenant id as stored.
     * @return TResult
     */
    private function withinPaymentTenant(Payment $payment, callable $work): mixed
    {
        $tenantId = app(TenantDiscovery::class)->payment((int) $payment->id);

        return $tenantId === null
            ? DB::transaction(fn () => $work(null))
            : $this->tenantContext->run($tenantId, fn () => DB::transaction(fn () => $work($tenantId)));
    }
}
