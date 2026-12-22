<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Http\Middleware\EnsureAdminTwoFactor;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Input of an unexpected shape is ignored or refused; it never becomes a server error. */
class MalformedInputTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Tenant $tenant;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id]);
        $this->service = Service::factory()->create(['idtenant' => $this->tenant->id, 'harga' => 100000]);
        app(CreateTrialSubscription::class)->execute($this->tenant);
    }

    /** @return array<string, array{string}> */
    public static function ownerPages(): array
    {
        return [
            'schedule tab' => ['/owner/schedule?tab[]=x'],
            'calendar view' => ['/owner/calendar?view[]=x'],
            'calendar date' => ['/owner/calendar?date[]=x'],
            'calendar status' => ['/owner/calendar?status[]=x'],
            'customer sort' => ['/owner/customers?sort[]=x'],
            'customer search' => ['/owner/customers?search[]=x'],
            'settings tab' => ['/owner/settings?tab[]=x'],
            'promo search' => ['/owner/promos?search[]=x'],
            'promo tab' => ['/owner/promos?tab[]=x'],
            'service keyword' => ['/owner/services?katakunci[]=x&status[]=x&sort[]=x'],
            'category search' => ['/owner/categories?search[]=x'],
            'add-on search' => ['/owner/services?tab=add-ons&search[]=x'],
        ];
    }

    #[DataProvider('ownerPages')]
    public function test_owner_pages_ignore_a_filter_that_is_a_list(string $url): void
    {
        $this->actingAs($this->owner)->get($url)->assertOk();
    }

    public function test_the_plan_pages_do_not_open_a_booking_payment(): void
    {
        $payment = Payment::factory()->create(['idtenant' => $this->tenant->id, 'tipe' => 'booking', 'idplan' => null, 'status' => 'sukses']);

        $this->actingAs($this->owner)->get(route('owner.checkout.invoice', $payment))->assertNotFound();
        $this->get(route('owner.checkout.payment', $payment))->assertNotFound();
    }

    public function test_the_base_price_form_refuses_a_list_of_services(): void
    {
        $this->actingAs($this->owner)
            ->post(route('owner.schedule.default-pricing'), ['idlayanan' => [$this->service->id], 'harga' => 1])
            ->assertSessionHasErrors('idlayanan');

        $this->assertEquals(100000, (float) $this->service->fresh()->harga);
    }

    public function test_the_schedule_step_refuses_keyed_times_and_schedules(): void
    {
        $slot = $this->slot();
        $date = now()->addDays(2)->toDateString();
        $url = '/'.$this->tenant->slug.'/booking/select-schedule';

        $this->withSession($this->draft($date))
            ->post($url, ['tanggal' => $date, 'jam' => ['x' => '10:00'], 'schedule_ids' => [$slot->id]])
            ->assertRedirect()->assertSessionHasErrors('jam');
        $this->withSession($this->draft($date))
            ->post($url, ['tanggal' => $date, 'jam' => ['10:00'], 'schedule_ids' => ['x' => $slot->id]])
            ->assertRedirect()->assertSessionHasErrors('schedule_ids');
    }

    public function test_checkout_without_a_chosen_time_refuses_nested_values(): void
    {
        $slot = $this->slot();
        $customer = ['namapelanggan' => 'Rani', 'nomorhp' => '081234567890', 'email' => 'rani@example.com'];

        foreach ([['jam' => [['z']]], ['jam' => ['10:00'], 'schedule_ids' => [[$slot->id]]], ['jam' => ['10:00'], 'schedule_id' => [$slot->id]]] as $input) {
            $this->withSession($this->draft(now()->addDays(2)->toDateString()))
                ->post('/'.$this->tenant->slug.'/booking/checkout', $customer + $input)
                ->assertRedirect()->assertSessionHasErrors('jam');
        }
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_owner_and_admin_record_ids_that_are_not_a_number_are_not_found(): void
    {
        $this->withoutMiddleware([ThrottleRequests::class, EnsureAdminTwoFactor::class]);
        $admin = User::factory()->create(['role' => 'admin']);
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! preg_match('#^(owner|admin)/#', $uri) || ! str_contains($uri, '{') || str_starts_with($uri, 'owner/checkout')) {
                continue;
            }
            foreach (['99999999999999999999', 'abc'] as $id) {
                $this->actingAs(str_starts_with($uri, 'admin') ? $admin : $this->owner)
                    ->json($route->methods()[0], '/'.preg_replace('/\{[^}]+\}/', $id, $uri))->assertNotFound();
                $checked++;
            }
        }
        $this->assertGreaterThan(60, $checked);
    }

    public function test_customer_lookups_and_the_calendar_callback_refuse_a_list(): void
    {
        $this->actingAs($this->owner);

        $this->getJson('/owner/customers/panel?identifier[]=x')->assertBadRequest();
        $this->getJson('/owner/customers/detail?identifier[]=x')->assertBadRequest();
        $this->get('/owner/settings/integrations/calendar/callback?state[]=x&code[]=x')
            ->assertRedirect()->assertSessionHasErrors();
    }

    public function test_public_forms_refuse_a_list_in_a_text_field(): void
    {
        $list = ['x'];

        $this->post(route('early-access.store'), ['full_name' => $list, 'business_name' => $list, 'business_type' => $list])
            ->assertSessionHasErrors(['full_name', 'business_name', 'business_type']);
        $this->post(route('register.store'), ['nomorhp' => $list])->assertSessionHasErrors('nomorhp');
        $this->get('/reset-password/token?email[]=x')->assertOk();
        $this->post(route('team-invitation.exchange'), ['credential' => $list])->assertNotFound();
    }

    public function test_owner_forms_refuse_a_list_in_a_phone_or_password_field(): void
    {
        $this->actingAs($this->owner);

        foreach (['owner.profile.complete', 'owner.settings.profile'] as $form) {
            $this->post(route($form), ['nomorhp' => ['x']])->assertSessionHasErrors('nomorhp');
        }
        $this->post(route('owner.settings.account'), ['current_password' => ['x'], 'email' => 'new@example.com'])->assertSessionHasErrors('current_password');
        $this->post(route('owner.settings.account'), ['namalengkap' => ['x'], 'nomorhp' => ['x'], 'email' => ['x']])->assertSessionHasErrors(['namalengkap', 'nomorhp', 'email']);
        $this->post('/owner/payout-accounts', ['current_password' => ['x']])->assertSessionHasErrors('current_password');
    }

    public function test_amounts_that_do_not_fit_the_database_are_refused(): void
    {
        $huge = '99999999999999';
        $this->actingAs($this->owner);

        $this->post(route('owner.services.store'), ['harga' => $huge])->assertSessionHasErrors('harga');
        $this->put(route('owner.services.update', $this->service->id), ['harga' => $huge])->assertSessionHasErrors('harga');
        $this->post(route('owner.schedule.default-pricing'), ['idlayanan' => $this->service->id, 'harga' => $huge])->assertSessionHasErrors('harga');
        $this->post(route('owner.schedule.availability'), ['weekend_price_value' => $huge])->assertSessionHasErrors('weekend_price_value');
        $this->post(route('owner.services.add-ons.store'), ['price' => $huge, 'stock' => $huge])->assertSessionHasErrors(['price', 'stock']);
        $this->post(route('owner.promos.store'), ['discount_type' => 'fixed', 'discount_value' => $huge, 'min_order_amount' => $huge, 'max_discount_amount' => $huge, 'usage_limit' => $huge])
            ->assertSessionHasErrors(['discount_value', 'min_order_amount', 'max_discount_amount', 'usage_limit']);
    }

    public function test_a_null_byte_is_refused(): void
    {
        $this->actingAs($this->owner)
            ->post(route('owner.schedule.peak-rules.store'), ['starts_at' => '10:00', 'ends_at' => "11:00\0x"])->assertBadRequest();
        $this->get('/'.$this->tenant->slug.'/booking/schedule/slots?tanggal=2026%0012-30')->assertBadRequest();
    }

    public function test_the_notification_list_stays_bounded(): void
    {
        foreach (range(1, 60) as $number) {
            $this->owner->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => ['event_type' => 'new_booking', 'title' => 'Baru '.$number]]);
        }

        $this->actingAs($this->owner)->getJson('/owner/notifications?limit=100000')->assertOk()->assertJsonCount(50, 'data');
        $this->getJson('/owner/notifications?limit=-1')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_too_many_requests_shows_an_indonesian_page(): void
    {
        foreach (range(1, 6) as $attempt) {
            $response = $this->post(route('early-access.store'));
        }

        $response->assertTooManyRequests()->assertSee('Terlalu banyak percobaan')->assertSee('Tunggu beberapa saat');
    }

    private function slot(): Schedule
    {
        return Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id]);
    }

    /** @return array<string, array<string, mixed>> */
    private function draft(string $date): array
    {
        return ['booking' => ['tenant_id' => $this->tenant->id, 'service_id' => $this->service->id, 'tanggal' => $date, 'jam' => null]];
    }
}
