<?php

declare(strict_types=1);

namespace Tests\Feature\Subscription;

use App\Models\Service;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

/** Every paid address is refused by the server on Basic (AC-BKG-04, LYN-01, LYN-04, UNT-03, HBK-03, PRM-04, LAP-03). */
class BasicPlanRefusesPaidRoutesTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    /** Addresses that check the plan inside their action instead of in the route. */
    private const CHECKED_INSIDE = ['owner.bookings.export', 'owner.schedule-report.export'];

    public function test_every_gated_owner_route_sends_a_basic_business_to_the_plan_page(): void
    {
        $tenant = Tenant::factory()->create();
        $gated = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route): bool => collect($route->gatherMiddleware())->contains(fn ($name): bool => is_string($name) && str_starts_with($name, 'subscription:')));
        $this->assertGreaterThan(35, $gated->count());

        foreach ($gated as $route) {
            $path = preg_replace('/\{[^}]+\}/', '1', $route->uri());
            $method = collect($route->methods())->first(fn (string $method): bool => $method !== 'HEAD');
            $response = $this->actingAs($tenant->user)->call($method, '/'.$path);
            // A bound record that does not exist is refused earlier, as not found.
            if ($response->getStatusCode() !== 404) {
                $response->assertRedirect(route('owner.subscription'));
            }
        }
    }

    public function test_the_offer_after_a_refused_page_names_the_feature_and_the_plan_that_opens_it(): void
    {
        $tenant = Tenant::factory()->create();
        $premium = $this->plan('premium');

        $this->actingAs($tenant->user)->followingRedirects()->get(route('owner.booking-page.landing.editor'))->assertOk()
            ->assertSee('Halaman depan dan domain sendiri')->assertSeeInOrder([route('owner.checkout', $premium->id), 'Naik ke Premium'], false);
    }

    public function test_exports_are_refused_on_basic_and_allowed_from_basic_plus(): void
    {
        $tenant = Tenant::factory()->create();
        foreach (self::CHECKED_INSIDE as $name) {
            $response = $this->actingAs($tenant->user)->get(route($name));
            $this->assertNotSame(200, $response->baseResponse->getStatusCode(), $name);
        }
        $this->get(route('owner.bookings.export'))->assertForbidden()
            ->assertSee('Buka Paket & Tagihan')->assertSee(route('owner.subscription'))->assertDontSee('Minta pemilik bisnis');
        $this->givePlan($tenant, 'basic-plus');
        $this->actingAs($tenant->user)->get(route('owner.bookings.export'))->assertOk();
    }

    public function test_the_sixth_service_is_refused_on_basic_and_existing_services_stay(): void
    {
        $tenant = Tenant::factory()->create();
        Service::factory()->count(5)->create(['idtenant' => $tenant->id]);
        $input = ['namalayanan' => 'Layanan keenam', 'harga' => 50000, 'durasi' => 60, 'kapasitas' => 1];

        $this->actingAs($tenant->user)->from(route('owner.services'))->post(route('owner.services.store'), $input);
        $this->assertDatabaseCount('services', 5);
        $this->get(route('owner.services'))->assertOk()->assertSee('Basic+');
    }
}
