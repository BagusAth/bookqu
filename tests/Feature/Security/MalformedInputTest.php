<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        ];
    }

    #[DataProvider('ownerPages')]
    public function test_owner_pages_ignore_a_filter_that_is_a_list(string $url): void
    {
        $this->actingAs($this->owner)->get($url)->assertOk();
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
