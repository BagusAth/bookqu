<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Domain\Payment\PaymentRules;
use App\Domain\Payment\PaymentState;
use App\Domain\Payment\PaymentTransition;
use App\Domain\Subscription\PlanPricing;
use App\Infrastructure\Payments\Midtrans\MidtransPaymentGateway;
use App\Infrastructure\Payments\PaymentGatewayManager;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Support\Facades\Log;

class CreateSubscriptionPayment
{
    public function __construct(
        protected PaymentGatewayManager $gatewayManager,
        protected ?MidtransPaymentGateway $gateway = null
    ) {
        $this->gateway = $gateway ?? app(MidtransPaymentGateway::class);
    }

    /**
     * Create subscription payment record and request payment link or Snap token from gateway.
     *
     * @param array{
     *     nama_pembayar: string,
     *     email_pembayar: string,
     *     hp_pembayar: string,
     *     catatan?: ?string
     * } $payerData
     *
     * @throws \Exception
     */
    public function execute(
        Tenant $tenant,
        Plan $plan,
        array $payerData
    ): Payment {
        $price = PlanPricing::monthly($tenant, $plan, $tenant->subscription()->with('plan')->first());
        $biayaPlatform = (float) PaymentRules::providerFee($price);
        $totalBayar = $price + $biayaPlatform;
        $orderId = PaymentRules::generateSubscriptionOrderId();
        $activeDriver = $this->gatewayManager->driver();
        $providerName = $activeDriver->getDriverName();

        /** @var Payment $payment */
        $payment = Payment::create([
            'idtenant' => $tenant->id,
            'idplan' => $plan->id,
            'tipe' => PaymentState::TIPE_SUBSCRIPTION,
            'jumlah' => $totalBayar,
            'status' => PaymentState::STATUS_PENDING,
            'metode' => $providerName,
            'provider' => $providerName,
            'order_id' => $orderId,
            'expired_at' => PaymentRules::deadlineFor(PaymentState::TIPE_SUBSCRIPTION),
            'nama_pembayar' => $payerData['nama_pembayar'],
            'email_pembayar' => $payerData['email_pembayar'],
            'hp_pembayar' => $payerData['hp_pembayar'],
            'catatan' => $payerData['catatan'] ?? null,
        ]);

        try {
            $activeDriver->createSubscriptionPayment($payment, $plan, $payerData, $biayaPlatform);
            $payment->refresh();
        } catch (\Throwable $e) {
            Log::error('Subscription Payment Error', [
                'exception_type' => $e::class, 'payment_id' => $payment->id, 'tenant_id' => $tenant->id, 'provider' => $providerName,
            ]);
            app(PaymentLifecycle::class)->transition($payment, PaymentTransition::InitiationFailed);
            throw $e;
        }

        return $payment;
    }
}
