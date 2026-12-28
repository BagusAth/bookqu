<?php

declare(strict_types=1);

namespace App\Infrastructure\Payments\Midtrans;

use App\Contracts\Payments\PaymentGatewayInterface;
use App\Domain\Payment\PaymentRules;
use App\Domain\Payment\PaymentState;
use App\Domain\Payment\ProviderOutcome;
use App\Domain\Subscription\PlanCapability;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Service;
use Illuminate\Support\Facades\Log;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap as MidtransSnap;
use Midtrans\Transaction as MidtransTransaction;

class MidtransPaymentGateway implements PaymentGatewayInterface
{
    public function __construct()
    {
        $this->setDefaultConfig();
    }

    /**
     * Get the identifier name of the payment gateway driver.
     */
    public function getDriverName(): string
    {
        return 'midtrans';
    }

    /**
     * Create Snap Token for customer booking.
     *
     * @param  array<string, mixed>  $customerData
     * @return array{snap_token: string}
     */
    public function createBookingPayment(
        Payment $payment,
        Service $service,
        array $customerData,
        int $slotCount = 1
    ): array {
        $itemName = 'Booking: '.$service->namalayanan;
        if ($slotCount > 1) {
            $itemName .= ' ('.$slotCount.' slot)';
        }

        // The Snap link expires at the payment's own deadline (ADR-0009).
        $expiryMinutes = PaymentRules::minutesUntilDeadline($payment);

        $params = [
            'transaction_details' => [
                'order_id' => $payment->order_id,
                'gross_amount' => (int) $payment->jumlah,
            ],
            'customer_details' => [
                'first_name' => $customerData['namapelanggan'],
                'email' => $customerData['email'],
                'phone' => $customerData['nomorhp'],
            ],
            'item_details' => [
                [
                    'id' => 'SRV-'.$service->id,
                    'price' => (int) $payment->jumlah,
                    'quantity' => 1,
                    'name' => $itemName,
                ],
            ],
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'unit' => 'minute',
                'duration' => $expiryMinutes,
            ],
        ];

        $snapToken = $this->createSnapToken($payment, $params);
        $payment->update([
            'snap_token' => $snapToken,
            'provider' => 'midtrans',
            'metode' => PaymentState::METODE_MIDTRANS,
        ]);

