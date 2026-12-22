<?php

namespace Tests\Feature\Team;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** BQ-182: profile completion belongs to the business owner; a team member keeps one membership. */
class MemberProfileCompletionTest extends TestCase
{
    use RefreshDatabase;

    private const array PROFILE = ['namabisnis' => 'Studio Senja', 'jenisbisnis' => 'Studio', 'nomorhp' => '081234567890', 'alamat' => 'Jl. Melati No. 1'];

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-02 08:00:00', 'Asia/Jakarta'));
        $owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $owner->id, 'namabisnis' => 'Studio Pagi']);
        app(CreateTrialSubscription::class)->execute($this->tenant);
    }

    public function test_manager_cannot_open_a_second_business_through_profile_completion(): void
    {
        $manager = TenantMember::factory()->create(['idtenant' => $this->tenant->id, 'role' => 'manajer'])->user;

        $this->actingAs($manager)->post(route('owner.profile.complete'), self::PROFILE)->assertForbidden();

        $this->assertSame(0, Tenant::where('iduser', $manager->id)->count());
        $this->assertSame(1, TenantMember::withoutGlobalScopes()->where('iduser', $manager->id)->count());
        $this->assertSame(1, Subscription::withoutGlobalScopes()->count());
        $this->assertSame('Studio Pagi', $this->tenant->fresh()->namabisnis);
        $this->get(route('owner.dashboard'))->assertOk();
    }

    public function test_only_the_business_owner_is_offered_the_profile_form(): void
    {
        $this->tenant->forceFill(['alamat' => ''])->save();
        $manager = TenantMember::factory()->create(['idtenant' => $this->tenant->id, 'role' => 'manajer'])->user;

        $this->actingAs($manager)->get(route('owner.dashboard'))->assertOk()
            ->assertSee('Lengkapi profil bisnis')->assertDontSee('open-complete-profile');
        $this->actingAs($this->tenant->user)->get(route('owner.dashboard'))->assertOk()->assertSee('open-complete-profile');
    }

    public function test_business_owner_can_still_complete_the_profile_of_the_own_business(): void
    {
        $this->actingAs($this->tenant->user)->post(route('owner.profile.complete'), self::PROFILE)->assertRedirect(route('owner.dashboard'));

        $this->assertSame('Studio Senja', $this->tenant->fresh()->namabisnis);
        $this->assertSame(1, Tenant::count());
    }
}
