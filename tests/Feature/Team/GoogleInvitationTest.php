<?php

namespace Tests\Feature\Team;

use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

/** BQ-206 (FR-TEAM-001, D-038): an invited person who uses Google joins the team instead of opening a business. */
class GoogleInvitationTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    private Tenant $tenant;

    private int $invitation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::factory()->create();
        $this->givePlan($this->tenant);
        $this->invitation = DB::table('tenant_invitations')->insertGetId([
            'idtenant' => $this->tenant->id, 'invited_by' => $this->tenant->iduser, 'email' => 'kasir@example.com', 'role' => 'kasir',
            'selector' => str_repeat('a', 32), 'secret_hash' => hash('sha256', str_repeat('b', 64)), 'expires_at' => now()->addDay(), 'created_at' => now(),
        ]);
    }

    private function fakeGoogle(string $email, string $id = 'google-9'): void
    {
        Socialite::fake('google', (new GoogleUser)->map(['id' => $id, 'name' => 'Kasir Google', 'email' => $email])->setRaw(['email_verified' => true]));
    }

    public function test_an_invited_address_joins_the_team_without_a_password_or_a_business(): void
    {
        $this->fakeGoogle('Kasir@Example.com');
        $this->get(route('auth.google.callback'))->assertRedirect(route('team-invitation.show'));
        $this->get(route('team-invitation.show'))->assertOk()->assertSee('Kasir Google')->assertDontSee('name="password"', false);

        $this->post(route('team-invitation.accept'), ['name' => 'Kasir Google', 'nomorhp' => '081234567890'])->assertRedirect(route('owner.dashboard'));

        $member = User::where('email', 'kasir@example.com')->firstOrFail();
        $this->assertSame('google-9', $member->google_id);
        $this->assertFalse($member->hasPassword());
        $this->assertSame(1, Tenant::count());
        $this->assertTrue(TenantMember::withoutGlobalScopes()->where('iduser', $member->id)->where('role', 'kasir')->exists());
        $this->get(route('owner.dashboard'))->assertOk();
    }

    public function test_the_invited_person_may_still_register_a_business(): void
    {
        $this->fakeGoogle('kasir@example.com');
        $this->get(route('auth.google.callback'));

        $this->get(route('auth.google.complete'))->assertOk()->assertSee('kasir@example.com');
    }

    public function test_another_google_address_neither_joins_nor_skips_the_password(): void
    {
        $this->fakeGoogle('lain@example.com');
        $this->withSession(['team_invitation_id' => $this->invitation])->get(route('auth.google.redirect', ['asal' => 'undangan']));
        $this->get(route('auth.google.callback'))->assertRedirect(route('team-invitation.show'))->assertSessionHasErrors('email');
        $this->post(route('team-invitation.accept'), ['name' => 'X', 'nomorhp' => '081234567890'])->assertSessionHasErrors('password');

        $this->get(route('auth.google.callback'))->assertRedirect(route('auth.google.complete'));
        $this->post(route('team-invitation.accept'), ['name' => 'X', 'nomorhp' => '081234567890'])->assertSessionHasErrors('password');
        $this->assertSame(1, User::count());
    }

    public function test_an_invited_person_with_an_account_returns_to_the_invitation(): void
    {
        $member = User::factory()->create(['email' => 'kasir@example.com', 'role' => 'owner']);
        $this->fakeGoogle('kasir@example.com');
        $this->withSession(['team_invitation_id' => $this->invitation])->get(route('auth.google.redirect', ['asal' => 'undangan']));

        $this->get(route('auth.google.callback'))->assertRedirect(route('team-invitation.show'));
        $this->post(route('team-invitation.accept'))->assertRedirect(route('owner.dashboard'));

        $this->assertTrue(TenantMember::withoutGlobalScopes()->where('iduser', $member->id)->exists());
    }

    public function test_an_expired_invitation_leads_to_the_normal_registration(): void
    {
        $this->travel(2)->days();
        $this->fakeGoogle('kasir@example.com');

        $this->get(route('auth.google.callback'))->assertRedirect(route('auth.google.complete'));
    }
}