        return [
            'snap_token' => $snapToken,
        ];
    }

    /**
     * Create Snap Token for owner subscription checkout.
     *
     * @param  array<string, mixed>  $payerData
     * @return array{snap_token: string}
     */
    public function createSubscriptionPayment(
        Payment $payment,
        Plan $plan,
        array $payerData,
        float $biayaPlatform = 0.0
    ): array {
        $totalBayar = (float) $payment->jumlah;

        $params = [
            'transaction_details' => [
                'order_id' => $payment->order_id,
                'gross_amount' => (int) $totalBayar,
            ],
            'customer_details' => [
                'first_name' => $payerData['nama_pembayar'],
                'email' => $payerData['email_pembayar'],
                'phone' => $payerData['hp_pembayar'],
            ],
            'item_details' => [
                [
                    'id' => 'PLAN-'.$plan->id,
                    'price' => (int) round((float) $payment->jumlah - $biayaPlatform),
                    'quantity' => 1,
                    'name' => 'Subscription Plan '.PlanCapability::label((string) $plan->namapaket).' (1 Bulan)',
                ],
            ],
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'unit' => 'minute',
                'duration' => PaymentRules::minutesUntilDeadline($payment),
            ],
        ];

        if ($biayaPlatform > 0) {
            $params['item_details'][] = [
                'id' => 'PLATFORM-FEE',
                'price' => (int) $biayaPlatform,
                'quantity' => 1,
                'name' => 'Biaya pembayaran',
            ];
        }

        try {
            $snapToken = $this->createSnapToken($payment, $params);
            $payment->update([
                'snap_token' => $snapToken,
                'provider' => 'midtrans',
                'metode' => PaymentState::METODE_MIDTRANS,
            ]);

            return [
                'snap_token' => $snapToken,
            ];
        } catch (\Throwable $e) {
            // The caller (CreateSubscriptionPayment) records the initiation failure.
            Log::error('Midtrans Snap Error (Subscription)', ['exception_type' => $e::class, 'payment_id' => $payment->id]);
            throw $e;
        }
    }

    /**
     * Ask Midtrans for the transaction status; an unreachable API yields `unknown`.
     */
    public function queryOutcome(Payment $payment): ProviderOutcome
    {
        try {
            $status = $this->getTransactionStatus((string) $payment->order_id, $payment);
        } catch (\Throwable $e) {
            // Midtrans knows no transaction until the customer picks a method: nothing was paid
            if ($e->getCode() === 404) {
                return new ProviderOutcome($this->getDriverName(), [(string) $payment->order_id], PaymentState::STATUS_PENDING);
            }

            Log::warning('Midtrans status query failed', [
                'exception_type' => $e::class,
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
            ]);

            return ProviderOutcome::unknown($this->getDriverName(), (string) $payment->order_id);
        }

        return $this->outcomeFromNotification(is_object($status) ? (array) $status : $status);
    }

    /**
     * Translate a Midtrans notification or status response into BookQu's vocabulary.
     * The caller must have verified the notification signature first.
     *
     * @param  array<string, mixed>  $payload
     */
    public function outcomeFromNotification(array $payload): ProviderOutcome
    {
        $scalar = static fn (mixed $value): ?string => is_scalar($value) && (string) $value !== '' ? (string) $value : null;

        $result = PaymentState::mapTransactionStatus(
            $scalar($payload['transaction_status'] ?? null),
            $scalar($payload['fraud_status'] ?? null)
        );

        return new ProviderOutcome(
            provider: $this->getDriverName(),
            references: array_filter([$scalar($payload['order_id'] ?? null)]),
            result: $result,
            amount: $scalar($payload['gross_amount'] ?? null),
            // Midtrans Indonesia settles in rupiah only; older notifications omit the field.
            currency: $scalar($payload['currency'] ?? null) ?? 'IDR',
            transactionId: $scalar($payload['transaction_id'] ?? null),
            method: $scalar($payload['payment_type'] ?? null),
            eventTime: $scalar($payload['settlement_time'] ?? $payload['transaction_time'] ?? null),
        );
    }

    /**
     * Expire the open Snap transaction. Payments that never reached Midtrans have no
     * Snap token and nothing to cancel.
     */
    public function cancel(Payment $payment): void
    {
        if (empty($payment->snap_token) || empty($payment->order_id)) {
            return;
        }

        $this->configureForPayment($payment);
        MidtransTransaction::expire((string) $payment->order_id);
    }

    /**
     * Configure Midtrans for a payment. Every payment uses the platform keys (D-011, D-016).
     */
    public function configureForPayment(Payment $payment): void
    {
        $this->setDefaultConfig();
    }

    /**
     * Resolve the server key for a payment: always the platform key (D-011, D-016).
     */
    public function resolveServerKey(Payment $payment): string
    {
        return (string) config('payment.drivers.midtrans.server_key');
    }

    /**
     * Create Snap Token via Midtrans API.
     *
     * @param  array<string, mixed>  $params
     *
     * @throws \Exception
     */
    public function createSnapToken(Payment $payment, array $params): string
    {
        $this->configureForPayment($payment);

        try {
            return MidtransSnap::getSnapToken($params);
        } catch (\Throwable $e) {
            if (app()->environment('testing')) {
                return 'mocked-snap-token';
            }

            throw $e;
        }
    }

    /**
     * Fetch transaction status from Midtrans API by order_id.
     *
     * @throws \Exception
     */
    public function getTransactionStatus(string $orderId, ?Payment $payment = null): array|object
    {
        if ($payment !== null) {
            $this->configureForPayment($payment);
        }

        return MidtransTransaction::status($orderId);
    }

    /**
     * Validate webhook signature using the correct server key for the payment.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyWebhookSignature(array $payload, Payment $payment): bool
    {
        [$orderId, $statusCode, $grossAmount, $signatureKey] = array_map(
            static fn (string $field): string => is_scalar($payload[$field] ?? null) ? (string) $payload[$field] : '',
            ['order_id', 'status_code', 'gross_amount', 'signature_key'],
        );

        if (! $orderId || ! $statusCode || ! $grossAmount || ! $signatureKey) {
            return false;
        }

        $serverKey = $this->resolveServerKey($payment);

        if (trim($serverKey) === '') {
            Log::error('Midtrans webhook refused: no server key configured', ['payment_id' => $payment->id]);

            return false;
        }

        return PaymentRules::verifySignature(
            $orderId,
            $statusCode,
            $grossAmount,
            $serverKey,
            $signatureKey
        );
    }

    /**
     * Set default platform Midtrans configuration.
     */
    protected function setDefaultConfig(): void
    {
        MidtransConfig::$serverKey = config('payment.drivers.midtrans.server_key');
        MidtransConfig::$isProduction = (bool) config('payment.drivers.midtrans.is_production', false);
        MidtransConfig::$isSanitized = (bool) config('payment.drivers.midtrans.is_sanitized', true);
        MidtransConfig::$is3ds = (bool) config('payment.drivers.midtrans.is_3ds', true);

        // P0-17: SSL Hardening
        $curlOptions = [CURLOPT_HTTPHEADER => []];
        if (app()->environment('local')) {
            $curlOptions[CURLOPT_SSL_VERIFYHOST] = 0;
            $curlOptions[CURLOPT_SSL_VERIFYPEER] = 0;
        } else {
            $curlOptions[CURLOPT_SSL_VERIFYHOST] = 2;
            $curlOptions[CURLOPT_SSL_VERIFYPEER] = true;
        }
        MidtransConfig::$curlOptions = $curlOptions;
    }
}
