<?php

declare(strict_types=1);

namespace Tests\Feature\Customer;

use App\Models\Plan;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantLandingPage;
use App\Support\CustomerBookingRoutes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * D-035 (FR-TENANT-007, FR-PUBLIC-007): the landing page lives on the home of the business's own domain;
 * booking lives on `/booking` there and on `/{slug}` on the platform.
 */
class OwnDomainLandingPageTest extends TestCase
{
    use RefreshDatabase;

    private const HOME = 'http://studio-rani.example';

    private const PLATFORM = 'http://localhost';

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->business('Studio Rani', 'studio-rani', 'studio-rani.example');
        $this->subscribe('premium');
    }

    public function test_the_own_domain_opens_the_published_landing_page_and_booking_has_its_own_page(): void
    {
        $this->publishLanding();

        $home = $this->get(self::HOME.'/')->assertOk()
            ->assertSee('Foto keluarga terbaik')
            ->assertSee('data-landing-template="bingkai"', false)
            ->assertSee('href="'.self::HOME.'/booking"', false)
            ->assertSee('Booking sekarang')
            ->assertDontSee('id="booking-services-root"', false);
        $this->assertSame(1, substr_count((string) $home->getContent(), '<h1'));
        $home->assertSeeTextInOrder(['© '.now()->year.' Studio Rani', 'Didukung oleh', 'BookQu']);

        $this->get(self::HOME.'/booking')->assertOk()
            ->assertSee('id="booking-services-root"', false)
            ->assertSee('Layanan Studio Rani')
            ->assertSee('action="'.self::HOME.'/booking/select-program"', false)
            ->assertDontSee('Foto keluarga terbaik')
            ->assertDontSee('data-landing-template', false);
    }

    public function test_the_platform_address_shows_only_the_booking_page(): void
    {
        $this->publishLanding();

        $this->get(self::PLATFORM.'/studio-rani')->assertOk()
            ->assertSee('id="booking-services-root"', false)
            ->assertDontSee('Foto keluarga terbaik')
            ->assertDontSee('data-landing-template', false);
    }

    public function test_the_own_domain_redirects_to_booking_while_no_landing_page_is_published(): void
    {
        $this->get(self::HOME.'/')->assertStatus(302)->assertRedirect(self::HOME.'/booking');

        TenantLandingPage::factory()->create(['idtenant' => $this->tenant->id]);
        $this->get(self::HOME.'/?utm_source=ig&custom_domain=evil.example')
            ->assertStatus(302)
            ->assertRedirect(self::HOME.'/booking?custom_domain=evil.example&utm_source=ig');
    }

    public function test_a_plan_downgrade_hides_the_landing_page_and_keeps_its_data(): void
    {
        $this->publishLanding();
        $this->subscribe('basic-plus');

        $this->get(self::HOME.'/')->assertStatus(302)->assertRedirect(self::HOME.'/booking');
        $this->get(self::HOME.'/booking')->assertOk()->assertDontSee('Foto keluarga terbaik');
        $this->assertSame('Foto keluarga terbaik', TenantLandingPage::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->firstOrFail()->published['sections'][0]['content']['title']);

        $this->subscribe('premium');
        $this->get(self::HOME.'/')->assertOk()->assertSee('Foto keluarga terbaik');
    }

    #[TestWith(['pending'])]
    #[TestWith(['not_connected'])]
    public function test_a_published_landing_page_stays_hidden_while_the_domain_is_not_connected(string $status): void
    {
        $this->publishLanding();
        $this->tenant->forceFill(['custom_domain_status' => $status])->save();

        $this->get(self::HOME.'/')->assertNotFound()->assertDontSee('Foto keluarga terbaik');
        $this->get(self::HOME.'/booking')->assertNotFound();
        $this->get(self::PLATFORM.'/studio-rani')->assertOk()->assertDontSee('Foto keluarga terbaik');
    }

    public function test_an_own_domain_never_opens_a_storefront_by_slug_or_the_early_access_page(): void
    {
        $this->business('Salon Bintang', 'salon-bintang', 'salon-bintang.example');

        foreach (['/salon-bintang', '/salon-bintang/booking/schedule', '/studio-rani', '/tidak-ada'] as $path) {
            $this->get(self::HOME.$path)->assertNotFound()
                ->assertDontSee('Salon Bintang')
                ->assertDontSee('/salon-bintang"', false);
        }
        $this->get(self::HOME.'/early-access')->assertNotFound();
        $this->post(self::HOME.'/early-access')->assertNotFound();

        $this->get(self::PLATFORM.'/salon-bintang')->assertOk()->assertSee('Salon Bintang');
        $this->get(self::PLATFORM.'/early-access')->assertOk();
        $this->get(self::HOME.'/kebijakan-privasi')->assertOk();
        $this->get(self::HOME.'/syarat-ketentuan')->assertOk();
    }

    public function test_the_booking_flow_on_an_own_domain_returns_to_the_booking_page(): void
    {
        $this->publishLanding();

        foreach (['/booking/schedule', '/booking/checkout'] as $path) {
            $this->get(self::HOME.$path)->assertRedirect(self::HOME.'/booking');
        }
        $this->post(self::HOME.'/booking/select-program', ['service_id' => 999999])->assertRedirect(self::HOME.'/booking');

        $service = Service::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->firstOrFail();
        $this->post(self::HOME.'/booking/select-program', ['service_id' => $service->id])->assertRedirect(self::HOME.'/booking/schedule');
        $this->get(self::HOME.'/booking/schedule')->assertOk()->assertSee('href="'.self::HOME.'/booking"', false);
    }

    public function test_an_expired_token_on_an_own_domain_returns_to_the_booking_page(): void
    {
        $this->publishLanding();
        $this->app->instance('env', 'local');

        $this->post(self::HOME.'/booking/select-program', ['service_id' => 1])
            ->assertRedirect(self::HOME.'/booking')->assertSessionHas('error');
    }

    public function test_the_landing_footer_names_bookqu_while_booking_keeps_the_badge_rule(): void
    {
        $this->publishLanding();

        $this->get(self::HOME.'/')->assertSeeText('Didukung oleh BookQu')->assertDontSee('data-bookqu-badge', false);
        $this->get(self::HOME.'/booking')->assertDontSee('Didukung oleh')->assertDontSee('data-bookqu-badge', false);

        Subscription::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->delete();
        $this->get(self::PLATFORM.'/studio-rani')->assertOk()->assertSee('data-bookqu-badge', false)->assertDontSee('Didukung oleh');
    }

    public function test_the_public_address_of_a_business_is_the_home_of_its_connected_domain(): void
    {
        $this->assertSame('https://studio-rani.example', CustomerBookingRoutes::storefront($this->tenant));

        $this->tenant->forceFill(['custom_domain_status' => 'pending'])->save();
        $this->assertSame(self::PLATFORM.'/studio-rani', CustomerBookingRoutes::storefront($this->tenant));
    }

    private function publishLanding(): void
    {
        TenantLandingPage::factory()->design(['template' => 'bingkai', 'sections' => [['type' => 'hero', 'content' => ['title' => 'Foto keluarga terbaik']]]])
            ->published()->create(['idtenant' => $this->tenant->id]);
    }

    private function business(string $name, string $slug, string $domain): Tenant
    {
        $tenant = Tenant::factory()->create(['namabisnis' => $name, 'slug' => $slug, 'custom_domain' => $domain]);
        $tenant->forceFill(['custom_domain_status' => 'connected'])->save();
        Service::factory()->create(['idtenant' => $tenant->id, 'namalayanan' => 'Layanan '.$name, 'is_active' => true]);

        return $tenant;
    }

    private function subscribe(string $planName): void
    {
        Subscription::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->delete();
        $plan = Plan::updateOrCreate(['namapaket' => $planName], ['hargabulanan' => 349000, 'maxlayanan' => 0, 'maxbooking' => 0, 'isunlimited' => true]);
        Subscription::create([
            'idtenant' => $this->tenant->id, 'idplan' => $plan->id, 'status' => 'active',
            'langganan_mulai' => now()->subMonth(), 'langganan_berakhir' => now()->addMonth(),
        ]);
    }
}
