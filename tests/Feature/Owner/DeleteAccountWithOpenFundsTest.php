<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Actions\Account\DeleteOwnerAccount;
use App\Models\Booking;
use App\Models\OwnerPayout;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundRequest;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class DeleteAccountWithOpenFundsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'owner',
            'email' => 'owner@example.com',
            'email_verified_at' => now(),
        ]);

        $this->tenant = Tenant::factory()->create([
            'iduser' => $this->user->id,
            'namabisnis' => 'Klinik Sehat',
            'saldo_platform' => 0,
            'payment_mode' => 'platform',
        ]);
    }

    public function test_deletion_rejected_when_tenant_has_positive_balance(): void
    {
        $this->tenant->update(['saldo_platform' => 50000]);

        $response = $this->actingAs($this->user)->delete('/owner/settings/account', [
            'confirm_account' => 'owner@example.com',
            'delete_password' => 'password',
        ]);

        $response->assertSessionHasErrors([
            'confirm_account' => 'Cairkan dulu saldo Anda sebelum menghapus akun.',
        ]);
        $this->assertDatabaseHas('users', ['id' => $this->user->id]);
        $this->assertDatabaseHas('tenants', ['id' => $this->tenant->id]);
    }

    public function test_the_delete_button_is_off_with_the_way_to_the_payout_while_money_is_on_the_balance(): void
    {
        $button = fn (): string => (string) Str::match('/<button type="submit" form="form-delete-business"[^>]*>/', (string) $this->get(route('owner.settings', ['tab' => 'account']))->assertOk()->content());

        $this->tenant->update(['saldo_platform' => 150000]);
        $this->actingAs($this->user);
        $this->assertStringContainsString(' disabled', $button());
        $this->get(route('owner.settings', ['tab' => 'account']))->assertSee('Masih ada saldo Rp150.000')->assertSee(route('owner.payments'));

        $this->tenant->update(['saldo_platform' => 0]);
        $this->assertNotSame('', $button());
        $this->assertStringNotContainsString(' disabled', $button());
    }

    public function test_deletion_rejected_when_tenant_has_negative_balance(): void
    {
        $this->tenant->update(['saldo_platform' => -25000]);

        $response = $this->actingAs($this->user)->delete('/owner/settings/account', [
            'confirm_account' => 'owner@example.com',
            'delete_password' => 'password',
        ]);

        $response->assertSessionHasErrors([
            'confirm_account' => 'Akun tidak dapat dihapus karena saldo minus. Hubungi admin BookQu.',
        ]);
        $this->assertDatabaseHas('users', ['id' => $this->user->id]);
        $this->assertDatabaseHas('tenants', ['id' => $this->tenant->id]);
    }

    public function test_deletion_rejected_when_tenant_has_pending_payout(): void
    {
        $this->tenant->update(['saldo_platform' => 0]);

        OwnerPayout::create([
            'idtenant' => $this->tenant->id,
            'jumlah' => 100000,
            'status' => 'pending',
            'requested_at' => now(),
            'bank_nama' => 'BCA',
            'nomor_rekening' => '1234567890',
            'nama_pemilik_rekening' => 'Owner',
        ]);

        $response = $this->actingAs($this->user)->delete('/owner/settings/account', [
            'confirm_account' => 'owner@example.com',
            'delete_password' => 'password',
        ]);

        $response->assertSessionHasErrors([
            'confirm_account' => 'Masih ada pengajuan pencairan yang sedang diproses.',
        ]);
        $this->assertDatabaseHas('users', ['id' => $this->user->id]);
        $this->assertDatabaseHas('tenants', ['id' => $this->tenant->id]);
    }

    public function test_deletion_rejected_when_tenant_has_approved_payout(): void
    {
        $this->tenant->update(['saldo_platform' => 0]);

        OwnerPayout::create([
            'idtenant' => $this->tenant->id,
            'jumlah' => 100000,
            'status' => 'approved',
            'requested_at' => now(),
            'bank_nama' => 'BCA',
            'nomor_rekening' => '1234567890',
            'nama_pemilik_rekening' => 'Owner',
        ]);

        $response = $this->actingAs($this->user)->delete('/owner/settings/account', [
            'confirm_account' => 'owner@example.com',
            'delete_password' => 'password',
        ]);

        $response->assertSessionHasErrors([
            'confirm_account' => 'Masih ada pengajuan pencairan yang sedang diproses.',
        ]);
        $this->assertDatabaseHas('users', ['id' => $this->user->id]);
        $this->assertDatabaseHas('tenants', ['id' => $this->tenant->id]);
    }

    public function test_deletion_allowed_when_balance_is_zero_and_all_payouts_are_final(): void
    {
        $this->tenant->update(['saldo_platform' => 0]);

        foreach (['success', 'failed', 'rejected'] as $status) {
            OwnerPayout::create([
                'idtenant' => $this->tenant->id,
                'jumlah' => 50000,
                'status' => $status,
                'requested_at' => now(),
                'bank_nama' => 'BCA',
                'nomor_rekening' => '1234567890',
                'nama_pemilik_rekening' => 'Owner',
            ]);
        }

        $userId = $this->user->id;
        $tenantId = $this->tenant->id;

        $response = $this->actingAs($this->user)->delete('/owner/settings/account', [
            'confirm_account' => 'owner@example.com',
            'delete_password' => 'password',
        ]);

        $response->assertRedirect('/');
        $response->assertSessionHas('sukses');
        $this->assertGuest();

        $this->assertDatabaseMissing('users', ['id' => $userId]);
        $this->assertDatabaseMissing('tenants', ['id' => $tenantId]);
    }

    public function test_action_directly_throws_validation_exception_on_open_funds(): void
    {
        $action = app(DeleteOwnerAccount::class);

        // Positive balance
        $this->tenant->update(['saldo_platform' => 100000]);
        try {
            $action->execute($this->user, $this->tenant, 'owner@example.com');
            $this->fail('Expected ValidationException for positive balance');
        } catch (ValidationException $e) {
            $this->assertSame('Cairkan dulu saldo Anda sebelum menghapus akun.', $e->errors()['confirm_account'][0]);
        }

        // Negative balance
        $this->tenant->update(['saldo_platform' => -50000]);
        try {
            $action->execute($this->user, $this->tenant, 'owner@example.com');
            $this->fail('Expected ValidationException for negative balance');
        } catch (ValidationException $e) {
            $this->assertSame('Akun tidak dapat dihapus karena saldo minus. Hubungi admin BookQu.', $e->errors()['confirm_account'][0]);
        }

        // In-flight payout
        $this->tenant->update(['saldo_platform' => 0]);
        OwnerPayout::create([
            'idtenant' => $this->tenant->id,
            'jumlah' => 20000,
            'status' => 'pending',
            'requested_at' => now(),
            'bank_nama' => 'BCA',
            'nomor_rekening' => '1234567890',
            'nama_pemilik_rekening' => 'Owner',
        ]);
        try {
            $action->execute($this->user, $this->tenant, 'owner@example.com');
            $this->fail('Expected ValidationException for open payout');
        } catch (ValidationException $e) {
            $this->assertSame('Masih ada pengajuan pencairan yang sedang diproses.', $e->errors()['confirm_account'][0]);
        }
    }

    public function test_deletion_rejected_while_a_refund_is_not_transferred(): void
    {
        $refund = Refund::create([
            'payment_id' => Payment::factory()->create(['idtenant' => $this->tenant->id, 'status' => 'sukses'])->id,
            'jumlah' => 100000, 'status' => 'pending',
        ]);

        // A failed transfer can be retried, so the customer is still owed the money.
        foreach (['pending', 'failed'] as $status) {
            $refund->update(['status' => $status]);
            $this->assertDeletionRefused('Masih ada refund yang belum selesai ditransfer.');
            $this->assertDatabaseHas('refunds', ['id' => $refund->id, 'status' => $status]);
        }

        $refund->update(['status' => 'processed']);
        app(DeleteOwnerAccount::class)->execute($this->user, $this->tenant, 'owner@example.com');
        $this->assertDatabaseMissing('tenants', ['id' => $this->tenant->id]);
    }

    public function test_deletion_rejected_while_a_refund_request_is_open(): void
    {
        $payment = Payment::factory()->create(['idtenant' => $this->tenant->id, 'status' => 'sukses']);
        $booking = Booking::factory()->create(['idtenant' => $this->tenant->id, 'idpayment' => $payment->id, 'status' => 'paid']);
        $request = RefundRequest::create([
            'idtenant' => $this->tenant->id, 'idpayment' => $payment->id, 'booking_id' => $booking->id, 'reason' => 'Batal',
            'bank_nama' => 'BCA', 'nomor_rekening' => '123', 'nama_pemilik_rekening' => 'Rani', 'status' => 'open',
        ]);

        $this->assertDeletionRefused('Masih ada permintaan refund yang belum diputuskan.');
        $this->assertDatabaseHas('refund_requests', ['id' => $request->id, 'status' => 'open']);
    }

    public function test_deletion_reads_the_current_balance_not_the_loaded_model(): void
    {
        // A payment is credited after the request loaded the tenant.
        Tenant::whereKey($this->tenant->id)->update(['saldo_platform' => 75000]);
        $this->assertEquals(0, (float) $this->tenant->saldo_platform);

        $this->assertDeletionRefused('Cairkan dulu saldo Anda sebelum menghapus akun.');
    }

    private function assertDeletionRefused(string $message): void
    {
        try {
            app(DeleteOwnerAccount::class)->execute($this->user, $this->tenant, 'owner@example.com');
            $this->fail('Expected the deletion to be refused: '.$message);
        } catch (ValidationException $e) {
            $this->assertSame($message, $e->errors()['confirm_account'][0]);
        }
        $this->assertDatabaseHas('users', ['id' => $this->user->id]);
        $this->assertDatabaseHas('tenants', ['id' => $this->tenant->id]);
    }

    #[TestWith(['pending', 'pending', 'Ada pembayaran online pelanggan yang baru saja berjalan. Coba lagi 24 jam setelah pembayaran terakhir ditutup.'])]
    #[TestWith(['cancelled', 'gagal', 'Ada pembayaran online pelanggan yang baru saja berjalan. Coba lagi 24 jam setelah pembayaran terakhir ditutup.'])]
    public function test_deletion_rejected_while_an_online_payment_can_still_arrive(string $booking, string $payment, string $message): void
    {
        $this->customerBooking($booking, $payment, '-1 day');

        $this->deleteAccount()->assertSessionHasErrors(['confirm_account' => $message]);
        $this->assertDatabaseHas('tenants', ['id' => $this->tenant->id]);
    }

    public function test_deletion_rejected_while_a_customer_still_has_a_session_to_come(): void
    {
        $this->customerBooking('paid', 'sukses', '+7 days');

        $this->deleteAccount()->assertSessionHasErrors([
            'confirm_account' => 'Masih ada booking hari ini atau nanti. Selesaikan atau batalkan dulu supaya pelanggan mendapat kabar.',
        ]);
        $this->assertDatabaseHas('tenants', ['id' => $this->tenant->id]);
    }

    public function test_deletion_allowed_when_every_session_and_payment_is_in_the_past(): void
    {
        $this->customerBooking('completed', 'sukses', '-7 days');
        $this->customerBooking('cancelled', 'gagal', '-7 days');
        DB::table('payments')->where('status', 'gagal')->update(['updated_at' => now()->subDays(2)]);

        $this->deleteAccount()->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('tenants', ['id' => $this->tenant->id]);
    }

    private function customerBooking(string $status, string $paymentStatus, string $when): void
    {
        $payment = Payment::factory()->create(['idtenant' => $this->tenant->id, 'metode' => 'singapay', 'provider' => 'singapay', 'status' => $paymentStatus]);
        Booking::factory()->create(['idtenant' => $this->tenant->id, 'idpayment' => $payment->id, 'status' => $status, 'tanggalbooking' => now('Asia/Jakarta')->modify($when)->toDateString()]);
    }

    /** @return TestResponse<Response> */
    private function deleteAccount(): TestResponse
    {
        return $this->actingAs($this->user)->delete('/owner/settings/account', [
            'confirm_account' => 'owner@example.com',
            'delete_password' => 'password',
        ]);
    }
}
