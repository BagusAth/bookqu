<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Payment\PaymentRules;
use App\Domain\Payment\PaymentState;
use App\Models\Payment;
use App\Models\Plan;
use Carbon\Carbon;
use Tests\TestCase;

class PaymentRulesTest extends TestCase
{
    public function test_is_expired(): void
    {
        $expiredPayment = new Payment([
            'status' => PaymentState::STATUS_PENDING,
            'expired_at' => Carbon::now()->subMinutes(10),
        ]);

        $activePayment = new Payment([
            'status' => PaymentState::STATUS_PENDING,
            'expired_at' => Carbon::now()->addMinutes(10),
        ]);

        $nullExpiredPayment = new Payment([
            'status' => PaymentState::STATUS_PENDING,
            'expired_at' => null,
        ]);

        $this->assertTrue(PaymentRules::isExpired($expiredPayment));
        $this->assertFalse(PaymentRules::isExpired($activePayment));
        $this->assertFalse(PaymentRules::isExpired($nullExpiredPayment));
    }

    public function test_booking_fees_never_exceed_the_payment(): void
    {
        foreach ([0, 1, 142, 143, 500, 1007, 1008, 1009, 25000, 99999] as $amount) {
            $fees = PaymentRules::bookingFees((float) $amount, 1000);

            $this->assertGreaterThanOrEqual(0.0, $fees['net_amount']);
            $this->assertSame((float) $amount, $fees['net_amount'] + $fees['provider_fee'] + $fees['platform_fee']);
        }
        $this->assertSame(['provider_fee' => 8, 'platform_fee' => 1000, 'net_amount' => 1.0], PaymentRules::bookingFees(1009.0, 1000));
    }

    public function test_only_a_waiting_payment_without_a_provider_can_be_settled_at_the_business(): void
    {
        $this->assertTrue(PaymentRules::canSettleAtBusiness(new Payment(['status' => 'pending'])));
        $this->assertFalse(PaymentRules::canSettleAtBusiness(new Payment(['status' => 'pending', 'provider' => 'singapay'])));
        $this->assertFalse(PaymentRules::canSettleAtBusiness(new Payment(['status' => 'pending', 'snap_token' => 'open'])));
        $this->assertFalse(PaymentRules::canSettleAtBusiness(new Payment(['status' => 'gagal'])));
    }

    public function test_can_process(): void
    {
        $pendingActive = new Payment([
            'status' => PaymentState::STATUS_PENDING,
            'expired_at' => Carbon::now()->addMinutes(15),
        ]);

        $pendingExpired = new Payment([
            'status' => PaymentState::STATUS_PENDING,
            'expired_at' => Carbon::now()->subMinutes(5),
        ]);

        $alreadySuccess = new Payment([
            'status' => PaymentState::STATUS_SUKSES,
            'expired_at' => Carbon::now()->addMinutes(15),
        ]);

        $this->assertTrue(PaymentRules::canProcess($pendingActive));
        $this->assertFalse(PaymentRules::canProcess($pendingExpired));
        $this->assertFalse(PaymentRules::canProcess($alreadySuccess));
    }

    public function test_verify_signature(): void
    {
        $orderId = 'ORDER-12345';
        $statusCode = '200';
        $grossAmount = '150000.00';
        $serverKey = 'SB-Mid-server-secret123';

        $expectedHash = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        $this->assertTrue(PaymentRules::verifySignature($orderId, $statusCode, $grossAmount, $serverKey, $expectedHash));
        $this->assertFalse(PaymentRules::verifySignature($orderId, $statusCode, $grossAmount, $serverKey, 'invalid_hash'));
        $this->assertFalse(PaymentRules::verifySignature($orderId, '400', $grossAmount, $serverKey, $expectedHash));
    }

    public function test_generate_order_id(): void
    {
        $orderId = PaymentRules::generateOrderId('BKG', 42);

        $this->assertStringStartsWith('BKG-42-', $orderId);
    }

    public function test_booking_order_ids_of_one_tenant_in_the_same_second_are_unique(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 09:30:00'));
        $orderIds = array_map(fn (): string => PaymentRules::generateOrderId('BKG', 42), range(1, 2000));

        $this->assertCount(2000, array_unique($orderIds));
        $this->assertMatchesRegularExpression('/^BKG-42-20261208-[0-9A-HJKMNP-TV-Z]{10}$/', $orderIds[0]);
        // `payments.order_id` holds 50 characters, also with the longest tenant id.
        $this->assertLessThanOrEqual(50, strlen(PaymentRules::generateOrderId('FREE', PHP_INT_MAX)));
    }

    public function test_subscription_order_id_has_date_prefix_and_random_suffix(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 09:30:00'));

        $orderId = PaymentRules::generateSubscriptionOrderId();

        $this->assertMatchesRegularExpression('/^BQ-20261208-[0-9A-HJKMNP-TV-Z]{10}$/', $orderId);
    }

    public function test_subscription_order_ids_are_not_sequential(): void
    {
        $orderIds = [];

        for ($i = 0; $i < 500; $i++) {
            $orderIds[] = PaymentRules::generateSubscriptionOrderId();
        }

        $this->assertCount(500, array_unique($orderIds));
    }

    public function test_calculate_subscription_price(): void
    {
        $plan = new Plan(['hargabulanan' => 150000]);

        $pricing = PaymentRules::calculateSubscriptionPrice($plan, 5000.0);

        $this->assertEquals(150000.0, $pricing['plan_price']);
        $this->assertEquals(5000.0, $pricing['platform_fee']);
        $this->assertEquals(155000.0, $pricing['total']);
    }
}
