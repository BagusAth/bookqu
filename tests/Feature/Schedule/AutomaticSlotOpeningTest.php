<?php

namespace Tests\Feature\Schedule;

use App\Actions\Schedule\BulkCreateSchedules;
use App\Actions\Schedule\OpenAutomaticSlots;
use App\Models\OpeningHour;
use App\Models\OwnerBlockedDate;
use App\Models\Plan;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

/** BQ-162 batch 4: automatic slot opening from opening hours (FR-SCHEDULE-015, D-026). */
class AutomaticSlotOpeningTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Tenant $tenant;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        // Tuesday; the next 30 days hold four Mondays: 23 and 30 Nov, 7 and 14 Dec.
        $this->travelTo(Carbon::parse('2026-11-17 22:00:00', 'Asia/Jakarta'));
        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id, 'slot_open_days_ahead' => null, 'booking_max_days_ahead' => null]);
        $this->activePlan(now()->addMonths(2));
        $this->service = Service::factory()->create(['idtenant' => $this->tenant->id, 'durasi' => 60, 'is_active' => true, 'auto_open_slots' => true]);
        // Monday 09:00–12:00 and 13:00–15:00: a lunch break between the two intervals.
        OpeningHour::create(['idtenant' => $this->tenant->id, 'day_of_week' => 1, 'opens_at' => '09:00:00', 'closes_at' => '12:00:00']);
        OpeningHour::create(['idtenant' => $this->tenant->id, 'day_of_week' => 1, 'opens_at' => '13:00:00', 'closes_at' => '15:00:00']);
    }

    public function test_it_opens_slots_from_opening_hours_for_thirty_days_and_skips_the_break(): void
    {
        $created = app(OpenAutomaticSlots::class)->execute($this->tenant);

        $this->assertSame(20, $created);
        $starts = Schedule::withoutGlobalScopes()->where('idlayanan', $this->service->id)->whereDate('tanggal', '2026-11-23')->orderBy('jam_mulai')->pluck('jam_mulai')->all();
        $this->assertSame(['09:00:00', '10:00:00', '11:00:00', '13:00:00', '14:00:00'], $starts);
        $this->assertSame(0, Schedule::withoutGlobalScopes()->whereDate('tanggal', '>', '2026-12-17')->count());
    }

    public function test_saving_hours_preserves_mixed_service_preferences_by_default(): void
    {
        $disabled = Service::factory()->create(['idtenant' => $this->tenant->id, 'is_active' => true, 'auto_open_slots' => false]);

        $this->actingAs($this->owner)->putJson(route('owner.schedule.opening-hours'), [
            'days' => [1 => [['opens_at' => '10:00', 'closes_at' => '12:00']]],
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('services', ['id' => $this->service->id, 'auto_open_slots' => true]);
        $this->assertDatabaseHas('services', ['id' => $disabled->id, 'auto_open_slots' => false]);
    }

    public function test_saving_hours_opens_the_slots_at_once_and_says_how_many(): void
    {
        $other = Tenant::factory()->create();
        $otherService = Service::factory()->create(['idtenant' => $other->id, 'durasi' => 60, 'auto_open_slots' => true]);
        OpeningHour::create(['idtenant' => $other->id, 'day_of_week' => 1, 'opens_at' => '09:00:00', 'closes_at' => '12:00:00']);
        $days = ['days' => [2 => [['opens_at' => '10:00', 'closes_at' => '12:00']]]];

        // Tuesday today at 22.00; the next 30 days hold four Tuesdays, today not included.
        $this->actingAs($this->owner)->putJson(route('owner.schedule.opening-hours'), $days)
            ->assertOk()->assertSessionHas('sukses', 'Jam buka disimpan. 8 slot dibuka mulai besok.');

        $slots = Schedule::withoutGlobalScopes()->where('idlayanan', $this->service->id)->get();
        $this->assertCount(8, $slots);
        $this->assertSame('2026-11-24', $slots->min('tanggal')->toDateString());
        $this->assertSame(0, Schedule::withoutGlobalScopes()->where('idlayanan', $otherService->id)->count());

        $this->putJson(route('owner.schedule.opening-hours'), $days)->assertSessionHas('sukses', 'Jam buka disimpan.');
        $this->artisan('slots:open-automatic')->assertSuccessful();
        $this->assertSame(8, Schedule::withoutGlobalScopes()->where('idlayanan', $this->service->id)->count());
    }

    public function test_switching_automatic_opening_off_while_saving_hours_opens_nothing(): void
    {
        $this->actingAs($this->owner)->putJson(route('owner.schedule.opening-hours'), [
            'days' => [1 => [['opens_at' => '10:00', 'closes_at' => '12:00']]], 'auto_open_slots' => false,
        ])->assertOk()->assertSessionHas('sukses', 'Jam buka disimpan.');

        $this->assertSame(0, Schedule::withoutGlobalScopes()->count());
    }

    public function test_hours_stay_saved_when_opening_the_slots_fails(): void
    {
        $this->mock(BulkCreateSchedules::class)->shouldReceive('openDays')->andThrow(new RuntimeException('database is gone'));

        $this->actingAs($this->owner)->putJson(route('owner.schedule.opening-hours'), [
            'days' => [3 => [['opens_at' => '10:00', 'closes_at' => '12:00']]],
        ])->assertOk()->assertSessionHas('sukses', 'Jam buka disimpan. Slot otomatis belum bisa dibuka sekarang dan dicoba lagi malam ini.');

        $this->assertDatabaseHas('opening_hours', ['idtenant' => $this->tenant->id, 'day_of_week' => 3]);
    }

    public function test_opening_a_month_for_many_services_needs_few_queries(): void
    {
        Service::factory()->count(4)->create(['idtenant' => $this->tenant->id, 'durasi' => 30, 'is_active' => true, 'auto_open_slots' => true]);
        foreach (range(2, 7) as $day) {
            OpeningHour::create(['idtenant' => $this->tenant->id, 'day_of_week' => $day, 'opens_at' => '08:00:00', 'closes_at' => '20:00:00']);
        }
        DB::enableQueryLog();

        $created = app(OpenAutomaticSlots::class)->execute($this->tenant);

        $this->assertGreaterThan(2000, $created);
        $this->assertLessThan(50, count(DB::getQueryLog()));
    }

    public function test_running_twice_creates_nothing_new_and_keeps_closed_slots_and_dates(): void
    {
        // Created through the model: SQLite stores the date with a time part, MySQL does not.
        OwnerBlockedDate::withoutGlobalScopes()->create(['idtenant' => $this->tenant->id, 'tanggal' => '2026-11-23', 'alasan' => 'Libur']);
        $closed = Schedule::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'tanggal' => '2026-11-30',
            'jam_mulai' => '09:00:00', 'jam_selesai' => '09:59:00', 'status' => 'tidak_tersedia',
        ]);

        $first = app(OpenAutomaticSlots::class)->execute($this->tenant);
        $second = app(OpenAutomaticSlots::class)->execute($this->tenant);

        $this->assertSame(14, $first);
        $this->assertSame(0, $second);
        $this->assertSame(0, Schedule::withoutGlobalScopes()->whereDate('tanggal', '2026-11-23')->count());
        $this->assertSame('tidak_tersedia', $closed->fresh()->status);
        $this->assertSame(1, Schedule::withoutGlobalScopes()->whereDate('tanggal', '2026-11-30')->where('jam_mulai', '09:00:00')->count());
    }

    public function test_it_respects_the_days_ahead_limit_switched_off_services_and_continues_on_basic(): void
    {
        $this->tenant->update(['slot_open_days_ahead' => 7]);
        Service::factory()->create(['idtenant' => $this->tenant->id, 'durasi' => 60, 'is_active' => true, 'auto_open_slots' => false]);

        $this->assertSame(5, app(OpenAutomaticSlots::class)->execute($this->tenant->fresh()));

        Schedule::withoutGlobalScopes()->delete();
        $this->activePlan(now()->subDay());
        $this->assertSame(5, app(OpenAutomaticSlots::class)->execute($this->tenant->fresh()), 'Basic keeps opening slots.');
    }

    public function test_the_nightly_command_opens_slots_only_for_tenants_that_switched_it_on(): void
    {
        $other = Tenant::factory()->create();
        $otherService = Service::factory()->create(['idtenant' => $other->id, 'durasi' => 60, 'auto_open_slots' => false]);
        OpeningHour::create(['idtenant' => $other->id, 'day_of_week' => 1, 'opens_at' => '09:00:00', 'closes_at' => '12:00:00']);

        $this->artisan('slots:open-automatic')->assertSuccessful();

        $this->assertSame(20, Schedule::withoutGlobalScopes()->where('idlayanan', $this->service->id)->count());
        $this->assertSame(0, Schedule::withoutGlobalScopes()->where('idlayanan', $otherService->id)->count());
    }

    public function test_the_first_opening_hours_suggest_automatic_slots_and_later_the_saved_choice_shows(): void
    {
        $this->service->update(['auto_open_slots' => false]);
        $chosen = fn (): string => (string) preg_replace('/\s+/', ' ', $this->actingAs($this->tenant->user)->get(route('owner.schedule', ['tab' => 'hours']))->assertOk()->getContent());
        $input = fn (string $value): string => '/<input(?=[^>]*name="auto_open_slots")(?=[^>]*value="'.$value.'")(?=[^>]*\schecked)[^>]*>/';

        // Hours were saved before with automatic opening off: that choice stays
        $this->assertMatchesRegularExpression($input('0'), $chosen());

        OpeningHour::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->delete();
        $this->assertMatchesRegularExpression($input('1'), $chosen());
        $this->assertDoesNotMatchRegularExpression($input('0'), $chosen());
    }

    public function test_the_service_form_saves_the_switch(): void
    {
        $service = Service::factory()->create(['idtenant' => $this->tenant->id, 'auto_open_slots' => false]);

        $this->actingAs($this->owner)->put(route('owner.services.update', $service->id), [
            'namalayanan' => $service->namalayanan, 'harga' => 100000, 'satuan_harga' => 'sesi', 'durasi' => 60,
            'satuan_durasi' => 'menit', 'is_active' => 1, 'auto_open_slots' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertTrue($service->fresh()->auto_open_slots);
    }

    public function test_switching_it_on_for_a_service_opens_the_slots_of_that_service_only(): void
    {
        $service = Service::factory()->create(['idtenant' => $this->tenant->id, 'auto_open_slots' => false, 'is_active' => true]);
        $form = ['namalayanan' => 'Potong rambut', 'harga' => 100000, 'satuan_harga' => 'sesi', 'durasi' => 60, 'satuan_durasi' => 'menit', 'is_active' => 1, 'auto_open_slots' => 1];

        $this->actingAs($this->owner)->put(route('owner.services.update', $service->id), $form)
            ->assertSessionHas('sukses', 'Layanan "Potong rambut" diperbarui. 20 slot dibuka mulai besok.');
        $this->assertSame([$service->id], Schedule::withoutGlobalScopes()->distinct()->pluck('idlayanan')->all());

        // Saving again without touching the switch leaves slots the owner deleted in the meantime alone.
        Schedule::withoutGlobalScopes()->where('idlayanan', $service->id)->delete();
        $this->put(route('owner.services.update', $service->id), ['harga' => 120000] + $form)->assertSessionHas('sukses', 'Layanan "Potong rambut" diperbarui.');
        $this->assertSame(0, Schedule::withoutGlobalScopes()->count());
    }

    public function test_a_new_service_with_the_switch_on_opens_its_slots(): void
    {
        $this->actingAs($this->owner)->post(route('owner.services.store'), [
            'namalayanan' => 'Foto keluarga', 'harga' => 100000, 'satuan_harga' => 'sesi', 'durasi' => 60, 'satuan_durasi' => 'menit', 'is_active' => 1, 'auto_open_slots' => 1,
        ])->assertSessionHas('sukses', 'Layanan "Foto keluarga" ditambahkan. 20 slot dibuka mulai besok.');

        $this->assertSame(20, Schedule::withoutGlobalScopes()->count());
    }

    private function activePlan(Carbon $endsAt): void
    {
        Subscription::query()->delete();
        $plan = Plan::updateOrCreate(['namapaket' => 'pro'], ['hargabulanan' => 499000, 'maxlayanan' => 0, 'maxbooking' => 0, 'isunlimited' => true]);
        Subscription::create(['idtenant' => $this->tenant->id, 'idplan' => $plan->id, 'status' => 'active', 'langganan_mulai' => now()->subMonth(), 'langganan_berakhir' => $endsAt]);
    }
}
