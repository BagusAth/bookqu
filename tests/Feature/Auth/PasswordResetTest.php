<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
        $response->assertSee('Lupa kata sandi?');
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'owner@example.com',
            'role' => 'owner',
        ]);

        $response = $this->post('/forgot-password', [
            'email' => $user->email,
        ]);

        $response->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $user->email,
        ]);
    }

    public function test_the_forgot_password_form_does_not_tell_whether_an_email_has_an_account(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'owner@example.com', 'role' => 'owner']);

        $answers = [];
        // The second request for the same account is throttled by the broker, which must not show either.
        foreach (['owner@example.com', 'owner@example.com', 'nonexistent@example.com'] as $email) {
            $this->from('/forgot-password')->post('/forgot-password', ['email' => $email])
                ->assertRedirect('/forgot-password')->assertSessionHasNoErrors();
            $answers[] = session('status');
        }

        $this->assertCount(1, array_unique($answers));
        Notification::assertCount(1);
    }

    public function test_reset_password_screen_can_be_rendered_with_token(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@example.com',
            'role' => 'owner',
        ]);

        $token = Password::createToken($user);

        $response = $this->get('/reset-password/'.$token.'?email='.urlencode($user->email));

        $response->assertStatus(200);
        $response->assertSee('Buat kata sandi baru');
        $response->assertSee($token);
        $response->assertSee($user->email);
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@example.com',
            'password' => Hash::make('old-password123'),
            'role' => 'owner',
        ]);

        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');

        $this->assertTrue(Hash::check('new-password123', $user->fresh()->password));
    }

    public function test_password_cannot_be_reset_with_invalid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@example.com',
            'password' => Hash::make('old-password123'),
            'role' => 'owner',
        ]);

        $response = $this->from('/reset-password/invalid-token')->post('/reset-password', [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ]);

        $response->assertRedirect('/reset-password/invalid-token');
        $response->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('old-password123', $user->fresh()->password));
    }

    public function test_password_cannot_be_reset_with_unmatched_confirmation(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@example.com',
            'role' => 'owner',
        ]);

        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password123',
            'password_confirmation' => 'different-password',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_password_cannot_be_reset_with_short_password(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@example.com',
            'role' => 'owner',
        ]);

        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_reset_password_link_fails_for_invalid_email_format(): void
    {
        $response = $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'not-an-email',
        ]);

        $response->assertRedirect('/forgot-password');
        $response->assertSessionHasErrors('email');
    }

    public function test_reset_password_link_request_is_throttled_on_rapid_successive_attempts(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'owner-throttle@example.com',
            'role' => 'owner',
        ]);

        // First attempt succeeds
        $firstResponse = $this->post('/forgot-password', [
            'email' => $user->email,
        ]);
        $firstResponse->assertSessionHas('status');

        // The broker sends nothing within its 60 seconds; the form does not say so, because only an
        // existing account is throttled.
        $secondResponse = $this->from('/forgot-password')->post('/forgot-password', [
            'email' => $user->email,
        ]);
        $secondResponse->assertRedirect('/forgot-password')->assertSessionHasNoErrors()->assertSessionHas('status');
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_user_can_login_with_new_password_after_reset_and_old_password_fails(): void
    {
        $user = User::factory()->create([
            'email' => 'owner-login@example.com',
            'password' => Hash::make('old-password-123'),
            'role' => 'owner',
        ]);

        $token = Password::createToken($user);

        $resetResponse = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-secret-456',
            'password_confirmation' => 'brand-new-secret-456',
        ]);

        $resetResponse->assertRedirect(route('login'));

        // Old password must fail
        $oldLogin = $this->post('/login', [
            'email' => $user->email,
            'password' => 'old-password-123',
        ]);
        $this->assertGuest();

        // New password must succeed
        $newLogin = $this->post('/login', [
            'email' => $user->email,
            'password' => 'brand-new-secret-456',
        ]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_reset_password_screen_can_be_rendered_without_email_query_param(): void
    {
        $response = $this->get('/reset-password/sample-token-without-email');

        $response->assertStatus(200);
        $response->assertSee('Buat kata sandi baru');
        $response->assertSee('sample-token-without-email');
    }

    public function test_password_cannot_be_reset_with_expired_token(): void
    {
        $user = User::factory()->create([
            'email' => 'owner-expired@example.com',
            'password' => Hash::make('password123'),
            'role' => 'owner',
        ]);

        $token = Password::createToken($user);

        // Travel 61 minutes into the future (broker default expire is 60 mins)
        $this->travel(61)->minutes();

        $response = $this->from('/reset-password/'.$token)->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ]);

        $response->assertRedirect('/reset-password/'.$token);
        $response->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
    }

    public function test_password_reset_ends_every_session_and_remember_token_of_the_account(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create(['role' => 'owner', 'remember_token' => 'old-token']);
        $other = User::factory()->create(['role' => 'owner']);
        foreach (['first-device' => $user->id, 'second-device' => $user->id, 'someone-else' => $other->id] as $id => $userId) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $userId, 'payload' => '', 'last_activity' => time()]);
        }

        $this->post('/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ])->assertRedirect(route('login'));

        $this->assertNotSame('old-token', $user->fresh()->remember_token);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertDatabaseHas('sessions', ['id' => 'someone-else']);
    }

    public function test_a_refused_password_reset_keeps_the_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create(['role' => 'owner']);
        DB::table('sessions')->insert(['id' => 'first-device', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->post('/reset-password', [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseHas('sessions', ['id' => 'first-device']);
    }
}
