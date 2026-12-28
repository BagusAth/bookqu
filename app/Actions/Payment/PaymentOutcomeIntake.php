<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Domain\CustomerAccess\AccessContext;
use App\Domain\Payment\PaymentRules;
use App\Domain\Payment\PaymentState;
use App\Domain\Payment\PaymentTransition;
use App\Domain\Payment\ProviderOutcome;
use App\Infrastructure\Payments\PaymentGatewayManager;
use App\Models\Payment;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * The Outcome intake (ADR-0007): every provider outcome — webhook or server-side
 * status query — is validated here once and handed to the Payment lifecycle.
 * The intake never writes payment state itself.
 */
class PaymentOutcomeIntake
{
    public function __construct(
        protected PaymentGatewayManager $gateways,
        protected PaymentLifecycle $lifecycle,
    ) {}

    /**
     * Validate an authenticated provider outcome and apply it.
     */
    public function receive(ProviderOutcome $outcome, ?AccessContext $access = null): OutcomeIntakeResult
    {
        $payment = $this->find($outcome->references);

        if ($payment === null) {
            Log::warning('PaymentOutcomeIntake: payment not found', [
                'provider' => $outcome->provider,
                'references' => $outcome->references,
            ]);

            return OutcomeIntakeResult::rejected(OutcomeIntakeResult::REJECTED_PAYMENT_NOT_FOUND);
        }

        $rejection = $this->validate($payment, $outcome);

        if ($rejection !== null) {
            Log::critical('PaymentOutcomeIntake: provider outcome rejected', [
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
                'provider' => $outcome->provider,
                'rejection' => $rejection,
                'result' => $outcome->result,
                'transaction_id' => $outcome->transactionId,
            ]);

            return OutcomeIntakeResult::rejected($rejection, $payment);
        }

        Log::info('PaymentOutcomeIntake: provider outcome accepted', [
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'provider' => $outcome->provider,
            'result' => $outcome->result,
            'transaction_id' => $outcome->transactionId,
            'event_time' => $outcome->eventTime,
        ]);

        $transition = match ($outcome->result) {
            PaymentState::STATUS_SUKSES => $this->lifecycle->transition($payment, PaymentTransition::ProviderSucceeded, $outcome->method, $access),
            PaymentState::STATUS_GAGAL => $this->lifecycle->transition($payment, PaymentTransition::ProviderFailed, $outcome->method, $access),
            default => null,
        };

        $current = $transition->payment ?? $payment->fresh();
        $this->alertReversal($current, $outcome);

        return new OutcomeIntakeResult(true, $current, null, $transition);
    }

    /**
     * A provider that reports a failure, refund or chargeback for money it already reported as
     * received may have taken it back. The payment stays `sukses` (INV-PAY-02) and no credit is
     * reversed; the platform is alerted once per payment and result to check the provider.
     */
    private function alertReversal(?Payment $payment, ProviderOutcome $outcome): void
    {
        // Midtrans refund and chargeback statuses arrive as unknown; for SingaPay unknown only means "no usable status"
        $reversed = $outcome->result === PaymentState::STATUS_GAGAL
            || ($outcome->result === ProviderOutcome::RESULT_UNKNOWN && $outcome->provider === PaymentState::METODE_MIDTRANS);

        if (! $reversed || $payment === null || $payment->status !== PaymentState::STATUS_SUKSES || $payment->metode === PaymentState::METODE_CASH
            || ! Cache::add("payment-reversal-alert:{$payment->id}:{$outcome->result}", true, now()->addDays(30))) {
            return;
        }

        // The order id is part of the message because alert mails are deduplicated by message
        Log::critical("PaymentOutcomeIntake: provider no longer confirms settled payment {$payment->order_id}", [
            'payment_id' => $payment->id,
            'tenant_id' => $payment->idtenant,
            'provider' => $outcome->provider,
            'result' => $outcome->result,
            'transaction_id' => $outcome->transactionId,
        ]);
    }

    /**
     * Ask the payment's own provider for its current status and apply the answer
     * (ADR-0007 decisions 4–5). A successful payment cannot change any more, and
     * manual payments (free, cash) have no provider to ask.
     */
    public function refresh(Payment $payment, ?AccessContext $access = null): OutcomeIntakeResult
    {
        return $this->ask($payment->fresh() ?? $payment, $access)[0];
    }

    /**
     * @return array{OutcomeIntakeResult, bool} the applied answer, and whether the provider gave one
     */
    private function ask(Payment $payment, ?AccessContext $access = null): array
    {
        if ($payment->status === PaymentState::STATUS_SUKSES || ! PaymentRules::hasProvider($payment)) {
            return [new OutcomeIntakeResult(true, $payment), true];
        }

        $outcome = $this->gateways->driver(PaymentRules::providerOf($payment))->queryOutcome($payment);

        return $outcome->isFinal()
            ? [$this->receive($outcome, $access), true]
            : [new OutcomeIntakeResult(true, $payment), $outcome->result !== ProviderOutcome::RESULT_UNKNOWN];
    }

