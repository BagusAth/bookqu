<?php

declare(strict_types=1);

namespace Tests\Feature\Schedule;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Models\OpeningHour;
use App\Models\OwnerBlockedDate;
use App\Models\PeakHourRule;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\SpecialDatePrice;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Harga tab of Jam Buka & Harga (owner-portal §8.8): the price of the coming seven days, from SlotPricing.
 * The clock is Monday 2026-11-02 12:00 WIB; 2026-11-07 is a Saturday.
 */
final class PriceWeekTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-02 12:00:00', 'Asia/Jakarta'));
        $this->tenant = Tenant::factory()->create(['weekend_price_type' => 'multiplier', 'weekend_price_value' => 1.1]);
        app(CreateTrialSubscription::class)->execute($this->tenant);
        $this->service = Service::factory()->create(['idtenant' => $this->tenant->id, 'namalayanan' => 'Studio', 'harga' => 200000, 'is_active' => true]);
    }

    public function test_week_follows_the_weekend_peak_and_special_date_rules(): void
    {
        PeakHourRule::create(['idtenant' => $this->tenant->id, 'name' => 'Malam', 'days' => [2], 'starts_at' => '18:00', 'ends_at' => '21:00', 'extra_amount' => 50000]);
        SpecialDatePrice::create(['idtenant' => $this->tenant->id, 'service_id' => $this->service->id, 'tanggal' => '2026-11-05', 'price' => 150000]);

        $days = $this->week()['days'];

        $this->assertSame([200000, 200000, 200000, 150000, 200000, 220000, 220000], array_column($days, 'price'));
        $this->assertSame([null, null, null, '−25%', null, '+10%', '+10%'], array_column($days, 'change'));
        $this->assertSame([null, 250000, null, null, null, null, null], array_column($days, 'highest'));
    }

    public function test_a_weekend_rule_that_would_make_the_price_nothing_is_refused(): void
    {
        $save = fn (string $type, ?string $value) => $this->actingAs($this->tenant->user)
            ->post(route('owner.schedule.availability', ['tab' => 'prices']), ['weekend_price_type' => $type, 'weekend_price_value' => $value]);

        $save('multiplier', '0.00')->assertSessionHasErrors(['weekend_price_value' => 'Potongan akhir pekan paling banyak 99%.']);
        $save('fixed', '0')->assertSessionHasErrors(['weekend_price_value' => 'Harga akhir pekan paling sedikit Rp1.']);
        $save('fixed', null)->assertSessionHasErrors('weekend_price_value');
        $this->assertEquals(1.1, $this->tenant->fresh()->weekend_price_value);

        $save('multiplier', '0.01')->assertSessionHasNoErrors();
        $this->assertSame(2000, $this->week()['days'][5]['price']);
    }

    public function test_a_stored_weekend_rule_that_is_not_applied_reads_as_no_rule(): void
    {
        $this->tenant->update(['weekend_price_value' => 0]);

        $page = $this->actingAs($this->tenant->user)->get(route('owner.schedule', ['tab' => 'prices']))->assertOk();

        $this->assertSame(['type' => 'none', 'value' => null], $page->viewData('weekendRule'));
        $this->assertSame('Sabtu dan Minggu sama seperti hari lain', $page->viewData('weekendLabel'));
        $this->assertSame(200000, $page->viewData('priceWeek')['days'][5]['price']);
        $this->assertEquals(0, $this->tenant->fresh()->weekend_price_value);
    }

    public function test_closed_dates_and_weekly_days_off_show_no_price(): void
    {
        foreach ([1, 2, 3, 4, 5, 6] as $day) {
            OpeningHour::create(['idtenant' => $this->tenant->id, 'day_of_week' => $day, 'opens_at' => '09:00', 'closes_at' => '17:00']);
        }
        OwnerBlockedDate::create(['idtenant' => $this->tenant->id, 'tanggal' => '2026-11-04', 'alasan' => 'Libur']);

        $this->assertSame([null, null, 'Libur', null, null, null, 'Tidak buka'], array_column($this->week()['days'], 'closed'));

        $this->slot('2026-11-08', null);
        $this->assertNull($this->week()['days'][6]['closed']);
    }

    public function test_free_slots_with_a_price_of_their_own_are_named(): void
    {
        $this->assertNull($this->week()['own']['text']);

        $this->slot('2026-11-07', 200000);
        $this->slot('2026-11-03', 200000);

        $own = $this->week()['own'];
        $this->assertSame(1, $own['count']);
        $this->assertSame('Slot Sabtu, 7 November pukul 10.00 memakai harga khusus Rp200.000, jadi tidak ikut aturan harga.', $own['text']);
    }

    public function test_chosen_service_is_kept_and_a_foreign_service_is_ignored(): void
    {
        $second = Service::factory()->create(['idtenant' => $this->tenant->id, 'namalayanan' => 'Aula', 'harga' => 1250000, 'is_active' => true]);
        $foreign = Service::factory()->create(['idtenant' => Tenant::factory()->create()->id, 'namalayanan' => 'Layanan Usaha Lain', 'is_active' => true]);

        $this->assertSame($this->service->id, $this->week(['layanan' => $this->service->id])['service']->id);
        $this->assertSame($second->id, $this->week(['layanan' => $foreign->id])['service']->id);
        $this->post(route('owner.schedule.availability', ['tab' => 'prices', 'layanan' => $this->service->id]), ['weekend_price_type' => 'none'])
            ->assertRedirect(route('owner.schedule', ['tab' => 'prices', 'layanan' => $this->service->id]));
    }

    public function test_a_free_service_and_a_business_without_services_still_open(): void
    {
        $this->service->update(['harga' => 0]);
        $this->assertSame([0, 0, 0, 0, 0, 0, 0], array_column($this->week()['days'], 'price'));

        $this->service->delete();
        $this->get(route('owner.schedule', ['tab' => 'prices']))->assertOk()->assertSee('Buat layanan dulu');
    }

    /** @return array<string, mixed> */
    private function week(array $query = []): array
    {
        return $this->actingAs($this->tenant->user)->get(route('owner.schedule', ['tab' => 'prices'] + $query))->assertOk()
            ->assertDontSee('Layanan Usaha Lain')->viewData('priceWeek');
    }

    private function slot(string $date, ?int $price): void
    {
        Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'tanggal' => $date, 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00', 'harga_override' => $price, 'status' => 'tersedia']);
    }
}
