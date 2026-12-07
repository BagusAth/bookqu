<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Tests\TestCase;

/**
 * SEC-5: every form that sets a password uses one policy, Password::defaults().
 */
class PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;

    private const BREACHED_PASSWORD = 'password123';

    public function test_owner_password_change_follows_the_shared_policy(): void
    {
        $owner = Tenant::factory()->create()->user;

        $this->actingAs($owner)
            ->post(route('owner.settings.account'), [
                'namalengkap' => $owner->namalengkap,
                'email' => $owner->email,
                'nomorhp' => (string) $owner->nomorhp,
                'current_password' => 'password',
                'password' => 'short1',
                'password_confirmation' => 'short1',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $owner->fresh()->password));
    }

    public function test_password_reset_follows_the_shared_policy(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.com']);
        $token = PasswordBroker::createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'short1',
            'password_confirmation' => 'short1',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_production_rejects_a_breached_password(): void
    {
        $this->app['env'] = 'production';
        $hash = strtoupper(sha1(self::BREACHED_PASSWORD));
        Http::fake([
            'api.pwnedpasswords.com/range/'.substr($hash, 0, 5) => Http::response(substr($hash, 5).":42\r\n"),
        ]);

        $this->assertTrue($this->policyRejects(self::BREACHED_PASSWORD));
        Http::assertSent(fn ($request): bool => ! str_contains($request->url(), substr($hash, 5)));
    }

    public function test_production_accepts_the_password_when_the_breach_check_is_unreachable(): void
    {
        $this->app['env'] = 'production';
        Http::fake(['api.pwnedpasswords.com/*' => Http::response('', 503)]);

        $this->assertFalse($this->policyRejects(self::BREACHED_PASSWORD));
    }

    public function test_other_environments_skip_the_breach_check(): void
    {
        Http::fake();

        $this->assertFalse($this->policyRejects(self::BREACHED_PASSWORD));
        $this->assertTrue($this->policyRejects('short1'));
        Http::assertNothingSent();
    }

    private function policyRejects(string $password): bool
    {
        return Validator::make(['password' => $password], ['password' => [Password::defaults()]])->fails();
    }
}