    /**
     * Status check for the payer, the owner and the sweep: ask the provider first, then
     * expire the payment if it is still pending past its deadline plus the settlement
     * margin (ADR-0007 decision 5, ADR-0009 decision 3). Without an answer from the provider it
     * stays pending and is asked again for 24 hours; its slot is free meanwhile (ADR-0027).
     */
    public function check(Payment $payment, ?AccessContext $access = null): OutcomeIntakeResult
    {
        $payment = $payment->fresh() ?? $payment;

        if ($payment->status === PaymentState::STATUS_PENDING && $payment->provider_check_at !== null && Carbon::parse($payment->provider_check_at)->isFuture()) {
            return new OutcomeIntakeResult(true, $payment);
        }

        [$result, $answered] = $this->ask($payment, $access);
        $current = $result->payment ?? $payment;

        if (PaymentRules::isReclaimable($current)) {
            if (! $answered && $this->askAgainLater($current)) {
                return new OutcomeIntakeResult(true, $current);
            }

            $expiry = $this->lifecycle->transition($current, PaymentTransition::Expired, access: $access);

            return new OutcomeIntakeResult(true, $expiry->payment, null, $expiry);
        }

        return $result;
    }

    /**
     * Ask once more about a payment BookQu closed itself: money that arrived after all becomes one
     * refund owed. An answer ends the questions; without one they go on for 24 hours (ADR-0027).
     */
    public function recheck(Payment $payment): OutcomeIntakeResult
    {
        [$result, $answered] = $this->ask($payment);

        if ($answered || ! $this->askAgainLater($payment)) {
            $this->setNextCheck($payment, null);
        }

        return $result;
    }

    /**
     * Plan the next question, or alert the platform once when the provider stayed silent for the whole window.
     */
    private function askAgainLater(Payment $payment): bool
    {
        $next = PaymentRules::nextProviderCheck($payment);

        if ($next === null) {
            if (PaymentRules::hasCheckout($payment)) {
                // The order id is part of the message because alert mails are deduplicated by message
                Log::critical("PaymentOutcomeIntake: provider never answered for payment {$payment->order_id}, check it at the provider", [
                    'payment_id' => $payment->id,
                    'tenant_id' => $payment->idtenant,
                    'provider' => PaymentRules::providerOf($payment),
                ]);
            }

            return false;
        }

        $this->setNextCheck($payment, $next);

        return true;
    }

    /** Only the plan of the sweep changes, so `updated_at` keeps the moment the payment closed. */
    private function setNextCheck(Payment $payment, ?Carbon $at): void
    {
        Payment::withoutTimestamps(fn () => Payment::query()->whereKey($payment->id)->update(['provider_check_at' => $at]));
    }

    private function validate(Payment $payment, ProviderOutcome $outcome): ?string
    {
        if (PaymentRules::providerOf($payment) !== strtolower($outcome->provider)) {
            return OutcomeIntakeResult::REJECTED_PROVIDER_MISMATCH;
        }

        if (! $payment->idtenant || ! Tenant::whereKey($payment->idtenant)->exists()) {
            return OutcomeIntakeResult::REJECTED_TENANT_INVALID;
        }

        if ($outcome->result === PaymentState::STATUS_SUKSES && ($outcome->amount === null || $outcome->currency === null)) {
            return OutcomeIntakeResult::REJECTED_AMOUNT_MISSING;
        }

        if ($outcome->currency !== null && strtoupper(trim($outcome->currency)) !== 'IDR') {
            return OutcomeIntakeResult::REJECTED_CURRENCY_MISMATCH;
        }

        if ($outcome->amount !== null && ! PaymentRules::amountMatches($payment, $outcome->amount)) {
            return OutcomeIntakeResult::REJECTED_AMOUNT_MISMATCH;
        }

        return null;
    }

    /**
     * @param  list<string>  $references
     */
    private function find(array $references): ?Payment
    {
        foreach (array_values(array_unique(array_filter($references, fn ($reference) => trim($reference) !== ''))) as $reference) {
            foreach (['order_id', 'external_id'] as $column) {
                // scope-bypass: provider outcomes arrive without tenant context; ownership is validated next.
                $payment = Payment::withoutGlobalScope(TenantScope::class)->where($column, $reference)->first();

                if ($payment !== null) {
                    return $payment;
                }
            }
        }

        return null;
    }
}
