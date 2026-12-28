<?php

namespace Tests\Feature\Payout;

use App\Actions\Payment\PaymentLifecycle;
use App\Domain\Payment\PaymentTransition;
use App\Models\Booking;
use App\Models\OwnerPayout;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantPayoutAccount;
use App\Models\User;
use App\Notifications\OwnerPayoutStatusChangedNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * BQ-015: balance crediting (after fees, BQ-181), refund debit, payout request and admin review.
 */
class OwnerPayoutFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Tenant $tenant;

    private User $admin;

    private TenantPayoutAccount $payoutAccount;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-01 08:00:00', 'Asia/Jakarta'));
        Mail::fake();
        Notification::fake();

        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id, 'saldo_platform' => 0, 'payment_mode' => 'platform']);
        $this->admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);

        $this->payoutAccount = TenantPayoutAccount::create([
            'idtenant' => $this->tenant->id,
            'bank_kode' => 'BCA',
            'bank_nama' => 'BCA',
            'nomor_rekening' => '1234567890',
            'nama_pemilik_rekening' => 'Pemilik',
            'is_default' => true,
            'changed_at' => now(),
        ]);
    }

    public function test_provider_success_credits_the_amount_after_fees_once(): void
    {
        $payment = $this->pendingBookingPayment(150000);

        app(PaymentLifecycle::class)->transition($payment, PaymentTransition::ProviderSucceeded);
        app(PaymentLifecycle::class)->transition($payment->fresh(), PaymentTransition::ProviderSucceeded);

        // D-032 point 8 on Basic: 0.7% for the provider (1.050) and 1.000 for the platform.
        $this->assertEquals(147950, (float) $this->tenant->fresh()->saldo_platform);
        $this->assertNotNull($payment->fresh()->balance_credited_at);
    }

    public function test_failed_or_owner_settled_payments_credit_nothing(): void
    {
        app(PaymentLifecycle::class)->transition($this->pendingBookingPayment(100000), PaymentTransition::ProviderFailed);
        app(PaymentLifecycle::class)->transition($this->pendingBookingPayment(100000), PaymentTransition::SettledByOwner);

        $this->assertEquals(0, (float) $this->tenant->fresh()->saldo_platform);
    }

    public function test_refund_of_a_credited_payment_is_debited(): void
    {
        $payment = $this->pendingBookingPayment(120000);
        app(PaymentLifecycle::class)->transition($payment, PaymentTransition::ProviderSucceeded);
        $booking = Booking::withoutGlobalScopes()->where('idpayment', $payment->id)->firstOrFail();
        $booking->update(['status' => 'cancelled']);

        app(PaymentLifecycle::class)->refundCancelledBooking($booking->fresh());

        // D-032 point 18: the customer gets the full amount, the fees (840 + 1.000) stay with the owner.
        $this->assertEquals(-1840, (float) $this->tenant->fresh()->saldo_platform);
    }

    public function test_owner_request_holds_the_amount_and_stores_the_bank_account(): void
    {
        $this->tenant->update(['saldo_platform' => 300000]);

        $this->actingAs($this->owner)->post('/owner/payouts', [
            'request_key' => (string) Str::uuid(),
            'jumlah' => 100000,
            'payout_account_id' => $this->payoutAccount->id,
        ])->assertRedirect(route('owner.payments', ['tab' => 'saldo']));

        $this->assertDatabaseHas('owner_payouts', ['idtenant' => $this->tenant->id, 'status' => 'pending', 'nomor_rekening' => '1234567890']);
        $this->assertEquals(200000, (float) $this->tenant->fresh()->saldo_platform);
        $this->actingAs($this->owner)->get(route('owner.payments', ['tab' => 'saldo']))->assertOk()
            ->assertSee('Pencairan berjalan')->assertSee('Rp100.000')->assertDontSee('id="withdraw-form"', false);
    }

    public function test_owner_request_requires_a_valid_bank_account(): void
    {
        $this->tenant->update(['saldo_platform' => 300000]);

        $this->actingAs($this->owner)->post('/owner/payouts', [
            'request_key' => (string) Str::uuid(),
            'jumlah' => 100000,
            'payout_account_id' => 999999,
        ])->assertSessionHasErrors(['payout_account_id']);
        $this->assertDatabaseCount('owner_payouts', 0);
    }

    public function test_payout_history_is_paginated_to_15_records_per_page(): void
    {
        for ($i = 1; $i <= 17; $i++) {
            OwnerPayout::create([
                'idtenant' => $this->tenant->id,
                'request_key' => (string) Str::uuid(),
                'jumlah' => 10000 + ($i * 1000),
                'status' => 'pending',
                'requested_at' => now()->subMinutes(20 - $i),
                'bank_nama' => 'BCA',
                'nomor_rekening' => '1234567890',
                'nama_pemilik_rekening' => 'Owner',
            ]);
        }

        // The newest one runs in its own block, so sixteen are left for the list.
        $responsePage1 = $this->actingAs($this->owner)->get(route('owner.payments', ['tab' => 'saldo']));
        $responsePage1->assertOk();
        $this->assertCount(15, $responsePage1->viewData('payouts'));

        $responsePage2 = $this->actingAs($this->owner)->get(route('owner.payments', ['tab' => 'saldo', 'pencairan' => 2]));
        $responsePage2->assertOk();
        $this->assertCount(1, $responsePage2->viewData('payouts'));
    }

    public function test_payout_request_is_idempotent_with_same_request_key(): void
    {
        $this->tenant->update(['saldo_platform' => 300000]);
        $requestKey = (string) Str::uuid();

        $payload = [
            'request_key' => $requestKey,
            'jumlah' => 100000,
            'payout_account_id' => $this->payoutAccount->id,
        ];

        $this->actingAs($this->owner)->postJson('/owner/payouts', $payload)->assertOk()->assertJsonPath('redirect', route('owner.payments', ['tab' => 'saldo']));
        $this->assertEquals(200000, (float) $this->tenant->fresh()->saldo_platform);
        $this->assertDatabaseCount('owner_payouts', 1);

        // Retry the same submission after the first response is lost.
        $this->actingAs($this->owner)->postJson('/owner/payouts', $payload)->assertOk()->assertJsonPath('redirect', route('owner.payments', ['tab' => 'saldo']));
        $this->assertEquals(200000, (float) $this->tenant->fresh()->saldo_platform);
        $this->assertDatabaseCount('owner_payouts', 1);
        $this->assertDatabaseHas('owner_payouts', ['idtenant' => $this->tenant->id, 'request_key' => $requestKey, 'jumlah' => 100000]);
    }

    public function test_payout_requests_with_different_request_keys_create_distinct_payouts(): void
    {
        config(['payouts.max_open' => null]);
        $this->tenant->update(['saldo_platform' => 300000]);

        $this->actingAs($this->owner)->post('/owner/payouts', [
            'request_key' => (string) Str::uuid(),
            'jumlah' => 100000,
            'payout_account_id' => $this->payoutAccount->id,
        ])->assertRedirect(route('owner.payments', ['tab' => 'saldo']));

        $this->actingAs($this->owner)->post('/owner/payouts', [
            'request_key' => (string) Str::uuid(),
            'jumlah' => 50000,
            'payout_account_id' => $this->payoutAccount->id,
        ])->assertRedirect(route('owner.payments', ['tab' => 'saldo']));

        $this->assertEquals(150000, (float) $this->tenant->fresh()->saldo_platform);
        $this->assertDatabaseCount('owner_payouts', 2);
    }

    public function test_balance_view_renders_request_key_and_alpine_double_submit_protection(): void
    {
        $this->tenant->update(['saldo_platform' => 300000]);
        $response = $this->actingAs($this->owner)->get(route('owner.payments', ['tab' => 'saldo']));
        $response->assertOk();
        $response->assertSee('name="request_key"', false);
        $response->assertSee('Permintaan yang sama tidak menjadi dua pencairan');
        $response->assertSee('submitPayout($refs.payoutForm)', false);
        $response->assertSee(':disabled="payoutSubmitting"', false);
        $response->assertSee('Memproses…');
        $response->assertSee('Riwayat pencairan'); // BQ-141: Pembayaran page copy (owner-portal.md §8.12)
        $response->assertDontSee('Riwayat Penarikan Dana Terbaru');
    }

    public function test_admin_approves_then_records_the_transfer_with_proof(): void
    {
        Storage::fake('local');
        $payout = $this->payout(100000);

        $this->actingAsAdmin($this->admin)->post(route('admin.payouts.approve', $payout->id))->assertSessionHasNoErrors();
        $this->actingAsAdmin($this->admin)->post(route('admin.payouts.complete', $payout->id), [
            'transfer_reference' => 'TRF-001', 'proof' => UploadedFile::fake()->create('bukti.pdf', 20, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $payout = OwnerPayout::withoutGlobalScopes()->findOrFail($payout->id);
        $this->assertSame('success', $payout->status);
        $this->assertSame('TRF-001', $payout->transfer_reference);
        $this->assertSame($this->admin->id, $payout->processed_by);
        Storage::disk('local')->assertExists($payout->proof_path);
        $this->assertEquals(0, (float) $this->tenant->fresh()->saldo_platform);
        Notification::assertSentToTimes($this->owner, OwnerPayoutStatusChangedNotification::class, 2);

        $this->actingAs($this->owner)->get(route('owner.payouts.proof', $payout->id))->assertOk();
    }

    public function test_rejected_and_failed_payouts_return_the_amount(): void
    {
        $rejected = $this->payout(100000);
        $failed = $this->payout(50000);

        $this->actingAsAdmin($this->admin)->post(route('admin.payouts.reject', $rejected->id), ['rejection_reason' => 'Rekening tidak valid']);
        $this->actingAsAdmin($this->admin)->post(route('admin.payouts.approve', $failed->id));
        $this->actingAsAdmin($this->admin)->post(route('admin.payouts.fail', $failed->id), ['rejection_reason' => 'Transfer ditolak bank']);

        $this->assertEquals(150000, (float) $this->tenant->fresh()->saldo_platform);
        $this->assertDatabaseHas('owner_payouts', ['id' => $rejected->id, 'status' => 'rejected', 'rejection_reason' => 'Rekening tidak valid']);
        $this->assertDatabaseHas('owner_payouts', ['id' => $failed->id, 'status' => 'failed']);
    }

    public function test_a_finished_payout_cannot_change_again_and_funds_return_only_once(): void
    {
        $payout = $this->payout(100000);
        $this->actingAsAdmin($this->admin)->post(route('admin.payouts.reject', $payout->id), ['rejection_reason' => 'Duplikat']);

        $this->actingAsAdmin($this->admin)->post(route('admin.payouts.reject', $payout->id), ['rejection_reason' => 'Lagi'])->assertSessionHasErrors('payout');
        $this->actingAsAdmin($this->admin)->post(route('admin.payouts.approve', $payout->id))->assertSessionHasErrors('payout');

        $this->assertEquals(100000, (float) $this->tenant->fresh()->saldo_platform);
    }

    public function test_only_admins_review_payouts(): void
    {
        $payout = $this->payout(100000);

        $this->actingAs($this->owner)->get(route('admin.payouts'))->assertForbidden();
        $this->actingAs($this->owner)->post(route('admin.payouts.approve', $payout->id))->assertForbidden();
        $this->assertSame('pending', OwnerPayout::withoutGlobalScopes()->findOrFail($payout->id)->status);
        $this->actingAsAdmin($this->admin)->get(route('admin.payouts'))->assertOk()->assertSee('1234567890');
    }

    public function test_an_owner_cannot_download_another_tenants_proof(): void
    {
        Storage::fake('local');
        $otherOwner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $otherTenant = Tenant::factory()->create(['iduser' => $otherOwner->id]);
        $foreign = OwnerPayout::withoutGlobalScopes()->create([
            'idtenant' => $otherTenant->id, 'jumlah' => 10000, 'status' => 'success', 'requested_at' => now(),
            'proof_path' => UploadedFile::fake()->create('x.pdf', 1)->store('payout-proofs', 'local'),
        ]);

        $this->actingAs($this->owner)->get(route('owner.payouts.proof', $foreign->id))->assertNotFound();
    }

    private function pendingBookingPayment(int $amount): Payment
    {
        $service = Service::factory()->create(['idtenant' => $this->tenant->id]);
        $schedule = Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $service->id]);
        $payment = Payment::factory()->create(['idtenant' => $this->tenant->id, 'jumlah' => $amount, 'provider' => 'midtrans']);
        Booking::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $service->id, 'idschedule' => $schedule->id,
            'idpayment' => $payment->id, 'status' => 'pending',
        ]);

        return $payment;
    }

    private function payout(int $amount): OwnerPayout
    {
        return OwnerPayout::withoutGlobalScopes()->create([
            'idtenant' => $this->tenant->id, 'jumlah' => $amount, 'status' => 'pending', 'requested_at' => now(),
            'bank_nama' => 'BCA', 'nomor_rekening' => '1234567890', 'nama_pemilik_rekening' => 'Pemilik',
        ]);
    }

    public function test_the_configured_minimum_payout_amount_is_applied_and_named(): void
    {
        config(['payouts.min_amount' => 50000]);
        $this->tenant->update(['saldo_platform' => 300000]);

        $this->actingAs($this->owner)->post('/owner/payouts', [
            'request_key' => (string) Str::uuid(),
            'jumlah' => 20000,
            'payout_account_id' => $this->payoutAccount->id,
        ])->assertSessionHasErrors('jumlah');

        $this->assertStringContainsString('Rp50.000', session('errors')->first('jumlah'));
        $this->assertDatabaseCount('owner_payouts', 0);
        $this->actingAs($this->owner)->get(route('owner.payments', ['tab' => 'saldo']))
            ->assertOk()
            ->assertSee('Minimal Rp50.000')
            ->assertDontSee('Minimal Rp 10.000');
    }

    public function test_a_lower_configured_minimum_accepts_smaller_payouts(): void
    {
        config(['payouts.min_amount' => 5000]);
        $this->tenant->update(['saldo_platform' => 300000]);

        $this->actingAs($this->owner)->post('/owner/payouts', [
            'request_key' => (string) Str::uuid(),
            'jumlah' => 6000,
            'payout_account_id' => $this->payoutAccount->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('owner_payouts', ['idtenant' => $this->tenant->id, 'jumlah' => 6000]);
    }

    public function test_a_balance_below_the_minimum_can_only_be_withdrawn_whole(): void
    {
        $this->tenant->update(['saldo_platform' => 7937]);
        $request = fn (int $amount) => $this->actingAs($this->owner)->post('/owner/payouts', [
            'request_key' => (string) Str::uuid(), 'jumlah' => $amount, 'payout_account_id' => $this->payoutAccount->id,
        ]);

        $this->actingAs($this->owner)->get(route('owner.payments', ['tab' => 'saldo']))->assertOk()->assertSee('Minimal Rp7.937');
        $request(5000)->assertSessionHasErrors(['jumlah' => 'Jumlah pencairan minimal Rp7.937.']);
        $request(8000)->assertSessionHasErrors('jumlah');
        $this->assertDatabaseCount('owner_payouts', 0);

        $request(7937)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('owner_payouts', ['idtenant' => $this->tenant->id, 'jumlah' => 7937]);
        $this->assertSame(0.0, (float) $this->tenant->fresh()->saldo_platform);
        $request(1)->assertSessionHasErrors('jumlah');
    }

    public function test_approved_by_references_users_and_is_cleared_when_the_admin_is_deleted(): void
    {
        $foreignKeys = collect(Schema::getForeignKeys('owner_payouts'));
        $approvedBy = $foreignKeys->first(fn (array $key): bool => $key['columns'] === ['approved_by']);

        $this->assertNotNull($approvedBy);
        $this->assertSame('users', $approvedBy['foreign_table']);
        $this->assertSame(['id'], $approvedBy['foreign_columns']);
        $this->assertSame('set null', strtolower((string) $approvedBy['on_delete']));
    }
}
