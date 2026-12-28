<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Models\Booking;
use App\Models\OpeningHour;
use App\Models\OwnerBlockedDate;
use App\Models\Payment;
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

        $this->assertSame(['Ruang A'], array_column($day['rows'], 'name'));
        $this->assertSame($slot->id, $day['rows'][0]['slots'][0]['id']);

        $small = Plan::create(['namapaket' => 'small', 'hargabulanan' => 149000, 'maxlayanan' => 5, 'maxbooking' => 300]);
        $subscription->update(['idplan' => $small->id, 'status' => 'active', 'langganan_berakhir' => now()->addMonth()]);

        $day = $this->get($url)->assertOk()->assertViewHas('unitMode', false)->viewData('dayGrid');

        $this->assertSame(['Sesi Studio'], array_column($day['rows'], 'name'));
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

    public function test_the_week_has_a_row_per_service_with_its_bookings_and_free_hours_per_day(): void
    {
        [$tenant, $book, $slot] = $this->calendarBusiness('2028-01-31 10:30:00');
        [$studio, $class, $idle] = array_map(fn (string $name): Service => Service::factory()->create(['idtenant' => $tenant->id, 'namalayanan' => $name, 'kapasitas' => 1]), ['A Studio', 'B Kelas', 'C Tanpa Jam']);
        $booking = $book($slot($studio, '2028-02-01', '10:00', '12:00'));
        $slot($studio, '2028-02-01', '13:00', '14:00');
        foreach (['13:30', '15:00', '17:00'] as $start) {
            $slot($class, '2028-02-01', $start, substr($start, 0, 3).'59');
        }
        $cancelled = $book($slot($studio, '2028-01-31', '09:00', '10:00'), 'cancelled');

        $page = $this->get(route('owner.calendar', ['view' => 'week', 'date' => '2028-01-31']))->assertOk();
        $grid = $page->viewData('weekGrid');
        $rows = array_column($grid['rows'], null, 'id');
        $studioDay = $rows[$studio->id]['cells']['2028-02-01'];
        $classDay = $rows[$class->id]['cells']['2028-02-01'];
        $cancelledDay = $rows[$studio->id]['cells']['2028-01-31'];

        $this->assertSame([$studio->id, $class->id], array_keys($rows));
        $this->assertSame([$idle->namalayanan], $grid['idle']);
        $this->assertSame([1, '13.00', 2], [$studioDay['count'], $studioDay['freeLabel'], count($studioDay['items'])]);
        $this->assertSame([0, '3 slot'], [$classDay['count'], $classDay['freeLabel']]);
        // The shown hours run from 10.00 to 18.00, so 10.30 lies a sixteenth along them, and only a session of 90 minutes names its hour.
        $this->assertSame([['10.00', '12.00', '16.00'], 6.25], [array_column($grid['ticks'], 'label'), $grid['now']]);
        $this->assertSame([null, '10'], array_column($studioDay['bars'], 'hour'));
        $this->assertSame(0, $cancelledDay['count']);
        $this->assertSame([route('owner.bookings.panel', $cancelled->id)], array_column($cancelledDay['bookings'], 'url'));
        $page->assertSee($booking->namapelanggan)->assertSee($cancelled->namapelanggan)->assertSee('Tanpa jam minggu ini: C Tanpa Jam');
    }

    public function test_the_day_shows_every_service_and_names_the_ones_without_hours(): void
    {
        [$tenant, $book, $slot] = $this->calendarBusiness('2028-01-31 08:00:00');
        $services = Service::factory()->count(9)->create(['idtenant' => $tenant->id, 'kapasitas' => 1]);
        $bookings = $services->map(fn (Service $service): Booking => $book($slot($service, '2028-01-31', '10:00', '11:00')));
        Service::factory()->create(['idtenant' => $tenant->id, 'namalayanan' => 'Sesi Tanpa Jam']);

        $page = $this->get(route('owner.calendar', ['view' => 'day', 'date' => '2028-01-31']))->assertOk();
        $grid = $page->viewData('dayGrid');

        $this->assertEqualsCanonicalizing($services->pluck('id')->all(), array_column($grid['rows'], 'id'));
        $this->assertSame(['paid' => 9], array_filter($grid['states']));
        $this->assertSame(['Sesi Tanpa Jam'], $grid['idle']);
        $page->assertSee('9 booking di 9 layanan')->assertSee('Sesi Tanpa Jam tanpa jam di hari ini');
        $bookings->each(fn (Booking $booking) => $page->assertSee($booking->namapelanggan));
    }

    public function test_the_unit_view_announces_bookings_that_have_no_unit(): void
    {
        config(['modules.units' => 'released']);
        [$tenant, $book, $slot] = $this->calendarBusiness('2028-01-31 08:00:00');
        $unit = Unit::factory()->create(['idtenant' => $tenant->id, 'name' => 'Ruang A', 'is_active' => true]);
        [$withUnit, $without] = [Service::factory()->create(['idtenant' => $tenant->id]), Service::factory()->create(['idtenant' => $tenant->id])];
        $withUnit->units()->attach($unit->id);
        $book($slot($withUnit, '2028-01-31', '10:00', '11:00'));
        $book($slot($without, '2028-01-31', '10:00', '11:00'));

        $page = $this->get(route('owner.calendar', ['view' => 'day', 'date' => '2028-01-31', 'kolom' => 'unit']))->assertOk()->assertViewHas('unitMode', true);

        $this->assertSame(['Ruang A'], array_column($page->viewData('dayGrid')['rows'], 'name'));
        $this->assertSame(1, $page->viewData('withoutRow'));
        $page->assertSee('1 booking lain tanpa unit, lihat per layanan');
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

        $this->get(route('owner.calendar', ['date' => '2028-03-01']))->assertOk()->assertSee('Libur setiap Rabu')->assertDontSee('Buka slot');
        $this->get(route('owner.calendar', ['date' => '2028-03-06']))->assertOk()
            ->assertDontSee('Belum ada jam buka')
            ->assertSee('Slot di periode ini belum dibuka')->assertSee('Slot baru terbuka sampai Kamis, 20 Januari 2028.');
        $this->get(route('owner.calendar', ['date' => '2027-12-01']))->assertOk()->assertSee('Tidak ada booking di hari itu');
    }

    public function test_a_booking_whose_payment_time_ran_out_leaves_its_hour_free_and_uncounted(): void
    {
        [$tenant, $book, $slot] = $this->calendarBusiness('2028-01-31 08:00:00');
        $service = Service::factory()->create(['idtenant' => $tenant->id, 'kapasitas' => 1]);
        $pay = fn (Booking $booking, CarbonImmutable $until) => $booking->update(['idpayment' => Payment::factory()->create(['idtenant' => $tenant->id, 'status' => 'pending', 'expired_at' => $until])->id]);
        $lapsed = $book($slot($service, '2028-01-31', '10:00', '11:00'), 'pending');
        $held = $book($slot($service, '2028-01-31', '12:00', '13:00'), 'pending');
        $pay($lapsed, CarbonImmutable::now()->subHours(2));
        $pay($held, CarbonImmutable::now()->addMinutes(20));
        $url = fn (array $query = []): string => route('owner.calendar', ['date' => '2028-01-31'] + $query);

        $page = $this->get($url())->assertOk()->assertSee('Waktu bayar habis');
        $day = $page->viewData('days')['2028-01-31'];

        $this->assertSame([1, 1], [$day['booked'], $day['free']]);
        $this->assertSame([[], true], [$day['slots'][0]['bookings'], $day['slots'][0]['walkIn']]);
        $this->assertSame([route('owner.bookings.panel', $lapsed->id)], array_column($day['bookings'], 'url'));
        $this->assertSame(['pending' => 1], $page->viewData('dayGrid')['states']);
        foreach (['pending' => $held, 'lapsed' => $lapsed] as $status => $booking) {
            $this->assertSame([[route('owner.bookings.panel', $booking->id)]], array_map(
                fn (array $slot): array => array_column($slot['bookings'], 'url'), $this->get($url(['status' => $status]))->viewData('days')['2028-01-31']['slots']));
        }
        $this->assertSame(1, $this->get($url(['view' => 'month']))->viewData('monthSummary')['bookings']);
    }

    public function test_a_filter_without_a_result_says_so_and_can_be_removed(): void
    {
        [$tenant, $book, $slot] = $this->calendarBusiness('2028-01-31 08:00:00');
        $service = Service::factory()->create(['idtenant' => $tenant->id, 'kapasitas' => 1]);
        $book($slot($service, '2028-01-31', '10:00', '11:00'));

        foreach (['day', 'week'] as $view) {
            foreach (['cancelled', 'blocked'] as $status) {
                $this->get(route('owner.calendar', ['view' => $view, 'date' => '2028-01-31', 'status' => $status]))->assertOk()
                    ->assertSee('Tidak ada yang cocok dengan filter')->assertDontSee('belum dibuka')
                    ->assertSee('href="'.e(route('owner.calendar', ['view' => $view, 'date' => '2028-01-31'])).'">Hapus filter', false);
            }
        }
        $this->get(route('owner.calendar', ['date' => '2028-01-31', 'status' => 'paid']))->assertSee('Hanya tampil:')->assertSee('Hapus filter');
    }

    public function test_the_unit_view_leads_to_the_services_when_none_of_them_uses_a_unit(): void
    {
        config(['modules.units' => 'released']);
        [$tenant, $book, $slot] = $this->calendarBusiness('2028-01-31 08:00:00');
        $book($slot(Service::factory()->create(['idtenant' => $tenant->id]), '2028-01-31', '10:00', '11:00'));

        $this->get(route('owner.calendar', ['date' => '2028-01-31', 'kolom' => 'unit']))->assertOk()
            ->assertSee('1 booking tidak memakai unit')->assertSee('Lihat per layanan')->assertDontSee('Belum ada jam buka');
    }

    public function test_a_phone_folds_finished_sessions_and_shows_the_places_of_a_class(): void
    {
        [$tenant, $book, $slot] = $this->calendarBusiness('2028-01-31 12:00:00');
        $class = Service::factory()->create(['idtenant' => $tenant->id, 'kapasitas' => 12]);
        $book($slot($class, '2028-01-31', '08:00', '09:00'), 'completed');
        $book($slot($class, '2028-01-31', '09:00', '10:00'));
        $next = $slot($class, '2028-01-31', '14:00', '15:00');
        $book($next);
        $book($next);

        $html = $this->get(route('owner.calendar', ['date' => '2028-01-31']))->assertOk()->getContent();
        $phone = strstr(strstr($html, 'aria-label="Jadwal menurut jam">'), '</ol>'."\n\n", true);

        $this->assertStringContainsString('1 selesai', $phone);
        $this->assertStringContainsString('Belum ditutup', substr($phone, strrpos($phone, 'data-calendar-done') + strpos(strstr($phone, 'data-calendar-done'), '</details></li>')));
        $card = strstr($phone, 'data-calendar-class="'.$next->id.'"');
        $this->assertStringContainsString('2/12 peserta', $card);
        $this->assertStringContainsString(e(route('owner.bookings.create', ['slot' => $next->id, 'layanan' => $class->id, 'tanggal' => '2028-01-31', 'dari' => 'kalender'])), $card);
    }
}
