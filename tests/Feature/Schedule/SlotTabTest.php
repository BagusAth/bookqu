<?php

declare(strict_types=1);

namespace Tests\Feature\Schedule;

use App\Actions\Schedule\GetSlotMatrix;
use App\Actions\Subscription\CreateTrialSubscription;
use App\Models\Booking;
use App\Models\OwnerBlockedDate;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Slot tab of Jam Buka & Harga (owner-portal §8.8): all services side by side, and the board of one service.
 * The clock is Monday 2026-11-02 12:00 WIB; 2026-11-07 is a Saturday.
 */
final class SlotTabTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-02 12:00:00', 'Asia/Jakarta'));
        $this->tenant = Tenant::factory()->create(['weekend_price_type' => 'multiplier', 'weekend_price_value' => 1.5]);
        app(CreateTrialSubscription::class)->execute($this->tenant);
    }

    public function test_figures_count_only_slots_that_are_held_or_can_still_be_booked(): void
    {
        $studio = $this->service('Studio');
        $this->booking($this->slot($studio, '2026-11-02', '09:00'), 'paid');
        $this->booking($this->slot($studio, '2026-11-03', '09:00'), 'cancelled');
        $this->slot($studio, '2026-11-02', '11:00');
        $this->slot($studio, '2026-11-02', '15:00');
        $this->slot($studio, '2026-11-04', '10:00', ['status' => 'tidak_tersedia']);
        OwnerBlockedDate::create(['idtenant' => $this->tenant->id, 'tanggal' => '2026-11-05', 'alasan' => 'Libur']);
        $this->slot($studio, '2026-11-05', '10:00');
        $this->service('Belum dibuka');

        $matrix = $this->matrix();

        $this->assertSame([1, 2, 1], [$matrix['filled'], $matrix['free'], $matrix['empty']]);
        $this->assertSame([['booked', 'past', 'open'], ['open'], ['closed'], ['blocked']], array_map(
            fn (array $slots): array => array_column($slots, 'state'), array_values($matrix['rows'][1]['cells']),
        ));
    }

    public function test_service_without_slots_comes_first_and_names_its_next_free_day(): void
    {
        $this->slot($this->service('Aula'), '2026-11-03', '10:00');
        $later = $this->service('Webinar');
        $this->slot($later, '2026-11-12', '10:00');

        $matrix = $this->matrix();

        $this->assertSame(['Webinar', 'Aula'], array_column($matrix['rows'], 'name'));
        $this->assertSame([true, false], array_column($matrix['rows'], 'empty'));
        $this->assertSame('kosong lagi mulai 12 Nov', $matrix['rows'][0]['runway']);
        $this->assertSame(0, $this->matrix(['mulai' => '2026-10-01'])['empty']);
    }

    public function test_slot_whose_unit_is_in_use_is_not_counted_as_free(): void
    {
        $first = $this->service('Studio A');
        $second = $this->service('Studio B');
        $unit = Unit::factory()->create(['idtenant' => $this->tenant->id, 'is_active' => true]);
        $first->units()->attach($unit);
        $second->units()->attach($unit);
        $this->booking($this->slot($first, '2026-11-03', '10:00'), 'paid');
        $shared = $this->slot($second, '2026-11-03', '10:00');

        $matrix = $this->matrix();

        $this->assertSame([1, 0], [$matrix['filled'], $matrix['free']]);
        $slot = $this->board($second)['slots'][$shared->id];
        $this->assertSame(['blocked', 'Unit sedang dipakai', false, true], [$slot['state'], $slot['dock']['reason'], $slot['dock']['walkIn'], $slot['dock']['edit']]);
    }

    public function test_shared_slot_with_room_left_shows_its_participants_and_still_takes_a_booking(): void
    {
        $class = $this->service('Kelas', ['kapasitas' => 5]);
        $slot = $this->slot($class, '2026-11-03', '10:00');
        $this->booking($slot, 'paid', 2);

        $shown = $this->board($class)['slots'][$slot->id];

        $this->assertSame(['booked', '2/5', true], [$shown['state'], $shown['capacity'], $shown['dock']['walkIn']]);
    }

    public function test_only_a_price_that_differs_from_the_rules_is_marked_as_special(): void
    {
        $studio = $this->service('Studio', ['harga' => 100000]);
        $weekday = $this->slot($studio, '2026-11-03', '10:00', ['harga_override' => 100000]);
        $saturday = $this->slot($studio, '2026-11-07', '10:00', ['harga_override' => 100000]);

        $slots = $this->board($studio)['slots'];

        $this->assertFalse($slots[$weekday->id]['special']);
        $this->assertTrue($slots[$saturday->id]['special']);
        $this->assertSame('Rp100.000', $slots[$saturday->id]['price']);
    }

    public function test_choosing_a_service_and_a_week_is_kept_in_the_address(): void
    {
        $this->service('Aula');
        $studio = $this->service('Studio');
        $this->slot($studio, '2026-11-12', '10:00');

        $board = $this->board($studio, ['mulai' => '2026-11-09']);

        $this->assertSame([$studio->id, '2026-11-09', '2026-11-02', 1], [$board['serviceId'], $board['from'], $board['previous'], $board['total']]);
    }

    public function test_another_business_never_shows_up(): void
    {
        $this->slot($this->service('Studio'), '2026-11-03', '10:00');
        $other = Tenant::factory()->create();
        $foreign = Service::factory()->create(['idtenant' => $other->id, 'namalayanan' => 'Layanan Usaha Lain', 'is_active' => true]);
        $this->slot($foreign, '2026-11-03', '10:00');
        $this->service('Aula');

        $page = $this->actingAs($this->tenant->user)->get(route('owner.schedule', ['tab' => 'slots', 'layanan' => $foreign->id]))->assertOk()->assertDontSee('Layanan Usaha Lain');

        $this->assertNull($page->viewData('board'));
        $this->assertSame(1, $page->viewData('matrix')['free']);
    }

    public function test_kasir_cannot_open_the_slot_tab(): void
    {
        $cashier = User::factory()->create(['role' => 'owner']);
        TenantMember::create(['idtenant' => $this->tenant->id, 'iduser' => $cashier->id, 'role' => 'kasir', 'accepted_at' => now()]);

        $this->actingAs($cashier)->get(route('owner.schedule', ['tab' => 'slots']))->assertForbidden();
    }

    public function test_many_services_come_in_pages_without_more_queries(): void
    {
        $this->slot($this->service('Awal'), '2026-11-03', '10:00');
        $this->service('Kedua');
        $few = $this->countQueries();

        foreach (range(1, GetSlotMatrix::SERVICES_PER_PAGE + 3) as $number) {
            $this->booking($this->slot($this->service('Layanan '.$number), '2026-11-04', '10:00'), 'paid');
        }

        $this->assertSame($few, $this->countQueries());
        $matrix = $this->matrix();
        $this->assertCount(GetSlotMatrix::SERVICES_PER_PAGE, $matrix['rows']);
        $this->assertSame(GetSlotMatrix::SERVICES_PER_PAGE + 3, $matrix['filled']);
        $this->assertCount(5, $this->matrix(['halaman' => 2])['rows']);
    }

    private function countQueries(): int
    {
        $this->actingAs($this->tenant->user)->get(route('owner.schedule', ['tab' => 'slots']));
        DB::enableQueryLog();
        $this->get(route('owner.schedule', ['tab' => 'slots']))->assertOk();
        $count = count(DB::getQueryLog());
        DB::flushQueryLog();
        DB::disableQueryLog();

        return $count;
    }

    /** @return array<string, mixed> */
    private function matrix(array $query = []): array
    {
        return $this->actingAs($this->tenant->user)->get(route('owner.schedule', ['tab' => 'slots'] + $query))->assertOk()->viewData('matrix');
    }

    /** @return array<string, mixed> */
    private function board(Service $service, array $query = []): array
    {
        return $this->actingAs($this->tenant->user)->get(route('owner.schedule', ['tab' => 'slots', 'layanan' => $service->id] + $query))->assertOk()->viewData('board');
    }

    private function service(string $name, array $attributes = []): Service
    {
        return Service::factory()->create($attributes + ['idtenant' => $this->tenant->id, 'namalayanan' => $name, 'is_active' => true, 'durasi' => 60, 'kapasitas' => 1]);
    }

    private function slot(Service $service, string $date, string $start, array $attributes = []): Schedule
    {
        return Schedule::factory()->create($attributes + [
            'idtenant' => $service->idtenant, 'idlayanan' => $service->id, 'tanggal' => $date, 'jam_mulai' => $start.':00',
            'jam_selesai' => Carbon::parse($start)->addHour()->format('H:i:s'), 'harga_override' => null, 'status' => 'tersedia',
        ]);
    }

    private function booking(Schedule $slot, string $status, int $participants = 1): Booking
    {
        $payment = Payment::factory()->create(['idtenant' => $this->tenant->id, 'tipe' => 'booking', 'status' => 'sukses']);

        return Booking::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $slot->idlayanan, 'idschedule' => $slot->id, 'idpayment' => $payment->id,
            'tanggalbooking' => $slot->tanggal, 'jam' => $slot->jam_mulai, 'status' => $status, 'peserta' => $participants,
        ]);
    }
}
