<?php

declare(strict_types=1);

namespace Tests\Feature\PublicSite;

use App\Actions\Payout\GetPayoutExamples;
use App\Domain\Subscription\SubscriptionState;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Support\ReservedTenantSlugs;
use Carbon\CarbonImmutable;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LandingPagePricingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_landing_page_shows_an_example_page_the_steps_and_answers_with_the_real_plan_figures(): void
    {
        config(['plans.basic.platform_fee' => 1500, 'plans.basic.limits.bookings' => 40]);

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Contoh tampilan', 'id="sehari"', 'id="demo"', 'id="uang"', 'id="features"', 'id="cara-kerja"', 'id="pricing"', 'id="early-access"', 'id="tanya-jawab"'], false)
            ->assertSee('Bagaimana kalau 40 booking di Basic habis?')
            ->assertSeeInOrder(['Booking online per bulan', '>40<', 'Biaya platform per pembayaran online', '>Rp1.500<'], false);
    }

    public function test_landing_page_payout_examples_follow_the_real_fees(): void
    {
        config(['payment.provider_fee_percent' => 0.7, 'plans.basic.platform_fee' => 1500]);

        $example = app(GetPayoutExamples::class)->execute()[5];

        $this->assertSame('Rp150.000', $example['price']);
        $this->assertSame(['net' => 147450, 'provider_fee' => 'Rp1.050', 'platform_fee' => 'Rp1.500'], $example['basic']);
        $this->assertSame(148950, $example['paid']['net']);
        $this->get('/')->assertOk()->assertSee('Rp147.450');
    }

    public function test_pricing_mentions_the_premium_trial_only_to_guests_while_early_access_is_open(): void
    {
        $offer = 'Gratis 30 hari</a>';
        $this->travelTo(CarbonImmutable::parse('2027-01-10 10:00', 'Asia/Jakarta'));
        $this->get('/')->assertOk()->assertSee($offer, false);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/')->assertOk()->assertDontSee($offer, false);
        auth()->logout();

        $this->travelTo(CarbonImmutable::parse('2027-02-01 00:00', 'Asia/Jakarta'));
        $this->get('/')->assertOk()->assertDontSee($offer, false);
    }

    public function test_demo_has_a_page_of_its_own_that_no_business_can_take(): void
    {
        $response = $this->get('/demo')->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('demo').'">', false)
            ->assertSee('id="demo"', false);

        $this->assertSame(1, substr_count((string) $response->getContent(), '<h1'));
        $this->assertTrue(ReservedTenantSlugs::contains('demo'));
        $this->get('/sitemap.xml')->assertSee('<loc>'.route('demo').'</loc>', false);
    }

    public function test_payout_time_is_mentioned_only_when_it_is_known(): void
    {
        config(['support.payout_time' => null]);
        $this->get('/')->assertOk()->assertDontSee('Kapan uang saya cair?');

        config(['support.payout_time' => '2 hari kerja']);
        $this->get('/')->assertOk()->assertSee('Kapan uang saya cair?')->assertSee('sampai dalam 2 hari kerja');
    }

    public function test_guest_sees_plan_registration_links_and_login_links_on_landing_page(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);

        // Assert register URLs with plan parameters
        $response->assertSee(route('register', ['plan' => 'basic']), false);
        $response->assertSee(route('register', ['plan' => 'basic-plus']), false);
        $response->assertSee(route('register', ['plan' => 'premium']), false);

        // Assert button labels
        $response->assertSee('Buat akun gratis');
        $response->assertSee('Pilih Basic+');
        $response->assertSee('Pilih Premium');

        // Assert secondary login links
        $response->assertSee('Sudah punya akun? Masuk');
        $response->assertSee(route('login'));
    }

    public function test_start_button_leads_to_early_access_until_it_closes(): void
    {
        $this->travelTo('2026-12-28 10:00:00');
        $this->get('/')->assertSeeInOrder(['href="'.route('early-access').'#daftar"', 'Mulai gratis'], false);

        $this->travelTo('2027-02-01 10:00:00');
        $this->get('/')->assertDontSee(route('early-access').'#daftar', false)
            ->assertSee('href="'.route('register').'"', false);
    }

    public function test_registration_page_shows_selected_plan_banner_when_plan_parameter_present(): void
    {
        $response = $this->get(route('register', ['plan' => 'basic-plus']));

        $response->assertStatus(200);
        $response->assertSee('Paket Terpilih:');
        $response->assertSee('Basic+');
        $response->assertSee('Akun Anda mulai di paket Basic yang gratis');
    }

    public function test_registration_page_does_not_show_banner_when_plan_parameter_absent(): void
    {
        $response = $this->get(route('register'));

        $response->assertStatus(200);
        $response->assertDontSee('Paket Terpilih:');
    }

    public function test_admin_user_sees_admin_dashboard_link_in_pricing_cards(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get('/');

        $response->assertStatus(200);
        $response->assertSee(route('admin.dashboard'));
        $response->assertSee('Buka dashboard admin');
        $response->assertDontSee('route(\'register\', [\'plan\' => \'premium\'])');
    }

    public function test_unverified_owner_sees_verification_link_in_pricing_cards(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($owner)->get('/');

        $response->assertStatus(200);
        $response->assertSee(route('verification.notice'));
        $response->assertSee('Verifikasi email Anda');
    }

    public function test_verified_owner_with_active_subscription_sees_active_package_and_upgrade_links(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $tenant = Tenant::factory()->create([
            'iduser' => $owner->id,
        ]);

        $basicPlusPlan = Plan::where('namapaket', 'basic-plus')->firstOrFail();
        $proPlan = Plan::where('namapaket', 'premium')->firstOrFail();

        Subscription::create([
            'idtenant' => $tenant->id,
            'idplan' => $basicPlusPlan->id,
            'status' => SubscriptionState::STATUS_ACTIVE,
            'langganan_mulai' => now()->subDay(),
            'langganan_berakhir' => now()->addMonth(),
        ]);

        $response = $this->actingAs($owner)->get('/');

        $response->assertStatus(200);

        // Basic+ is the active plan
        $response->assertSee('Paket aktif Anda');
        $response->assertSee(route('owner.subscription'));

        // Premium is available for upgrade
        $response->assertSee('Upgrade ke Premium');
        $response->assertSee(route('owner.checkout', $proPlan->id));
    }

    public function test_owner_on_trial_sees_checkout_links_for_plans(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $tenant = Tenant::factory()->create([
            'iduser' => $owner->id,
        ]);

        $proPlan = Plan::where('namapaket', 'premium')->firstOrFail();
        $basicPlusPlan = Plan::where('namapaket', 'basic-plus')->firstOrFail();

        Subscription::create([
            'idtenant' => $tenant->id,
            'idplan' => $proPlan->id,
            'status' => SubscriptionState::STATUS_TRIAL,
            'trial_berakhir' => now()->addDays(7),
        ]);

        $response = $this->actingAs($owner)->get('/');

        $response->assertStatus(200);

        // On trial, owner should be offered checkout options
        $response->assertSee(route('owner.checkout', $basicPlusPlan->id));
        $response->assertSee(route('owner.checkout', $proPlan->id));
    }

    public function test_owner_login_redirects_to_intended_checkout_url(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'password' => Hash::make('password123'),
            'email_verified_at' => now(),
        ]);

        $proPlan = Plan::where('namapaket', 'premium')->firstOrFail();
        $intendedUrl = route('owner.checkout', $proPlan->id);

        $response = $this->withSession(['url.intended' => $intendedUrl])
            ->post('/login', [
                'email' => $owner->email,
                'password' => 'password123',
            ]);

        $this->assertAuthenticatedAs($owner);
        $response->assertRedirect($intendedUrl);
    }

    public function test_owner_on_premium_active_plan_sees_pilih_labels_for_lower_tiers(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $tenant = Tenant::factory()->create([
            'iduser' => $owner->id,
        ]);

        $basicPlusPlan = Plan::where('namapaket', 'basic-plus')->firstOrFail();
        $proPlan = Plan::where('namapaket', 'premium')->firstOrFail();

        Subscription::create([
            'idtenant' => $tenant->id,
            'idplan' => $proPlan->id,
            'status' => SubscriptionState::STATUS_ACTIVE,
            'langganan_mulai' => now()->subDay(),
            'langganan_berakhir' => now()->addMonth(),
        ]);

        $response = $this->actingAs($owner)->get('/');

        $response->assertStatus(200);

        // Pro is the active plan
        $response->assertSee('Paket aktif Anda');

        // Lower tiers should NOT say "Upgrade ke Basic"
        $response->assertDontSee('Upgrade ke Small');
        $response->assertSee('Pilih Basic+');
        $response->assertSee(route('owner.checkout', $basicPlusPlan->id));
    }

    public function test_ambiguous_memberships_cannot_select_a_tenant_through_the_pricing_session(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $tenant1 = Tenant::factory()->create(['iduser' => $owner->id, 'slug' => 'tenant-one']);
        $tenant2 = Tenant::factory()->create(['iduser' => $owner->id, 'slug' => 'tenant-two']);

        $smallPlan = Plan::where('namapaket', 'basic-plus')->firstOrFail();
        $proPlan = Plan::where('namapaket', 'premium')->firstOrFail();

        // Tenant 1 has Small plan active
        Subscription::create([
            'idtenant' => $tenant1->id,
            'idplan' => $smallPlan->id,
            'status' => SubscriptionState::STATUS_ACTIVE,
            'langganan_mulai' => now()->subDay(),
            'langganan_berakhir' => now()->addMonth(),
        ]);

        // Tenant 2 has Pro plan active
        Subscription::create([
            'idtenant' => $tenant2->id,
            'idplan' => $proPlan->id,
            'status' => SubscriptionState::STATUS_ACTIVE,
            'langganan_mulai' => now()->subDay(),
            'langganan_berakhir' => now()->addMonth(),
        ]);

        // When Tenant 2 is in session, pricing shows Pro as active and Small as lower tier
        $response = $this->actingAs($owner)
            ->withSession(['current_tenant_id' => $tenant2->id])
            ->get('/');

        $response->assertStatus(200);
        // ADR-0016 permits one active membership; a session tenant ID cannot choose between ambiguous memberships.
        $response->assertDontSee('Paket aktif Anda');
        $this->get('/owner/bookings')->assertForbidden();
    }

    public function test_authenticated_customer_sees_logout_and_no_secondary_login_link(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($customer)->get('/');

        $response->assertStatus(200);

        // Authenticated customer should not see "Sudah punya akun? Masuk"
        $response->assertDontSee('Sudah punya akun? Masuk');

        // Customer should see logout form, not login link
        $response->assertSee(route('logout'));
    }

    public function test_owner_with_expired_subscription_sees_checkout_links(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $tenant = Tenant::factory()->create([
            'iduser' => $owner->id,
        ]);

        $proPlan = Plan::where('namapaket', 'premium')->firstOrFail();

        Subscription::create([
            'idtenant' => $tenant->id,
            'idplan' => $proPlan->id,
            'status' => SubscriptionState::STATUS_EXPIRED,
            'langganan_mulai' => now()->subMonths(2),
            'langganan_berakhir' => now()->subMonth(),
        ]);

        $response = $this->actingAs($owner)->get('/');

        $response->assertStatus(200);

        // After the plan ends the business is on Basic, and Premium can be bought again.
        $response->assertSee(route('owner.checkout', $proPlan->id));
    }

    public function test_every_plan_is_shown_without_tabs_and_the_menu_button_is_large_enough(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);

        foreach (['basic', 'basic-plus', 'premium'] as $plan) {
            $response->assertSee('data-plan="'.$plan.'"', false);
        }
        $response->assertDontSee('activeMobileTab');

        // Assert hamburger touch target minimum sizing class
        $response->assertSee('min-h-[44px]');
        $response->assertSee('min-w-[44px]');
    }
}
