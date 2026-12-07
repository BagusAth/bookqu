<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Actions\Auth\VerifyAdminTwoFactor;
use App\Domain\Auth\RecoveryCodes;
use App\Domain\Auth\Totp;
use App\Models\User;
use App\Notifications\AdminTwoFactorChangedNotification;
use App\Support\AdminTwoFactorSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Platform admins sign in with a password and an authenticator code (BQ-177, D-031).
 */
class AdminTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    /**
     * @param  list<string>  $recoveryCodes
     */
    private function enrolledAdmin(array $recoveryCodes = []): User
    {
        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $admin->forceFill([
            'two_factor_secret' => self::SECRET,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => RecoveryCodes::hashAll($recoveryCodes),
        ])->save();

        return $admin;
    }

    private function currentCode(string $secret = self::SECRET): string
    {
        return Totp::code($secret, Totp::step());
    }

    private function logIn(User $user): TestResponse
    {
        return $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    }

    public function test_admin_password_alone_does_not_sign_in(): void
    {
        $admin = $this->enrolledAdmin();

        $this->logIn($admin)->assertRedirect(route('admin.two-factor.challenge'));

        $this->assertGuest();
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
    }

    public function test_wrong_admin_password_starts_no_challenge(): void
    {
        $admin = $this->enrolledAdmin();

        $this->post('/login', ['email' => $admin->email, 'password' => 'wrong-password'])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->get(route('admin.two-factor.challenge'))->assertRedirect(route('login'));
    }

    public function test_correct_code_signs_the_admin_in(): void
    {
        $admin = $this->enrolledAdmin();
        $this->logIn($admin);

        $this->post(route('admin.two-factor.challenge.store'), ['code' => $this->currentCode()])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->get('/admin/dashboard')->assertOk();
    }

    public function test_a_code_cannot_be_used_twice(): void
    {
        $admin = $this->enrolledAdmin();
        $code = $this->currentCode();
        $this->logIn($admin);
        $this->post(route('admin.two-factor.challenge.store'), ['code' => $code])->assertRedirect(route('admin.dashboard'));
        $this->post('/logout');

        $this->logIn($admin);
        $this->post(route('admin.two-factor.challenge.store'), ['code' => $code])
            ->assertSessionHasErrors(['code' => VerifyAdminTwoFactor::INVALID]);

        $this->assertGuest();
    }

    public function test_wrong_codes_are_rejected_and_then_throttled(): void
    {
        $admin = $this->enrolledAdmin();
        $this->logIn($admin);

        for ($attempt = 0; $attempt < VerifyAdminTwoFactor::MAX_ATTEMPTS; $attempt++) {
            $this->post(route('admin.two-factor.challenge.store'), ['code' => '000000'])
                ->assertSessionHasErrors(['code' => VerifyAdminTwoFactor::INVALID]);
        }

        $this->post(route('admin.two-factor.challenge.store'), ['code' => $this->currentCode()])
            ->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_recovery_code_signs_in_once(): void
    {
        $admin = $this->enrolledAdmin(['abcde-23456', 'fghjk-78923']);

        $this->logIn($admin);
        $this->post(route('admin.two-factor.challenge.store'), ['code' => 'ABCDE-23456'])->assertRedirect(route('admin.dashboard'));
        $this->assertCount(1, $admin->fresh()->two_factor_recovery_codes);
        $this->post('/logout');

        $this->logIn($admin);
        $this->post(route('admin.two-factor.challenge.store'), ['code' => 'abcde-23456'])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_admin_without_authenticator_sets_it_up_and_gets_recovery_codes(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);

        $this->logIn($admin)->assertRedirect(route('admin.two-factor.setup'));
        $this->get(route('admin.two-factor.challenge'))->assertRedirect(route('admin.two-factor.setup'));
        $this->get(route('admin.two-factor.setup'))->assertOk()->assertSee('<svg', false);
        $secret = (string) $admin->fresh()->two_factor_secret;

        $this->post(route('admin.two-factor.setup.store'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $response = $this->post(route('admin.two-factor.setup.store'), ['code' => $this->currentCode($secret)])
            ->assertRedirect(route('admin.security'));

        $this->assertAuthenticatedAs($admin);
        $this->assertTrue($admin->fresh()->hasTwoFactorEnabled());
        $codes = session(AdminTwoFactorSession::RECOVERY_CODES);
        $this->assertCount(RecoveryCodes::COUNT, $codes);
        $this->followRedirects($response)->assertOk()->assertSee($codes[0]);
        Notification::assertSentTo($admin, AdminTwoFactorChangedNotification::class, fn ($n) => $n->event === AdminTwoFactorChangedNotification::ENABLED);
    }

    public function test_unconfirmed_secret_cannot_pass_the_challenge(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $admin->forceFill(['two_factor_secret' => self::SECRET])->save();

        $this->logIn($admin)->assertRedirect(route('admin.two-factor.setup'));
        $this->post(route('admin.two-factor.challenge.store'), ['code' => $this->currentCode()])
            ->assertRedirect(route('admin.two-factor.setup'));

        $this->assertGuest();
    }

    public function test_signed_in_admin_session_without_second_factor_must_pass_it(): void
    {
        $admin = $this->enrolledAdmin();

        $this->actingAs($admin)->get('/admin/payouts')->assertRedirect(route('admin.two-factor.challenge'));

        $this->assertGuest();
        $this->post(route('admin.two-factor.challenge.store'), ['code' => $this->currentCode()])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_pending_challenge_expires_after_five_minutes(): void
    {
        $admin = $this->enrolledAdmin();
        $this->logIn($admin);

        $this->travel(AdminTwoFactorSession::PENDING_SECONDS + 1)->seconds();

        $this->post(route('admin.two-factor.challenge.store'), ['code' => $this->currentCode()])
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_owner_sign_in_is_unchanged(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);

        $this->logIn($owner)->assertRedirect(route('owner.dashboard'));

        $this->assertAuthenticatedAs($owner);
        $this->get(route('admin.two-factor.challenge'))->assertRedirect();
    }

    public function test_admin_regenerates_recovery_codes_with_an_authenticator_code(): void
    {
        Notification::fake();
        $admin = $this->enrolledAdmin(['abcde-23456']);

        $this->actingAsAdmin($admin)->post(route('admin.security.recovery-codes'), ['code' => 'abcde-23456'])
            ->assertSessionHasErrors('code');

        $this->actingAsAdmin($admin)->post(route('admin.security.recovery-codes'), ['code' => $this->currentCode()])
            ->assertRedirect(route('admin.security'));

        $hashes = $admin->fresh()->two_factor_recovery_codes;
        $this->assertCount(RecoveryCodes::COUNT, $hashes);
        $this->assertNotContains(RecoveryCodes::hash('abcde-23456'), $hashes);
        Notification::assertSentTo($admin, AdminTwoFactorChangedNotification::class, fn ($n) => $n->event === AdminTwoFactorChangedNotification::RECOVERY_CODES_REGENERATED);
    }

    public function test_reset_command_resets_an_admin_and_refuses_an_owner(): void
    {
        Notification::fake();
        $admin = $this->enrolledAdmin(['abcde-23456']);
        $owner = User::factory()->create(['role' => 'owner']);

        $this->artisan('admin:two-factor-reset', ['email' => $owner->email])->assertFailed();
        $this->artisan('admin:two-factor-reset', ['email' => $admin->email])
            ->expectsConfirmation('Reset two-step verification for '.$admin->email.' and sign them out everywhere?', 'yes')
            ->assertSuccessful();

        $admin->refresh();
        $this->assertFalse($admin->hasTwoFactorEnabled());
        $this->assertNull($admin->two_factor_secret);
        $this->assertNull($admin->two_factor_recovery_codes);
        Notification::assertSentTo($admin, AdminTwoFactorChangedNotification::class, fn ($n) => $n->event === AdminTwoFactorChangedNotification::RESET);
        $this->logIn($admin)->assertRedirect(route('admin.two-factor.setup'));
    }

    public function test_secret_and_recovery_codes_are_encrypted_and_hidden(): void
    {
        $admin = $this->enrolledAdmin(['abcde-23456']);

        $row = DB::table('users')->where('id', $admin->id)->first();
        $this->assertStringNotContainsString(self::SECRET, (string) $row->two_factor_secret);
        $this->assertStringNotContainsString(RecoveryCodes::hash('abcde-23456'), (string) $row->two_factor_recovery_codes);
        $this->assertArrayNotHasKey('two_factor_secret', $admin->toArray());
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $admin->toArray());
    }
}
