<?php

namespace Tests\Feature\Auth;

use App\Models\Tenant;
use App\Models\User;
use App\Notifications\AccountEmailChangedNotification;
use App\Notifications\AccountSecurityNotification;
use App\Notifications\ConfirmNewEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

/** BQ-206 (FR-AUTH-004, FR-AUTH-008, D-038): who proves which address, and how often a password may be tried. */
class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->user = User::factory()->create(['role' => 'owner', 'email' => 'lama@example.com', 'nomorhp' => '081200000001']);
        Tenant::factory()->create(['iduser' => $this->user->id]);
    }

    /** Asks for the new address and returns the link mailed to it. */
    private function requestEmail(string $email): string
    {
        $this->actingAs($this->user)->post(route('owner.settings.account'), [
            'namalengkap' => $this->user->namalengkap, 'nomorhp' => '081200000001', 'email' => $email, 'current_password' => 'password',
        ])->assertSessionHasNoErrors();
        $url = '';
        Notification::assertSentTo(new AnonymousNotifiable, ConfirmNewEmailNotification::class,
            function (ConfirmNewEmailNotification $mail, array $channels, AnonymousNotifiable $to) use ($email, &$url): bool {
                if ($to->routes['mail'] !== $email) {
                    return false;
                }
                $url = $mail->url;

                return true;
            });

        return $url;
    }

    public function test_a_new_email_applies_only_after_its_owner_confirms_it(): void
    {
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert(['id' => 'other-device', 'user_id' => $this->user->id, 'payload' => '', 'last_activity' => time()]);
        $oldResetToken = Password::createToken($this->user);
        $url = $this->requestEmail('baru@example.com');
        $this->get(route('owner.dashboard'))->assertOk();
        $this->get(route('owner.settings', ['tab' => 'account']))->assertSee('Menunggu konfirmasi baru@example.com');

        $this->get($url)->assertRedirect(route('owner.settings', ['tab' => 'account']))->assertSessionHas('sukses');

        $fresh = $this->user->fresh();
        $this->assertSame(['baru@example.com', null], [$fresh->email, $fresh->pending_email]);
        $this->assertNotNull($fresh->email_verified_at);
        $this->assertAuthenticatedAs($fresh);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
        $this->assertFalse(Password::tokenExists($fresh, $oldResetToken));
        Notification::assertSentTo(new AnonymousNotifiable, AccountEmailChangedNotification::class,
            fn (AccountEmailChangedNotification $mail, array $channels, AnonymousNotifiable $to): bool => ! $mail->requested && $to->routes['mail'] === 'lama@example.com');
    }

    public function test_a_guest_signs_in_with_the_old_email_before_the_new_one_applies(): void
    {
        $url = $this->requestEmail('baru@example.com');
        $this->post(route('logout'));

        $this->get($url)->assertRedirect(route('login'));
        $this->assertSame('lama@example.com', $this->user->fresh()->email);
        $this->post(route('login.store'), ['email' => 'lama@example.com', 'password' => 'password'])->assertRedirect($url);
        $this->get($url);

        $this->assertSame('baru@example.com', $this->user->fresh()->email);
    }

    public function test_another_account_a_changed_link_and_a_cancelled_request_change_nothing(): void
    {
        $url = $this->requestEmail('baru@example.com');
        $this->get($url.'x')->assertForbidden();
        $stranger = User::factory()->create(['role' => 'owner']);
        $this->actingAs($stranger)->get($url)->assertForbidden();

        $this->actingAs($this->user)->delete(route('owner.settings.account.pending-email'))->assertSessionHas('sukses');
        $this->get($url)->assertSessionHas('error');

        $this->assertSame('lama@example.com', $this->user->fresh()->email);
        $this->assertNotSame('baru@example.com', $stranger->fresh()->email);
    }

    public function test_an_address_taken_meanwhile_or_replaced_by_a_newer_request_is_not_applied(): void
    {
        $first = $this->requestEmail('satu@example.com');
        $second = $this->requestEmail('dua@example.com');
        $this->get($first)->assertSessionHas('error');
        User::factory()->create(['email' => 'dua@example.com']);
        $this->get($second)->assertSessionHas('error');

        $this->assertSame('lama@example.com', $this->user->fresh()->email);
    }

    public function test_a_verification_link_opened_by_someone_else_does_not_activate_the_account(): void
    {
        $planted = User::factory()->unverified()->create(['role' => 'owner', 'email' => 'korban@example.com']);
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $planted->id, 'hash' => sha1('korban@example.com')]);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->user)->get($url)->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertFalse($planted->fresh()->hasVerifiedEmail());

        $this->actingAs($planted)->get($url)->assertRedirect(route('owner.dashboard'));
        $this->assertTrue($planted->fresh()->hasVerifiedEmail());
    }

    public function test_a_password_reset_proves_the_mailbox_and_drops_an_open_email_change(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'owner', 'email' => 'korban@example.com']);
        $user->forceFill(['pending_email' => 'orang-lain@example.com'])->save();

        $this->post(route('password.store'), ['token' => Password::createToken($user), 'email' => 'korban@example.com', 'password' => 'rahasia-baru-1', 'password_confirmation' => 'rahasia-baru-1'])->assertRedirect(route('login'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertNull($user->fresh()->pending_email);
        Notification::assertSentTo(new AnonymousNotifiable, AccountSecurityNotification::class,
            fn (AccountSecurityNotification $mail, array $channels, AnonymousNotifiable $to): bool => $mail->event === AccountSecurityNotification::PASSWORD_CHANGED && $to->routes['mail'] === 'korban@example.com');
    }

    public function test_wrong_passwords_are_limited_per_account_from_any_address(): void
    {
        $try = fn (int $ip, string $email, string $password) => $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.$ip])->post(route('login.store'), ['email' => $email, 'password' => $password]);
        foreach (range(1, 10) as $attempt) {
            $try($attempt, 'lama@example.com', 'salah')->assertSessionHasErrors(['email' => 'Email atau kata sandi salah. Kalau Anda mendaftar lewat Google, pakai tombol Masuk dengan Google.']);
        }

        $locked = ['email' => 'Terlalu banyak percobaan masuk untuk email ini. Coba lagi dalam 10 menit, atau buat kata sandi baru lewat "Lupa kata sandi?".'];
        $try(50, 'LAMA@example.com', 'password')->assertSessionHasErrors($locked);
        $this->assertGuest();

        foreach (range(1, 11) as $attempt) {
            $unknown = $try(100 + $attempt, 'tidak-ada@example.com', 'salah');
        }
        $unknown->assertSessionHasErrors($locked);

        $this->travel(11)->minutes();
        $try(51, 'lama@example.com', 'password')->assertRedirect(route('owner.dashboard'));
    }

    public function test_a_successful_sign_in_and_a_password_reset_clear_the_count(): void
    {
        $try = fn (int $ip, string $password) => $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.'.$ip])->post(route('login.store'), ['email' => 'lama@example.com', 'password' => $password]);
        foreach (range(1, 9) as $attempt) {
            $try($attempt, 'salah');
        }
        $try(20, 'password')->assertRedirect(route('owner.dashboard'));
        $this->post(route('logout'));
        foreach (range(1, 11) as $attempt) {
            $try(30 + $attempt, 'salah');
        }
        $this->post(route('password.store'), ['token' => Password::createToken($this->user), 'email' => 'lama@example.com', 'password' => 'rahasia-baru-1', 'password_confirmation' => 'rahasia-baru-1']);

        $try(60, 'rahasia-baru-1')->assertRedirect(route('owner.dashboard'));
    }

    public function test_linking_google_for_the_first_time_mails_the_account_once(): void
    {
        Socialite::fake('google', (new GoogleUser)->map(['id' => 'g-1', 'name' => 'X', 'email' => 'lama@example.com'])->setRaw(['email_verified' => true]));
        foreach (range(1, 2) as $visit) {
            $this->get(route('auth.google.callback'));
            $this->post(route('logout'));
        }

        Notification::assertSentOnDemandTimes(AccountSecurityNotification::class, 1);
    }
}
