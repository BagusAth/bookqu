<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Domain\Payment\PaymentRules;
use App\Domain\Payment\PaymentState;
use App\Infrastructure\Payments\Midtrans\MidtransPaymentGateway;
use App\Models\Payment;
use App\Models\Scopes\TenantScope;
use Illuminate\Support\Facades\Log;

class ProcessMidtransWebhook
{
    public function __construct(
        protected MidtransPaymentGateway $gateway,
        protected PaymentOutcomeIntake $intake
    ) {}

    /**
     * Process incoming payment webhook notification payload.
     *
     * @param  array<string, mixed>  $payload
     * @return array{success: bool, code: int, message: string}
     */
    public function execute(array $payload): array
    {
        $orderId = $payload['order_id'] ?? null;
        $statusCode = $payload['status_code'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;
        $signatureKey = $payload['signature_key'] ?? null;

        // Keep operational context but avoid persisting the raw webhook payload,
        // which may contain customer data and the provider signature value.
        $safeLogContext = array_filter([
            'order_id' => is_scalar($orderId) ? (string) $orderId : null,
            'status_code' => is_scalar($statusCode) ? (string) $statusCode : null,
            'gross_amount' => is_scalar($grossAmount) ? (string) $grossAmount : null,
            'transaction_status' => is_scalar($payload['transaction_status'] ?? null)
                ? (string) ($payload['transaction_status'] ?? null)
                : null,
            'payment_type' => is_scalar($payload['payment_type'] ?? null)
                ? (string) ($payload['payment_type'] ?? null)
                : null,
        ], static fn ($value) => $value !== null && $value !== '');

        Log::info('ProcessMidtransWebhook Received', $safeLogContext);

        if (! $orderId || ! $statusCode || ! $grossAmount || ! $signatureKey) {
            Log::warning('ProcessMidtransWebhook: Missing required fields', $safeLogContext);

            return [
                'success' => false,
                'code' => 400,
                'message' => 'Missing required fields',
            ];
        }

        // Malformed values can never carry a valid signature; answer before the lookup, so the
        // response does not depend on whether the order exists (SEC-6).
        if (! is_scalar($orderId) || ! is_scalar($statusCode) || ! is_scalar($grossAmount) || ! is_scalar($signatureKey)) {
            Log::warning('ProcessMidtransWebhook: Malformed fields', $safeLogContext);

            return WebhookResponse::forUnverified();
        }
        $orderId = (string) $orderId;

        /** @var Payment|null $payment */
        // scope-bypass: webhooks carry no tenant context; the tenant is derived from the payment before any write
        $payment = Payment::withoutGlobalScope(TenantScope::class)
            ->where('order_id', $orderId)
            ->first();

        if (! $payment) {
            Log::warning('ProcessMidtransWebhook: Payment not found', ['order_id' => $orderId]);

            return WebhookResponse::forUnverified();
        }

        // Do not let a Midtrans callback operate on a record explicitly owned by
        // SingaPay. Keep legacy Midtrans rows resolvable even if their `metode`
        // was replaced by Midtrans's payment-type value after settlement.
        if (PaymentRules::providerOf($payment) !== PaymentState::METODE_MIDTRANS) {
            Log::warning('ProcessMidtransWebhook: Provider mismatch', [
                'payment_id' => $payment->id,
                'order_id' => $orderId,
                'provider' => $payment->provider,
            ]);

            return WebhookResponse::forUnverified();
        }

        // Validate webhook signature
        if (! $this->gateway->verifyWebhookSignature($payload, $payment)) {
            Log::warning('ProcessMidtransWebhook: Signature mismatch', [
                'order_id' => $orderId,
            ]);

            return WebhookResponse::forUnverified();
        }

        // The signature proves the origin; the intake checks amount, currency and
        // tenant and hands the outcome to the Payment lifecycle.
        $intake = $this->intake->receive($this->gateway->outcomeFromNotification($payload));

        return $intake->accepted
            ? WebhookResponse::forAccepted($intake)
            : WebhookResponse::forRejection($intake->rejection);
    }
}
