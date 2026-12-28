<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Models\Booking;
use App\Models\OpeningHour;
use App\Models\OwnerBlockedDate;
use App\Models\Plan;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\Unit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class CalendarPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasir_walk_in_confirmation_links_to_the_new_booking_panel(): void
    {
        $tenant = Tenant::factory()->create();
        app(CreateTrialSubscription::class)->execute($tenant);
        $cashier = User::factory()->create(['role' => 'owner']);
        TenantMember::create(['idtenant' => $tenant->id, 'iduser' => $cashier->id, 'role' => 'kasir', 'accepted_at' => now()]);
        $service = Service::factory()->create(['idtenant' => $tenant->id]);
        $slot = Schedule::factory()->create(['idtenant' => $tenant->id, 'idlayanan' => $service->id]);
        $calendar = route('owner.calendar', ['date' => $slot->tanggal->toDateString()]);

        $response = $this->actingAs($cashier)->from($calendar)->post(route('owner.bookings.walkin'), [
            'idschedule' => $slot->id, 'namapelanggan' => 'Rani Walk-In', 'nomorhp' => '081234567890',
        ])->assertRedirect($calendar)->assertSessionHasNoErrors()->assertSessionHas('walkin_booking');
        $booking = Booking::withoutGlobalScopes()->where('idtenant', $tenant->id)->where('idschedule', $slot->id)->sole();
        $cookie = config('session.cookie');
        $this->withCookie($cookie, $response->getCookie($cookie)->getValue())->get($calendar)->assertOk()
            ->assertSee('href="'.route('owner.bookings', ['panel' => $booking->id]).'"', false);
    }

    public function test_pro_calendar_shows_a_slot_under_each_active_unit_while_small_uses_services(): void
    {
        config(['modules.units' => 'released']);
        $tenant = Tenant::factory()->create();
        $subscription = app(CreateTrialSubscription::class)->execute($tenant);
        $active = Unit::factory()->create(['idtenant' => $tenant->id, 'name' => 'Ruang A', 'is_active' => true]);
        $inactive = Unit::factory()->create(['idtenant' => $tenant->id, 'name' => 'Ruang B', 'is_active' => false]);
        $service = Service::factory()->create(['idtenant' => $tenant->id, 'namalayanan' => 'Sesi Studio']);
        $service->units()->attach([$active->id, $inactive->id]);
        $slot = Schedule::factory()->create(['idtenant' => $tenant->id, 'idlayanan' => $service->id]);
        $url = route('owner.calendar', ['date' => $slot->tanggal->toDateString(), 'kolom' => 'unit']);

        $day = $this->actingAs($tenant->user)->get($url)->assertOk()->assertViewHas('unitMode', true)->viewData('dayGrid');

        $this->assertSame(['Ruang A'], array_column($day['columns'], 'name'));
        $this->assertSame($slot->id, $day['columns'][0]['slots'][0]['id']);

        $small = Plan::create(['namapaket' => 'small', 'hargabulanan' => 149000, 'maxlayanan' => 5, 'maxbooking' => 300]);
        $subscription->update(['idplan' => $small->id, 'status' => 'active', 'langganan_berakhir' => now()->addMonth()]);

        $day = $this->get($url)->assertOk()->assertViewHas('unitMode', false)->viewData('dayGrid');

        $this->assertSame(['Sesi Studio'], array_column($day['columns'], 'name'));
    }

    public function test_the_week_sentence_names_a_busiest_day_only_when_days_differ(): void
    {
        $this->travelTo(CarbonImmutable::parse('2028-01-31 08:00:00', 'Asia/Jakarta'));
        $owner = User::factory()->create(['role' => 'owner']);
        $tenant = Tenant::factory()->create(['iduser' => $owner->id]);
        app(CreateTrialSubscription::class)->execute($tenant);
        $service = Service::factory()->create(['idtenant' => $tenant->id]);
        $slot = fn (string $date, string $start): Schedule => Schedule::factory()->create(['idtenant' => $tenant->id, 'idlayanan' => $service->id, 'tanggal' => $date, 'jam_mulai' => $start, 'jam_selesai' => substr($start, 0, 3).'59']);
        $book = fn (Schedule $taken): Booking => Booking::factory()->create(['idtenant' => $tenant->id, 'idlayanan' => $service->id, 'idschedule' => $taken->id, 'tanggalbooking' => $taken->tanggal, 'jam' => $taken->jam_mulai, 'status' => 'paid']);
        $url = route('owner.calendar', ['view' => 'week', 'date' => '2028-01-31']);
        foreach (['2028-02-01', '2028-02-02'] as $date) {
            $book($slot($date, '10:00'));
            $extra = $slot($date, '11:00');
        }
        $this->actingAs($owner)->get($url)->assertOk()->assertSee('Semua hari sama ramai, 50% terisi.');

        $book($extra);
        $this->get($url)->assertOk()->assertSee('paling ramai, 100% terisi.')->assertDontSee('Semua hari sama ramai');
    }

    public function test_views_show_the_same_bookings_and_only_count_occupying_seats(): void
    {
        $this->travelTo(CarbonImmutable::parse('2028-01-31 08:00:00', 'Asia/Jakarta'));
        $owner = User::factory()->create(['role' => 'owner']);
        $tenant = Tenant::factory()->create(['iduser' => $owner->id]);
        app(CreateTrialSubscription::class)->execute($tenant);
        $service = Service::factory()->create(['idtenant' => $tenant->id, 'kapasitas' => 5]);
        $slot = Schedule::factory()->create([
            'idtenant' => $tenant->id, 'idlayanan' => $service->id, 'tanggal' => '2028-01-31',
            'jam_mulai' => '10:00', 'jam_selesai' => '10:59', 'status' => 'tersedia',
        ]);
        $booking = Booking::factory()->create([
            'idtenant' => $tenant->id, 'idlayanan' => $service->id, 'idschedule' => $slot->id,
            'tanggalbooking' => $slot->tanggal, 'jam' => $slot->jam_mulai, 'status' => 'paid', 'peserta' => 3,
        ]);
        $cancelled = Booking::factory()->create([
            'idtenant' => $tenant->id, 'idlayanan' => $service->id, 'idschedule' => $slot->id,
            'tanggalbooking' => $slot->tanggal, 'jam' => $slot->jam_mulai, 'status' => 'cancelled', 'peserta' => 2,
        ]);

        $this->actingAs($owner);
        foreach (['day', 'week', 'month'] as $view) {
            $page = $this->get(route('owner.calendar', ['view' => $view, 'date' => '2028-01-31']))->assertOk();
            if ($view === 'day') {
                $page->assertSee($booking->namapelanggan)->assertSee('3/5 peserta');
            } elseif ($view === 'week') {
                $page->assertSee($booking->namapelanggan);
            } else {
                $page->assertSee(route('owner.calendar', ['view' => 'day', 'date' => '2028-01-31']));
                $this->assertSame(1, $page->viewData('days')['2028-01-31']['occupied']);
            }
            $card = $page->viewData('days')['2028-01-31']['slots'][0];
            $this->assertContains(route('owner.bookings.panel', $booking->id), array_column($card['bookings'], 'url'));
            $cancelledUrl = route('owner.bookings.panel', $cancelled->id);
            $this->assertNotContains($cancelledUrl, array_column($card['bookings'], 'url'));
            $this->assertContains($cancelledUrl, array_column($page->viewData('days')['2028-01-31']['bookings'], 'url'));
            $this->assertFalse($card['edit']);
        }
        $month = $this->get(route('owner.calendar', ['view' => 'month', 'date' => '2028-01-31']))->assertOk();
        $this->assertSame('2028-02-01', $month->viewData('next')->toDateString());
        $leapMonth = $this->get(route('owner.calendar', ['view' => 'month', 'date' => '2028-02-29']))->assertOk();
        $this->assertSame('2028-01-01', $leapMonth->viewData('previous')->toDateString());
        $this->assertSame('2028-03-01', $leapMonth->viewData('next')->toDateString());
    }

    public function test_week_puts_sessions_in_lanes_and_counts_what_does_not_fit(): void
    {
        [$tenant, $book, $slot] = $this->calendarBusiness('2028-01-31 10:30:00');
        $services = Service::factory()->count(4)->create(['idtenant' => $tenant->id, 'kapasitas' => 1]);
        foreach ($services->take(3) as $service) {
            $book($slot($service, '2028-02-01', '10:00', '12:00'));
        }
        $free = $slot($services[3], '2028-02-01', '11:00', '12:00');
        $slot($services[0], '2028-02-01', '13:00', '14:00');
        $slot($services[1], '2028-02-01', '13:30', '14:30');
        $book($slot($services[0], '2028-01-31', '09:00', '10:00'), 'cancelled');

        $page = $this->get(route('owner.calendar', ['view' => 'week', 'date' => '2028-01-31']))->assertOk();
        $grid = $page->viewData('weekGrid');
        $tuesday = $grid['days']['2028-02-01'];

        $this->assertSame([[0, 0, 120]], array_map(fn (array $session): array => [$session['lane'], $session['offset'], $session['length']], $tuesday['sessions']));
        $this->assertSame([2, 1, true], [$tuesday['more'][0]['count'], $tuesday['more'][0]['lane'], $tuesday['more'][0]['beside']]);
        $this->assertSame([[$free->id, true, 0], [$tuesday['offers'][1]['id'], false, 1]], array_map(fn (array $offer): array => [$offer['id'], $offer['beside'], $offer['also']], $tuesday['offers']));
        $this->assertSame(3, $page->viewData('days')['2028-02-01']['free']);
        $this->assertSame(30, $grid['nowOffset']);
        $this->assertCount(1, $grid['days']['2028-01-31']['outside']);
        $this->assertNull($this->get(route('owner.calendar', ['view' => 'week', 'date' => '2028-02-07']))->viewData('weekGrid')['nowOffset']);
    }

    public function test_month_summary_counts_bookings_that_were_not_cancelled(): void
    {
        [$tenant, $book, $slot] = $this->calendarBusiness('2028-01-10 08:00:00');
        $service = Service::factory()->create(['idtenant' => $tenant->id, 'kapasitas' => 1]);
        $book($slot($service, '2028-01-12', '10:00', '11:00'));
        $slot($service, '2028-01-12', '11:00', '12:00');
        $book($slot($service, '2028-01-20', '10:00', '11:00'));
        $book($slot($service, '2028-01-21', '10:00', '11:00'), 'cancelled');
        OwnerBlockedDate::create(['idtenant' => $tenant->id, 'tanggal' => '2028-01-17', 'alasan' => 'Libur']);

        $page = $this->get(route('owner.calendar', ['view' => 'month', 'date' => '2028-01-10']))->assertOk();
        $summary = $page->viewData('monthSummary');

        $this->assertSame([2, 'Terisi 2 hari, mulai 12 Januari.'], [$summary['bookings'], $summary['text']]);
        $this->assertSame([[20, 100], [12, 50]], array_map(fn (array $day): array => [$day['number'], $day['occupancy']], $summary['busiest']));
        $this->assertSame(['title' => '27 hari tanpa jam', 'from' => '2028-01-10'], $summary['empty']);
        $page->assertSee(e(route('owner.schedule', ['tab' => 'slots', 'mulai' => '2028-01-10'])), false);
        $this->assertNull($this->get(route('owner.calendar', ['view' => 'month', 'date' => '2028-01-10', 'status' => 'filled']))->viewData('monthSummary')['empty']);
    }

    public function test_more_services_do_not_cost_the_week_more_queries(): void
    {
        [$tenant, $book, $slot] = $this->calendarBusiness('2028-01-31 08:00:00');
        $fill = function (int $count) use ($tenant, $book, $slot): void {
            foreach (Service::factory()->count($count)->create(['idtenant' => $tenant->id]) as $service) {
                $book($slot($service, '2028-02-01', '10:00', '11:00'));
                $slot($service, '2028-02-02', '10:00', '11:00');
            }
        };
        $queries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('owner.calendar', ['view' => 'week', 'date' => '2028-01-31']))->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };
        $fill(2);
        $queries();
        $few = $queries();
        $fill(8);

        $this->assertSame($few, $queries());
    }

    /** @return array{Tenant, \Closure(Schedule, string=): Booking, \Closure(Service, string, string, string): Schedule} */
    private function calendarBusiness(string $now): array
    {
        $this->travelTo(CarbonImmutable::parse($now, 'Asia/Jakarta'));
        $tenant = Tenant::factory()->create();
        app(CreateTrialSubscription::class)->execute($tenant);
        $this->actingAs($tenant->user);

        return [
            $tenant,
            fn (Schedule $taken, string $status = 'paid'): Booking => Booking::factory()->create(['idtenant' => $tenant->id, 'idlayanan' => $taken->idlayanan, 'idschedule' => $taken->id, 'tanggalbooking' => $taken->tanggal, 'jam' => $taken->jam_mulai, 'status' => $status]),
            fn (Service $service, string $date, string $from, string $to): Schedule => Schedule::factory()->create(['idtenant' => $tenant->id, 'idlayanan' => $service->id, 'tanggal' => $date, 'jam_mulai' => $from, 'jam_selesai' => $to, 'status' => 'tersedia']),
        ];
    }

    public function test_an_empty_period_says_whether_hours_are_missing_or_slots_are_not_opened_yet(): void
    {
        $this->travelTo(CarbonImmutable::parse('2028-01-10 08:00:00', 'Asia/Jakarta'));
        $tenant = Tenant::factory()->create();
        app(CreateTrialSubscription::class)->execute($tenant);
        $this->actingAs($tenant->user);
        $this->get(route('owner.calendar', ['date' => '2028-03-01']))->assertOk()->assertSee('Belum ada jam buka');

        OpeningHour::create(['idtenant' => $tenant->id, 'day_of_week' => 1, 'opens_at' => '09:00', 'closes_at' => '17:00']);
        $service = Service::factory()->create(['idtenant' => $tenant->id]);
        Schedule::factory()->create(['idtenant' => $tenant->id, 'idlayanan' => $service->id, 'tanggal' => '2028-01-20']);

        $this->get(route('owner.calendar', ['date' => '2028-03-01']))->assertOk()
            ->assertDontSee('Belum ada jam buka')
            ->assertSee('Slot di periode ini belum dibuka')->assertSee('Slot baru terbuka sampai Kamis, 20 Januari 2028.');
        $this->get(route('owner.calendar', ['date' => '2027-12-01']))->assertOk()->assertSee('Tidak ada slot di periode ini');
    }
}
