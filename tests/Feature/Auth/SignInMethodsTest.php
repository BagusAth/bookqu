<?php

namespace Tests\Feature\Auth;

use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\User;
use App\Notifications\AccountSecurityNotification;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

/** BQ-205 (FR-AUTH-009, D-038): one account signs in with Google and with a password, without a dead end. */
class SignInMethodsTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->user = User::factory()->create(['role' => 'owner', 'email' => 'owner@example.com', 'password' => null, 'nomorhp' => '081200000001']);
        $this->user->forceFill(['google_id' => 'google-123'])->save();
        Tenant::factory()->create(['iduser' => $this->user->id]);
    }

    private function fakeGoogle(string $id = 'google-123', string $email = 'owner@example.com'): void
    {
        Socialite::fake('google', (new GoogleUser)->map(['id' => $id, 'name' => 'Budi', 'email' => $email])->setRaw(['email_verified' => true]));
    }

    private function settings(): string
    {
        return route('owner.settings', ['tab' => 'account']).'#cara-masuk';
    }

    private function confirmWithGoogle(): void
    {
        $this->fakeGoogle();
        $this->actingAs($this->user)->post(route('owner.settings.account.google-confirm'))->assertRedirect();
        $this->get(route('auth.google.callback'))->assertRedirect($this->settings())->assertSessionHas('sukses');
    }

    private function assertMailed(string $event, string $address): void
    {
        Notification::assertSentTo(new AnonymousNotifiable, AccountSecurityNotification::class,
            fn (AccountSecurityNotification $notification, array $channels, AnonymousNotifiable $to): bool => $notification->event === $event && $to->routes['mail'] === $address);
    }

    public function test_a_google_owner_sets_a_password_and_both_ways_keep_working(): void
    {
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert(['id' => 'other-device', 'user_id' => $this->user->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($this->user)->get(route('owner.settings', ['tab' => 'account']))->assertOk()
            ->assertSee('Belum dibuat')->assertSee('Lanjut dengan Google')->assertDontSee('name="new_password"', false);
        $this->confirmWithGoogle();
        $this->get(route('owner.settings', ['tab' => 'account']))->assertSee('name="new_password"', false);

        $this->post(route('owner.settings.account.password'), ['new_password' => 'rahasia-baru-1', 'new_password_confirmation' => 'rahasia-baru-1'])
            ->assertRedirect($this->settings())->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($this->user);
        $this->assertSame('google-123', $this->user->fresh()->google_id);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
        $this->assertMailed(AccountSecurityNotification::PASSWORD_SET, 'owner@example.com');

        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => 'owner@example.com', 'password' => 'rahasia-baru-1'])->assertRedirect(route('owner.dashboard'));
        $this->post(route('logout'));
        $this->fakeGoogle();
        $this->get(route('auth.google.callback'))->assertRedirect(route('owner.dashboard'));
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_a_password_is_refused_without_a_fresh_google_confirmation(): void
    {
        $payload = ['new_password' => 'rahasia-baru-1', 'new_password_confirmation' => 'rahasia-baru-1'];
        $this->actingAs($this->user)->post(route('owner.settings.account.password'), $payload)->assertSessionHas('error');

        $this->confirmWithGoogle();
        $this->travel(11)->minutes();
        $this->post(route('owner.settings.account.password'), $payload)->assertSessionHas('error');
        $this->assertFalse($this->user->fresh()->hasPassword());
    }

    public function test_another_google_account_or_an_unasked_callback_confirms_nothing(): void
    {
        $this->fakeGoogle('someone-else');
        $this->actingAs($this->user)->post(route('owner.settings.account.google-confirm'));
        $this->get(route('auth.google.callback'))->assertRedirect($this->settings())->assertSessionHas('error');

        $this->fakeGoogle();
        $this->get(route('auth.google.callback'))->assertRedirect(route('owner.dashboard'));
        $this->post(route('owner.settings.account.password'), ['new_password' => 'rahasia-baru-1', 'new_password_confirmation' => 'rahasia-baru-1'])->assertSessionHas('error');
        $this->assertFalse($this->user->fresh()->hasPassword());
        $this->assertSame('google-123', $this->user->fresh()->google_id);
    }

    public function test_a_confirmation_of_one_account_is_not_valid_for_another(): void
    {
        $this->confirmWithGoogle();
        $other = User::factory()->create(['role' => 'owner', 'password' => null]);
        Tenant::factory()->create(['iduser' => $other->id]);

        $this->actingAs($other)->post(route('owner.settings.account.password'), ['new_password' => 'rahasia-baru-1', 'new_password_confirmation' => 'rahasia-baru-1'])->assertSessionHas('error');

        $this->assertFalse($other->fresh()->hasPassword());
    }

    public function test_an_account_with_a_password_cannot_use_the_first_password_form(): void
    {
        $this->confirmWithGoogle();
        $this->user->forceFill(['password' => Hash::make('sudah-ada-1')])->save();

        $this->actingAs($this->user->fresh())->post(route('owner.settings.account.password'), ['new_password' => 'rahasia-baru-1', 'new_password_confirmation' => 'rahasia-baru-1'])->assertNotFound();

        $this->assertTrue(Hash::check('sudah-ada-1', $this->user->fresh()->password));
    }

    public function test_a_google_owner_saves_name_and_phone_but_not_email_or_password(): void
    {
        $this->actingAs($this->user)->post(route('owner.settings.account'), ['namalengkap' => 'Nama Baru', 'email' => 'owner@example.com', 'nomorhp' => '081200000002'])->assertSessionHasNoErrors();
        $this->assertSame('Nama Baru', $this->user->fresh()->namalengkap);

        $this->post(route('owner.settings.account'), ['namalengkap' => 'X', 'email' => 'lain@example.com', 'nomorhp' => '081200000002', 'password' => 'rahasia-baru-1', 'password_confirmation' => 'rahasia-baru-1'])
            ->assertSessionHasErrors(['email', 'password']);
        $this->assertSame('Nama Baru', $this->user->fresh()->namalengkap);
        $this->assertFalse($this->user->fresh()->hasPassword());
    }

    public function test_a_mailed_password_link_works_while_signed_in_and_a_second_request_is_honest(): void
    {
        $this->actingAs($this->user)->post(route('owner.settings.account.password-link'))->assertSessionHas('sukses');
        $this->post(route('owner.settings.account.password-link'))->assertSessionHas('pesan')->assertSessionMissing('sukses');
        Notification::assertSentToTimes($this->user, ResetPassword::class, 1);

        $token = Password::createToken($this->user);
        $this->get(route('password.reset', ['token' => $token, 'email' => 'owner@example.com']))->assertOk();
        $this->post(route('password.store'), ['token' => $token, 'email' => 'owner@example.com', 'password' => 'rahasia-baru-1', 'password_confirmation' => 'rahasia-baru-1'])
            ->assertRedirect(route('login'))->assertSessionHas('status');

        $this->assertGuest();
        $this->assertTrue(Hash::check('rahasia-baru-1', $this->user->fresh()->password));
        $this->assertSame('google-123', $this->user->fresh()->google_id);
    }

    public function test_a_kasir_manages_their_own_sign_in_methods(): void
    {
        $business = Tenant::factory()->create();
        $this->givePlan($business);
        $kasir = User::factory()->create(['role' => 'owner', 'password' => null]);
        $kasir->forceFill(['google_id' => 'google-kasir'])->save();
        TenantMember::create(['idtenant' => $business->id, 'iduser' => $kasir->id, 'role' => 'kasir', 'accepted_at' => now()]);

        $this->actingAs($kasir)->get(route('owner.settings', ['tab' => 'account']))->assertOk()->assertSee('Cara masuk');
        $this->post(route('owner.settings.account.password-link'))->assertSessionHas('sukses');
        $this->delete(route('owner.settings.account.delete'))->assertForbidden();
    }

    public function test_payout_accounts_point_to_the_password_instead_of_asking_for_one_that_does_not_exist(): void
    {
        $page = route('owner.payments', ['tab' => 'rekening']);
        $this->actingAs($this->user)->get($page)->assertOk()->assertSee('Buat kata sandi dulu')->assertDontSee('id="rekening-form"', false)->assertDontSee('name="nomor_rekening"', false);

        $this->user->forceFill(['password' => Hash::make('rahasia-baru-1')])->save();
        $this->actingAs($this->user->fresh())->get($page)->assertOk()->assertDontSee('Buat kata sandi dulu')->assertSee('name="nomor_rekening"', false);
    }

    public function test_google_is_disconnected_only_with_the_password_and_the_owner_is_told(): void
    {
        $url = route('owner.settings.account.google');
        $this->actingAs($this->user)->delete($url, ['google_password' => 'x'])->assertSessionHasErrors('google_password');
        $this->assertNotNull($this->user->fresh()->google_id);

        $this->user->forceFill(['password' => Hash::make('rahasia-baru-1')])->save();
        $this->actingAs($this->user->fresh())->delete($url, ['google_password' => 'salah'])->assertSessionHasErrors('google_password')->assertSessionMissing('_old_input.google_password');
        $this->delete($url, ['google_password' => 'rahasia-baru-1'])->assertSessionHas('sukses');

        $this->assertNull($this->user->fresh()->google_id);
        $this->assertAuthenticated();
        $this->assertMailed(AccountSecurityNotification::GOOGLE_DISCONNECTED, 'owner@example.com');
    }

    public function test_registering_with_google_tells_when_the_email_already_has_an_account(): void
    {
        $this->fakeGoogle();
        $this->get(route('auth.google.redirect', ['asal' => 'daftar']));
        $this->get(route('auth.google.callback'))->assertRedirect(route('owner.dashboard'))->assertSessionHas('pesan');

        $this->post(route('logout'));
        $this->get(route('auth.google.redirect'));
        $this->get(route('auth.google.callback'))->assertRedirect(route('owner.dashboard'))->assertSessionMissing('pesan');
    }
}
