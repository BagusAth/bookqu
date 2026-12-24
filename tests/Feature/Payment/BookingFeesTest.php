<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Actions\Booking\CancelBooking;
use App\Actions\Booking\CreateWalkInBooking;
use App\Actions\Payment\CreateBookingPayment;
use App\Actions\Payment\PaymentLifecycle;
use App\Actions\Payment\PaymentOutcomeIntake;
use App\Actions\Payment\ProcessRefundTransfer;
use App\Actions\Payout\GetBalanceLedger;
use App\Actions\Payout\TenantBalanceLedger;
use App\Domain\Payment\PaymentState;
use App\Domain\Payment\PaymentTransition;
use App\Domain\Payment\PaymentTransitionOutcome;
use App\Domain\Payment\ProviderOutcome;
use App\Domain\Payment\RefundCause;
use App\Domain\Payment\RefundRequestState;
use App\Domain\Subscription\PlanCapability;
use App\Models\Booking;
use App\Models\OwnerPayout;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

/**
 * BQ-181 part 8 (D-032 points 8 and 18, ADR-0025 decisions 6 and 7): fees are taken from the owner's balance once,
 * and a refund returns the full amount to the customer.
 */
class BookingFeesTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();
        Queue::fake();
        $this->tenant = Tenant::factory()->create(['iduser' => User::factory()->create(['role' => 'owner'])->id, 'saldo_platform' => 0]);
    }

    /** @return array<string, array{?string, int, int, int, int}> plan, amount, provider fee, platform fee, net */
    public static function fees(): array
    {
        return [
            'Basic' => [null, 100000, 700, 1000, 98300],
            'Basic, provider fee rounded up' => [null, 75001, 526, 1000, 73475],
            'Basic+' => [PlanCapability::BASIC_PLUS, 100000, 700, 0, 99300],
            'Premium' => [PlanCapability::PREMIUM, 100000, 700, 0, 99300],
            'smaller than both fees' => [null, 500, 4, 496, 0],
            'one rupiah' => [null, 1, 1, 0, 0],
        ];
    }

    #[DataProvider('fees')]
    public function test_the_fees_of_the_plan_are_frozen_and_the_net_amount_enters_the_balance(?string $plan, int $amount, int $provider, int $platform, int $net): void
    {
        if ($plan !== null) {
            $this->givePlan($this->tenant, $plan);
        }

        $payment = $this->paid($amount);

        $this->assertSame([$provider, $platform], [$payment->provider_fee, $payment->platform_fee]);
        $this->assertSame((float) $net, (float) $payment->net_amount);
        $this->assertSame((float) $amount, (float) $payment->jumlah, 'The customer price never changes.');
        $this->assertSame((float) $net, $this->balance());
    }

    public function test_repeated_and_late_provider_events_take_the_fees_once_at_the_plan_of_the_first_credit(): void
    {
        $payment = $this->pending(100000);
        $outcome = new ProviderOutcome('midtrans', [(string) $payment->order_id], 'sukses', '100000.00', 'IDR', 'TRX-1', 'qris');

        app(PaymentOutcomeIntake::class)->receive($outcome);
        $this->givePlan($this->tenant);
        app(PaymentOutcomeIntake::class)->receive($outcome);
        app(PaymentOutcomeIntake::class)->check($payment->fresh());
        app(PaymentLifecycle::class)->transition($payment->fresh(), PaymentTransition::ProviderSucceeded);
        app(PaymentLifecycle::class)->transition($payment->fresh(), PaymentTransition::Expired);
        app(TenantBalanceLedger::class)->creditPaidBooking($payment->fresh());

        $this->assertSame([700, 1000], [$payment->fresh()->provider_fee, $payment->fresh()->platform_fee]);
        $this->assertSame(98300.0, $this->balance());
        $this->assertSame(0, Refund::count());
    }

    public function test_a_payment_group_pays_the_platform_fee_once(): void
    {
        $payment = $this->pending(200000, slots: 2);
        app(PaymentLifecycle::class)->transition($payment, PaymentTransition::ProviderSucceeded);

        $this->assertSame(200000.0 - 1400 - 1000, $this->balance());
    }

    public function test_free_walk_in_and_settled_payments_have_no_fee_and_no_credit(): void
    {
        $free = app(CreateBookingPayment::class)->createFreePayment($this->tenant, ['namapelanggan' => 'Rani', 'email' => 'rani@example.com', 'nomorhp' => '081234567890']);
        $schedule = $this->slot();
        $walkIn = app(CreateWalkInBooking::class)->execute($this->tenant, ['idschedule' => $schedule->id, 'namapelanggan' => 'Budi', 'nomorhp' => '081234567891', 'metode' => 'transfer']);
        $settled = $this->pending(100000, provider: null);
        app(PaymentLifecycle::class)->transition($settled, PaymentTransition::SettledByOwner, 'transfer');

        $this->assertNotNull($walkIn);
        foreach ([$free->id, $walkIn->idpayment, $settled->id] as $id) {
            $payment = Payment::withoutGlobalScopes()->findOrFail($id);
            $this->assertSame('sukses', $payment->status);
            $this->assertSame([0, 0, null, null], [$payment->provider_fee, $payment->platform_fee, $payment->net_amount, $payment->balance_credited_at]);
        }
        $this->assertSame(0.0, $this->balance());
    }

    public function test_a_payment_credited_before_the_fees_keeps_fee_zero_and_refunds_in_full(): void
    {
        $old = $this->creditedBeforeFees(120000);

        app(PaymentLifecycle::class)->transition($old, PaymentTransition::ProviderSucceeded);
        $this->assertSame([0, 0, null], [$old->fresh()->provider_fee, $old->fresh()->platform_fee, $old->fresh()->net_amount]);
        $this->assertSame(120000.0, $this->balance());
        $this->assertReconciled();

        $this->cancel($old, businessCancellation: true);
        $this->assertSame(0.0, $this->balance());
        $this->assertReconciled();
    }

    public function test_a_refund_by_the_business_or_the_customer_leaves_the_fees_with_the_owner(): void
    {
        $first = $this->paid(100000);
        $second = $this->paid(50000);
        $this->assertSame(98300.0 + 48650.0, $this->balance());

        $this->cancel($first, businessCancellation: true);
        $this->cancel($second, businessCancellation: false);

        $this->assertSame(['business_cancel', 'customer_request'], Refund::orderBy('id')->pluck('cause')->all());
        $this->assertSame([100000.0, 50000.0], Refund::orderBy('id')->pluck('jumlah')->map(fn ($amount): float => (float) $amount)->all());
        $this->assertSame([0, 0], Refund::orderBy('id')->pluck('fees_returned')->all());
        $this->assertSame(-1700.0 - 1350.0, $this->balance());
        $this->assertReconciled();
    }

    public function test_half_a_refund_debits_only_that_half(): void
    {
        $payment = $this->paid(100000);
        $booking = $this->bookingOf($payment);
        $booking->update(['status' => 'cancelled']);
        app(PaymentLifecycle::class)->refundCancelledBooking($booking->fresh(), decision: RefundRequestState::AcceptedHalf);

        $this->assertSame(48300.0, $this->balance());
        $this->assertReconciled();
    }

    public function test_owner_cancellation_through_the_booking_flow_refunds_the_full_price_once(): void
    {
        $payment = $this->paid(100000);
        $booking = $this->bookingOf($payment);

        $this->assertTrue(app(CancelBooking::class)->execute($booking, 'owner', 'Lokasi ditutup')['success']);
        app(PaymentLifecycle::class)->refundCancelledBooking($booking->fresh(), 'Ulang', businessCancellation: true);

        $this->assertSame(100000.0, (float) Refund::sole()->jumlah);
        $this->assertSame(-1700.0, $this->balance());
    }

    /** @return array<string, array{RefundCause}> */
    public static function bookQuCauses(): array
    {
        return ['late success' => [RefundCause::LateSuccess], 'double payment' => [RefundCause::DoublePayment]];
    }

    #[DataProvider('bookQuCauses')]
    public function test_a_refund_caused_by_bookqu_returns_both_fees_exactly_once(RefundCause $cause): void
    {
        $payment = $this->paid(100000);
        $refund = Refund::create(['payment_id' => $payment->id, 'jumlah' => 100000, 'status' => 'pending', 'cause' => $cause->value]);

        app(TenantBalanceLedger::class)->debitRefund($payment, $refund);
        app(TenantBalanceLedger::class)->debitRefund($payment, $refund->fresh());

        $this->assertSame(1700, $refund->fresh()->fees_returned);
        $this->assertSame(0.0, $this->balance());
        $this->assertReconciled();
    }

    public function test_money_arriving_after_expiry_is_refunded_in_full_without_touching_the_balance(): void
    {
        $payment = $this->pending(100000);
        app(PaymentLifecycle::class)->transition($payment, PaymentTransition::Expired);

        foreach (range(1, 2) as $attempt) {
            $result = app(PaymentLifecycle::class)->transition($payment, PaymentTransition::ProviderSucceeded, 'qris');
            $this->assertSame(PaymentTransitionOutcome::RefundOwed, $result->outcome);
        }

        $this->assertSame(['late_success', 100000.0], [Refund::sole()->cause, (float) Refund::sole()->jumlah]);
        $this->assertSame([0, null], [$payment->fresh()->provider_fee, $payment->fresh()->balance_credited_at]);
        $this->assertSame(0.0, $this->balance());
        $this->assertReconciled();
    }

    public function test_an_online_success_on_a_cash_payment_is_refunded_and_never_credited(): void
    {
        $payment = $this->pending(100000);
        // Historical state from before ADR-0023: a payment with a provider link that was settled in cash.
        $payment->update(['snap_token' => 'open-link', 'status' => 'sukses', 'metode' => PaymentState::METODE_CASH]);
        $this->bookingOf($payment)->update(['status' => 'paid']);

        foreach (range(1, 2) as $attempt) {
            app(PaymentLifecycle::class)->transition($payment, PaymentTransition::ProviderSucceeded, 'qris');
        }

        $this->assertSame('double-payment', Refund::sole()->cause);
        $this->assertNull($payment->fresh()->balance_credited_at);
        $this->assertSame(0.0, $this->balance());
    }

    public function test_a_failed_and_reopened_refund_moves_the_balance_once(): void
    {
        $payment = $this->paid(100000);
        $this->cancel($payment, businessCancellation: true);
        $process = app(ProcessRefundTransfer::class);

        foreach (['failed', 'pending', 'processed'] as $status) {
            $process->execute(Refund::sole(), $status, 'TRF-1', 'Rekening salah');
            $this->assertSame(-1700.0, $this->balance(), $status);
        }
        $this->assertReconciled();
    }

    public function test_the_balance_equals_nets_minus_refunds_minus_payouts(): void
    {
        $this->creditedBeforeFees(120000);
        $this->paid(100000);
        $refunded = $this->paid(80000);
        $this->cancel($refunded, businessCancellation: true);
        $this->givePlan($this->tenant);
        $this->paid(149000);
        OwnerPayout::withoutGlobalScopes()->create([
            'idtenant' => $this->tenant->id, 'jumlah' => 60000, 'status' => 'pending', 'requested_at' => now(),
            'bank_nama' => 'BCA', 'nomor_rekening' => '1234567890', 'nama_pemilik_rekening' => 'Pemilik',
        ]);
        Tenant::whereKey($this->tenant->id)->decrement('saldo_platform', 60000);

        $nets = 120000 + (100000 - 1700) + (80000 - 560 - 1000) + (149000 - 1043);
        $this->assertSame((float) ($nets - 80000 - 60000), $this->balance());
        $this->assertReconciled();
    }

    public function test_the_fees_stay_out_of_a_serialized_payment(): void
    {
        $this->assertEmpty(array_intersect(['provider_fee', 'platform_fee', 'net_amount'], array_keys($this->paid(100000)->toArray())));
    }

    private function assertReconciled(): void
    {
        $this->assertSame($this->balance(), app(GetBalanceLedger::class)->execute($this->tenant)['total']);
    }

    private function balance(): float
    {
        return (float) $this->tenant->fresh()->saldo_platform;
    }

    private function cancel(Payment $payment, bool $businessCancellation): void
    {
        $booking = $this->bookingOf($payment);
        $booking->update(['status' => 'cancelled']);
        app(PaymentLifecycle::class)->refundCancelledBooking($booking->fresh(), 'Batal', businessCancellation: $businessCancellation);
    }

    private function bookingOf(Payment $payment): Booking
    {
        return Booking::withoutGlobalScopes()->where('idpayment', $payment->id)->firstOrFail();
    }

    private function paid(int $amount): Payment
    {
        $payment = $this->pending($amount);
        app(PaymentLifecycle::class)->transition($payment, PaymentTransition::ProviderSucceeded);

        return $payment->fresh();
    }

    private function creditedBeforeFees(int $amount): Payment
    {
        $payment = $this->pending($amount);
        $this->bookingOf($payment)->update(['status' => 'paid']);
        Payment::withoutGlobalScopes()->whereKey($payment->id)->update(['status' => 'sukses', 'balance_credited_at' => now()->subMonth()]);
        Tenant::whereKey($this->tenant->id)->increment('saldo_platform', $amount);

        return $payment->fresh();
    }

    private function slot(): Schedule
    {
        $service = Service::factory()->create(['idtenant' => $this->tenant->id]);

        return Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $service->id, 'tanggal' => now()->addDays(2)->toDateString()]);
    }

    private function pending(int $amount, int $slots = 1, ?string $provider = 'midtrans'): Payment
    {
        $payment = Payment::factory()->create(['idtenant' => $this->tenant->id, 'jumlah' => $amount, 'provider' => $provider]);
        for ($i = 0; $i < $slots; $i++) {
            $schedule = $this->slot();
            Booking::factory()->create([
                'idtenant' => $this->tenant->id, 'idlayanan' => $schedule->idlayanan, 'idschedule' => $schedule->id,
                'idpayment' => $payment->id, 'status' => 'pending',
            ]);
        }

        return $payment;
    }
}
