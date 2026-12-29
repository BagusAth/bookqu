<?php

namespace Tests\Feature\Owner;

use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\TenantPayoutAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    protected User $user;

    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $this->tenant = Tenant::factory()->create([
            'iduser' => $this->user->id,
            'namabisnis' => 'Test Business',
            'saldo_platform' => 500000,
        ]);
    }

    public function test_owner_can_view_settings_page(): void
    {
        $response = $this->actingAs($this->user)->get('/owner/settings');
        $response->assertStatus(200);
        $response->assertSeeText('Profil bisnis');
    }

    /** §8.14 Notifikasi: every member sees only the topics that hold an event of their own. */
    public function test_notification_topics_follow_the_role_of_the_member(): void
    {
        $topics = fn (User $user): array => array_column($this->actingAs($user)->get(route('owner.settings', ['tab' => 'notifications']))->assertOk()->viewData('notificationGroups'), 'title');

        $this->assertSame(['Booking', 'Uang', 'Paket'], $topics($this->user));

        $this->givePlan($this->tenant);
        $kasir = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        TenantMember::create(['idtenant' => $this->tenant->id, 'iduser' => $kasir->id, 'role' => 'kasir', 'accepted_at' => now()]);
        app()->forgetScopedInstances();
        $this->assertSame([], $topics($kasir));
    }

    public function test_owner_can_update_business_profile(): void
    {
        $response = $this->actingAs($this->user)->post('/owner/settings/profile', [
            'namabisnis' => 'Updated Business Name',
            'jenisbisnis' => 'Barbershop',
            'alamat' => 'Jl. Baru No. 45',
            'nomorhp' => '08987654321',
            'deskripsi' => 'Deskripsi baru',
        ]);

        $response->assertRedirect('/owner/settings');
        $response->assertSessionHas('sukses');

        $this->assertDatabaseHas('tenants', [
            'id' => $this->tenant->id,
            'namabisnis' => 'Updated Business Name',
            'jenisbisnis' => 'Barbershop',
        ]);
    }

    public function test_business_slug_and_contact_fields_can_change_independently_of_the_name(): void
    {
        $oldSlug = $this->tenant->slug;
        $payload = [
            'namabisnis' => $this->tenant->namabisnis,
            'jenisbisnis' => $this->tenant->jenisbisnis,
            'alamat' => $this->tenant->alamat,
            'nomorhp' => $this->tenant->nomorhp,
            'slug' => 'alamat-booking-baru',
            'business_email' => 'bisnis@example.test',
            'map_url' => 'https://maps.example.test/123',
        ];
        $this->actingAs($this->user)->post(route('owner.settings.profile'), $payload)
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tenants', ['id' => $this->tenant->id, 'slug' => $payload['slug'],
            'business_email' => $payload['business_email'], 'map_url' => $payload['map_url']]);
        $this->get('/'.$oldSlug)->assertNotFound();
        $this->post(route('owner.settings.profile'), array_replace($payload, ['slug' => 'owner']))
            ->assertSessionHasErrors('slug');
    }

    public function test_gateway_settings_can_no_longer_be_saved_from_the_owner_portal(): void
    {
        // D-016, BQ-141 (AC-PAY-05): the gateway form is removed, even where the module is released.
        config(['modules.direct-payment' => 'released']);
        $before = $this->tenant->fresh()->payment_mode;

        $this->actingAs($this->user)->post('/owner/settings/payment', [
            'payment_mode' => 'owner',
            'midtrans_environment' => 'sandbox',
            'midtrans_sandbox_merchant_id' => 'G123456789',
            'midtrans_sandbox_client_key' => 'SB-Mid-client-XXXX',
            'midtrans_sandbox_server_key' => 'SB-Mid-server-YYYY',
        ])->assertNotFound();

        $this->assertSame($before, $this->tenant->fresh()->payment_mode);
        $this->assertDatabaseMissing('tenants', ['id' => $this->tenant->id, 'midtrans_sandbox_merchant_id' => 'G123456789']);
    }

    public function test_owner_can_request_payout(): void
    {
        // Staged module under test is released explicitly (ADR-0011)
        config(['modules.balance' => 'released']);

        $account = TenantPayoutAccount::create([
            'idtenant' => $this->tenant->id,
            'bank_kode' => 'BCA',
            'bank_nama' => 'Bank Central Asia (BCA)',
            'nomor_rekening' => '1234567890',
            'nama_pemilik_rekening' => 'John Doe',
            'is_default' => true,
            'changed_at' => now(),
        ]);

        $response = $this->actingAs($this->user)->post('/owner/payouts', [
            'request_key' => (string) Str::uuid(),
            'jumlah' => 200000,
            'payout_account_id' => $account->id,
        ]);

        $response->assertRedirect(route('owner.payments', ['tab' => 'saldo']));
        $response->assertSessionHas('sukses');

        $this->assertDatabaseHas('owner_payouts', [
            'idtenant' => $this->tenant->id,
            'jumlah' => 200000,
            'status' => 'pending',
            'payout_account_id' => $account->id,
            'bank_kode' => 'BCA',
        ]);

        // Saldo deducted
        $this->assertDatabaseHas('tenants', [
            'id' => $this->tenant->id,
            'saldo_platform' => 300000,
        ]);
    }

    public function test_owner_cannot_request_payout_above_available_balance(): void
    {
        // Staged module under test is released explicitly (ADR-0011)
        config(['modules.balance' => 'released']);

        $account = TenantPayoutAccount::create([
            'idtenant' => $this->tenant->id,
            'bank_kode' => 'BCA',
            'bank_nama' => 'Bank Central Asia (BCA)',
            'nomor_rekening' => '1234567890',
            'nama_pemilik_rekening' => 'John Doe',
            'is_default' => true,
            'changed_at' => now(),
        ]);

        $response = $this->actingAs($this->user)->post('/owner/payouts', [
            'request_key' => (string) Str::uuid(),
            'jumlah' => 600000,
            'payout_account_id' => $account->id,
        ]);

        $response->assertSessionHasErrors('jumlah');
        $this->assertDatabaseMissing('owner_payouts', ['idtenant' => $this->tenant->id]);
        $this->assertDatabaseHas('tenants', [
            'id' => $this->tenant->id,
            'saldo_platform' => 500000,
        ]);
    }

    public function test_owner_cannot_request_payout_with_more_than_two_decimal_places(): void
    {
        // Staged module under test is released explicitly (ADR-0011)
        config(['modules.balance' => 'released']);

        $account = TenantPayoutAccount::create([
            'idtenant' => $this->tenant->id,
            'bank_kode' => 'BCA',
            'bank_nama' => 'Bank Central Asia (BCA)',
            'nomor_rekening' => '1234567890',
            'nama_pemilik_rekening' => 'John Doe',
            'is_default' => true,
            'changed_at' => now(),
        ]);

        $response = $this->actingAs($this->user)->post('/owner/payouts', [
            'request_key' => (string) Str::uuid(),
            'jumlah' => 10000.001,
            'payout_account_id' => $account->id,
        ]);

        $response->assertSessionHasErrors('jumlah');
        $this->assertDatabaseMissing('owner_payouts', ['idtenant' => $this->tenant->id]);
        $this->assertDatabaseHas('tenants', [
            'id' => $this->tenant->id,
            'saldo_platform' => 500000,
        ]);
    }

    public function test_owner_cannot_delete_account_without_matching_confirmation(): void
    {
        $response = $this->actingAs($this->user)->delete('/owner/settings/account', [
            'confirm_account' => 'wrong-input@example.com',
            'delete_password' => 'password',
        ]);

        $response->assertSessionHasErrors('confirm_account');
        $this->assertDatabaseHas('users', ['id' => $this->user->id]);
        $this->assertDatabaseHas('tenants', ['id' => $this->tenant->id]);
    }

    public function test_owner_can_delete_account_with_matching_email_confirmation(): void
    {
        $this->tenant->update(['saldo_platform' => 0]);

        $userId = $this->user->id;
        $tenantId = $this->tenant->id;

        $response = $this->actingAs($this->user)->delete('/owner/settings/account', [
            'confirm_account' => $this->user->email,
            'delete_password' => 'password',
        ]);

        $response->assertRedirect('/');
        $response->assertSessionHas('sukses');
        $this->assertGuest();

        $this->assertDatabaseMissing('users', ['id' => $userId]);
        $this->assertDatabaseMissing('tenants', ['id' => $tenantId]);
    }

    public function test_owner_can_complete_profile_with_normalized_phone(): void
    {
        $newOwner = User::factory()->create([
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($newOwner)->post('/owner/profile/complete', [
            'namabisnis' => 'Studio Cantik Alami',
            'jenisbisnis' => 'Kecantikan',
            'nomorhp' => '+62 812 3456 7890',
            'alamat' => 'Jl. Flamboyan No. 10',
        ]);

        $response->assertRedirect(route('owner.dashboard'));
        $response->assertSessionHas('sukses');

        $this->assertDatabaseHas('tenants', [
            'iduser' => $newOwner->id,
            'namabisnis' => 'Studio Cantik Alami',
            'nomorhp' => '081234567890',
        ]);
    }

    public function test_phone_normalization_handles_various_formats(): void
    {
        $formats = [
            '+62081234567891' => '081234567891',
            '6281234567892' => '081234567892',
            '81234567893' => '081234567893',
            '0812-3456-7894' => '081234567894',
        ];

        foreach ($formats as $inputPhone => $expectedPhone) {
            $user = User::factory()->create([
                'role' => 'owner',
                'email_verified_at' => now(),
            ]);

            $this->actingAs($user)->post('/owner/profile/complete', [
                'namabisnis' => 'Bisnis '.uniqid(),
                'jenisbisnis' => 'Jasa',
                'nomorhp' => $inputPhone,
                'alamat' => 'Jl. Contoh No. 1',
            ])->assertRedirect(route('owner.dashboard'));

            $this->assertDatabaseHas('tenants', [
                'iduser' => $user->id,
                'nomorhp' => $expectedPhone,
            ]);
        }
    }

    public function test_owner_profile_completion_validation_failure_preserves_old_input(): void
    {
        $newOwner = User::factory()->create([
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($newOwner)->from('/owner/dashboard')->post('/owner/profile/complete', [
            'namabisnis' => '',
            'jenisbisnis' => 'Kecantikan',
            'nomorhp' => '081234567890',
            'alamat' => 'Jl. Flamboyan No. 10',
        ]);

        $response->assertRedirect('/owner/dashboard');
        $response->assertSessionHasErrors('namabisnis');
    }

    public function test_a_refused_setting_is_named_like_its_label_with_unit_or_example(): void
    {
        $this->givePlan($this->tenant);
        $this->actingAs($this->user)->patch(route('owner.settings.booking-policy'), [
            'refunds_enabled' => 1, 'cancel_before_hours' => 9000, 'reschedule_before_hours' => 9000, 'booking_min_lead_hours' => 9000, 'booking_max_days_ahead' => 400, 'booking_buffer_minutes' => 2000,
        ])->assertSessionHasErrors([
            'reschedule_before_hours' => 'Batas pindah jadwal paling sedikit 0 jam, paling banyak 8.760 jam (365 hari).',
            'booking_max_days_ahead' => 'Pesan paling jauh diisi 1 sampai 365 hari.',
        ]);
        $this->post(route('owner.settings.profile'), ['map_url' => 'maps saya'])
            ->assertSessionHasErrors(['map_url' => 'Link Google Maps harus lengkap, misalnya https://maps.app.goo.gl/AbCd123.']);
        $this->post(route('owner.api.webhooks.store'), ['name' => 'Kasir', 'url' => 'http://contoh.com'])
            ->assertSessionHasErrors(['url' => 'Alamat HTTPS harus lengkap dan diawali https://, misalnya https://sistem-anda.com/kabar.']);
    }

    public function test_a_refused_form_counts_as_unsaved_and_a_fresh_one_does_not(): void
    {
        $page = route('owner.settings', ['tab' => 'profile']);

        $this->actingAs($this->user)->get($page)->assertOk()->assertSee('data-guard=""', false);
        $this->from($page)->followingRedirects()->post(route('owner.settings.profile'), ['namabisnis' => ''])
            ->assertOk()->assertSee('data-guard="edited"', false);
    }
}
