<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Actions\Payment\PaymentOutcomeIntake;
use App\Actions\Payment\ProcessMidtransWebhook;
use App\Domain\Payment\PaymentState;
use App\Infrastructure\Payments\Midtrans\MidtransPaymentGateway;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PaymentActionTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->tenant = Tenant::factory()->create([
            'iduser' => $this->user->id,
            'payment_mode' => 'platform',
        ]);

        app(TenantContext::class)->setTenantId($this->tenant->id);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_synchronize_booking_payment_success(): void
    {
        Mail::fake();
        Notification::fake();

        $service = Service::factory()->create(['idtenant' => $this->tenant->id, 'harga' => 50000]);
        $schedule = Schedule::factory()->create([
            'idtenant' => $this->tenant->id,
            'idlayanan' => $service->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '10:00:00',
        ]);

        $payment = Payment::create([
            'idtenant' => $this->tenant->id,
            'tipe' => PaymentState::TIPE_BOOKING,
            'jumlah' => 50000,
            'status' => PaymentState::STATUS_PENDING,
            'metode' => PaymentState::METODE_MIDTRANS,
            'order_id' => 'BKG-TEST-123',
            'nama_pembayar' => 'Pelanggan Test',
            'email_pembayar' => 'pelanggan@test.com',
            'hp_pembayar' => '08123456789',
        ]);

        $booking = Booking::create([
            'idtenant' => $this->tenant->id,
            'idlayanan' => $service->id,
            'idschedule' => $schedule->id,
            'idpayment' => $payment->id,
            'namapelanggan' => 'Pelanggan Test',
            'nomorhp' => '08123456789',
            'email' => 'pelanggan@test.com',
            'tanggalbooking' => $schedule->tanggal,
            'jam' => '10:00:00',
            'status' => 'pending',
        ]);

        $result = app(PaymentOutcomeIntake::class)->receive(app(MidtransPaymentGateway::class)->outcomeFromNotification([
            'order_id' => $payment->order_id,
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'gross_amount' => (string) $payment->jumlah,
        ]));

        $this->assertEquals(PaymentState::STATUS_SUKSES, $result->status());
        $this->assertEquals(PaymentState::STATUS_SUKSES, $payment->fresh()->status);
        $this->assertEquals('paid', $booking->fresh()->status);
        $this->assertEquals('bank_transfer', $payment->fresh()->metode);
    }

    public function test_synchronize_subscription_payment_success(): void
    {
        $plan = Plan::create([
            'namapaket' => 'pro',
            'hargabulanan' => 150000,
            'maxlayanan' => 10,
            'maxbooking' => 100,
            'isunlimited' => false,
        ]);

        $payment = Payment::create([
            'idtenant' => $this->tenant->id,
            'idplan' => $plan->id,
            'tipe' => PaymentState::TIPE_SUBSCRIPTION,
            'jumlah' => 150000,
            'status' => PaymentState::STATUS_PENDING,
            'metode' => PaymentState::METODE_MIDTRANS,
            'order_id' => 'SUB-TEST-123',
            'nama_pembayar' => 'Owner Test',
            'email_pembayar' => 'owner@test.com',
            'hp_pembayar' => '08123456789',
        ]);

        $result = app(PaymentOutcomeIntake::class)->receive(app(MidtransPaymentGateway::class)->outcomeFromNotification([
            'order_id' => $payment->order_id,
            'transaction_status' => 'settlement',
            'payment_type' => 'gopay',
            'gross_amount' => (string) $payment->jumlah,
        ]));

        $this->assertEquals(PaymentState::STATUS_SUKSES, $result->status());
        $this->assertEquals(PaymentState::STATUS_SUKSES, $payment->fresh()->status);

        $subscription = Subscription::where('idtenant', $this->tenant->id)
            ->where('idplan', $plan->id)
            ->where('status', 'active')
            ->first();

        $this->assertNotNull($subscription);
    }

    public function test_status_refresh_does_not_ask_the_provider_about_a_successful_payment(): void
    {
        $payment = Payment::create([
            'idtenant' => $this->tenant->id,
            'tipe' => PaymentState::TIPE_BOOKING,
            'jumlah' => 50000,
            'status' => PaymentState::STATUS_SUKSES,
            'metode' => PaymentState::METODE_MIDTRANS,
            'order_id' => 'BKG-FAST-123',
            'nama_pembayar' => 'Pelanggan Fast',
            'email_pembayar' => 'fast@test.com',
            'hp_pembayar' => '08123456789',
        ]);

        // A successful payment cannot change any more, so the provider is not asked
        $this->mock(MidtransPaymentGateway::class, fn ($mock) => $mock->shouldNotReceive('queryOutcome'));

        $result = app(PaymentOutcomeIntake::class)->refresh($payment);

        $this->assertEquals(PaymentState::STATUS_SUKSES, $result->status());
    }

    public function test_midtrans_webhook_cannot_resolve_singapay_payment(): void
    {
        $payment = Payment::create([
            'idtenant' => $this->tenant->id,
            'tipe' => PaymentState::TIPE_BOOKING,
            'jumlah' => 50000,
            'status' => PaymentState::STATUS_PENDING,
            'metode' => PaymentState::METODE_SINGAPAY,
            'provider' => 'singapay',
            'order_id' => 'BKG-WRONG-PROVIDER-MIDTRANS',
            'nama_pembayar' => 'Provider Isolation Test',
            'email_pembayar' => 'provider-isolation@test.com',
            'hp_pembayar' => '08123456789',
        ]);

        $reportedAmount = '50000.00';
        $serverKey = 'midtrans-test-key';
        config(['payment.drivers.midtrans.server_key' => $serverKey]);
        $signature = hash('sha512', $payment->order_id.'200'.$reportedAmount.$serverKey);
        $result = app(ProcessMidtransWebhook::class)->execute([
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $reportedAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
        ]);

        $this->assertFalse($result['success']);
        $this->assertSame(403, $result['code']);
        $this->assertSame('Invalid signature', $result['message']);
        $this->assertSame(PaymentState::STATUS_PENDING, $payment->fresh()->status);
    }

    public function test_process_webhook_rejects_gross_amount_mismatch(): void
    {
        $payment = Payment::create([
            'idtenant' => $this->tenant->id,
            'tipe' => PaymentState::TIPE_BOOKING,
            'jumlah' => 50000,
            'status' => PaymentState::STATUS_PENDING,
            'metode' => PaymentState::METODE_MIDTRANS,
            'order_id' => 'BKG-MIDTRANS-AMOUNT-MISMATCH',
            'nama_pembayar' => 'Amount Mismatch Test',
            'email_pembayar' => 'amount-mismatch@test.com',
            'hp_pembayar' => '08123456789',
        ]);

        $reportedAmount = '10000.00';
        $serverKey = 'midtrans-test-key';
        config(['payment.drivers.midtrans.server_key' => $serverKey]);
        $signature = hash('sha512', $payment->order_id.'200'.$reportedAmount.$serverKey);

        $result = app(ProcessMidtransWebhook::class)->execute([
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $reportedAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
        ]);

        $this->assertFalse($result['success']);
        $this->assertSame(422, $result['code']);
        $this->assertSame('Transaction amount mismatch', $result['message']);
        $this->assertSame(PaymentState::STATUS_PENDING, $payment->fresh()->status);
    }

    public function test_process_webhook_validates_signature(): void
    {
        $payment = Payment::create([
            'idtenant' => $this->tenant->id,
            'tipe' => PaymentState::TIPE_BOOKING,
            'jumlah' => 50000,
            'status' => PaymentState::STATUS_PENDING,
            'metode' => PaymentState::METODE_MIDTRANS,
            'order_id' => 'BKG-WEBHOOK-123',
            'nama_pembayar' => 'Pelanggan Webhook',
            'email_pembayar' => 'webhook@test.com',
            'hp_pembayar' => '08123456789',
        ]);

        /** @var ProcessMidtransWebhook $webhookAction */
        $webhookAction = app(ProcessMidtransWebhook::class);

        // Missing fields -> 400
        $result = $webhookAction->execute(['order_id' => 'BKG-WEBHOOK-123']);
        $this->assertFalse($result['success']);
        $this->assertEquals(400, $result['code']);

        // Unknown payment and invalid signature answer the same (SEC-6): no order-id oracle
        $unknown = $webhookAction->execute([
            'order_id' => 'NONEXISTENT',
            'status_code' => '200',
            'gross_amount' => '50000.00',
            'signature_key' => 'fake_signature',
        ]);
        $invalidSignature = $webhookAction->execute([
            'order_id' => 'BKG-WEBHOOK-123',
            'status_code' => '200',
            'gross_amount' => '50000.00',
            'signature_key' => 'invalid_signature_hash',
        ]);
        $this->assertSame(['success' => false, 'code' => 403, 'message' => 'Invalid signature'], $invalidSignature);
        $this->assertSame($invalidSignature, $unknown);

        // Valid signature -> 200
        $serverKey = 'midtrans-test-key';
        config(['payment.drivers.midtrans.server_key' => $serverKey]);
        $validSignature = hash('sha512', 'BKG-WEBHOOK-123'.'200'.'50000.00'.$serverKey);
        $result = $webhookAction->execute([
            'order_id' => 'BKG-WEBHOOK-123',
            'status_code' => '200',
            'gross_amount' => '50000.00',
            'signature_key' => $validSignature,
            'transaction_status' => 'settlement',
        ]);
        $this->assertTrue($result['success']);
        $this->assertEquals(200, $result['code']);
        $this->assertEquals(PaymentState::STATUS_SUKSES, $payment->fresh()->status);
    }
}
