<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Actions\Auth\VerifyAdminTwoFactor;
use App\Domain\Auth\RecoveryCodes;
use App\Domain\Auth\Totp;
use App\Http\Requests\Auth\DisableTwoFactorRequest;
use App\Models\User;
use App\Notifications\AdminTwoFactorChangedNotification;
use App\Support\AdminTwoFactorSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Platform admins may turn on two-step verification; then the password alone signs nobody in
 * (BQ-177, BQ-193, D-031).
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

    private function plainAdmin(): User
    {
        return User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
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

    public function test_admin_without_two_step_verification_signs_in_with_the_password_alone(): void
    {
        $admin = $this->plainAdmin();

        $this->logIn($admin)->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->get('/admin/dashboard')->assertOk();
        $this->get(route('admin.security'))->assertOk()->assertSee('Belum aktif')->assertDontSee('<svg xmlns="http://www.w3.org/2000/svg" version="1.1"', false);
        $this->assertNull($admin->fresh()->two_factor_secret);
    }

    public function test_admin_turns_it_on_from_the_security_page_and_gets_recovery_codes(): void
    {
        Notification::fake();
        $admin = $this->plainAdmin();
        $this->logIn($admin);

        $this->post(route('admin.security.two-factor.start'), ['current_password' => 'password'])->assertRedirect(route('admin.security'));
        $secret = (string) $admin->fresh()->two_factor_secret;
        $this->get(route('admin.security'))->assertOk()
            ->assertSee(trim(chunk_split($secret, 4, ' ')))
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->post(route('admin.security.two-factor.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertFalse($admin->fresh()->hasTwoFactorEnabled());

        $response = $this->post(route('admin.security.two-factor.confirm'), ['code' => $this->currentCode($secret)])
            ->assertRedirect(route('admin.security'));

        $this->assertTrue($admin->fresh()->hasTwoFactorEnabled());
        $codes = session(AdminTwoFactorSession::RECOVERY_CODES);
        $this->assertCount(RecoveryCodes::COUNT, $codes);
        $this->followRedirects($response)->assertOk()->assertSee($codes[0]);
        $this->get('/admin/dashboard')->assertOk();
        Notification::assertSentTo($admin, AdminTwoFactorChangedNotification::class, fn ($n) => $n->event === AdminTwoFactorChangedNotification::ENABLED);

        $this->post('/logout');
        $this->logIn($admin->fresh())->assertRedirect(route('admin.two-factor.challenge'));
        $this->assertGuest();
    }

    public function test_starting_the_setup_needs_the_password(): void
    {
        $admin = $this->plainAdmin();

        $this->actingAs($admin)->post(route('admin.security.two-factor.start'), ['current_password' => 'wrong-password'])
            ->assertSessionHasErrors('current_password');

        $this->assertNull($admin->fresh()->two_factor_secret);
    }

    public function test_a_setup_that_was_not_started_or_expired_cannot_be_confirmed(): void
    {
        $admin = $this->plainAdmin();
        $admin->forceFill(['two_factor_secret' => self::SECRET])->save();

        $this->actingAs($admin)->post(route('admin.security.two-factor.confirm'), ['code' => $this->currentCode()])
            ->assertSessionHasErrors('code');
        $this->get(route('admin.security'))->assertDontSee(trim(chunk_split(self::SECRET, 4, ' ')));

        $this->post(route('admin.security.two-factor.start'), ['current_password' => 'password']);
        $secret = (string) $admin->fresh()->two_factor_secret;
        $this->assertNotSame(self::SECRET, $secret);
        $this->travel(AdminTwoFactorSession::SETUP_SECONDS + 1)->seconds();
        $this->post(route('admin.security.two-factor.confirm'), ['code' => $this->currentCode($secret)])
            ->assertSessionHasErrors('code');

        $this->assertFalse($admin->fresh()->hasTwoFactorEnabled());
    }

    public function test_starting_again_does_not_replace_an_active_authenticator(): void
    {
        $admin = $this->enrolledAdmin();

        $this->actingAsAdmin($admin)->post(route('admin.security.two-factor.start'), ['current_password' => 'password'])
            ->assertRedirect(route('admin.security'));

        $this->assertSame(self::SECRET, $admin->fresh()->two_factor_secret);
        $this->assertTrue($admin->fresh()->hasTwoFactorEnabled());
    }

    public function test_turning_it_off_needs_the_password_and_a_code(): void
    {
        Notification::fake();
        $admin = $this->enrolledAdmin();
        $url = route('admin.security.two-factor.destroy');

        $this->actingAsAdmin($admin)->delete($url, ['current_password' => 'wrong-password', 'code' => $this->currentCode()])
            ->assertSessionHasErrorsIn(DisableTwoFactorRequest::ERROR_BAG, 'current_password');
        $this->delete($url, ['current_password' => 'password', 'code' => '000000'])
            ->assertSessionHasErrorsIn(DisableTwoFactorRequest::ERROR_BAG, 'code');
        $this->assertTrue($admin->fresh()->hasTwoFactorEnabled());

        $this->delete($url, ['current_password' => 'password', 'code' => $this->currentCode()])
            ->assertRedirect(route('admin.security'));

        $admin->refresh();
        $this->assertFalse($admin->hasTwoFactorEnabled());
        $this->assertNull($admin->two_factor_secret);
        $this->assertNull($admin->two_factor_recovery_codes);
        Notification::assertSentTo($admin, AdminTwoFactorChangedNotification::class, fn ($n) => $n->event === AdminTwoFactorChangedNotification::DISABLED);
        $this->post('/logout');
        $this->logIn($admin)->assertRedirect(route('admin.dashboard'));
    }

    public function test_an_owner_cannot_reach_the_two_step_settings(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);

        $this->actingAs($owner)->post(route('admin.security.two-factor.start'), ['current_password' => 'password']);

        $this->assertNull($owner->fresh()->two_factor_secret);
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
        $this->logIn($admin)->assertRedirect(route('admin.dashboard'));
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
