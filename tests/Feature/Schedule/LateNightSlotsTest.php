<?php

declare(strict_types=1);

namespace Tests\Feature\Schedule;

use App\Actions\Booking\CreateBooking;
use App\Actions\Schedule\GetAvailableSchedules;
use App\Actions\Schedule\OpenAutomaticSlots;
use App\Domain\Booking\StaffRoster;
use App\Models\Booking;
use App\Models\OpeningHour;
use App\Models\OwnerBlockedDate;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Slots that end at 24.00 or run past midnight (BQ-194). The clock is Monday 2026-11-02 08:00 WIB. */
class LateNightSlotsTest extends TestCase
{
    use RefreshDatabase;

    private const FRIDAY = '2026-11-06';

    private const SATURDAY = '2026-11-07';

    private User $owner;

    private Tenant $tenant;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-02 08:00:00', 'Asia/Jakarta'));
        Mail::fake();
        Notification::fake();
        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id, 'slot_open_days_ahead' => null, 'booking_max_days_ahead' => null]);
        $this->service = Service::factory()->create(['idtenant' => $this->tenant->id, 'durasi' => 60, 'harga' => 0, 'is_active' => true, 'auto_open_slots' => true]);
        $this->actingAs($this->owner);
    }

    /** @return array<string, array{string}> */
    public static function midnightInputs(): array
    {
        return ['colon' => ['24:00'], 'dot' => ['24.00'], 'zero' => ['00:00']];
    }

    #[DataProvider('midnightInputs')]
    public function test_bulk_opening_sells_the_last_hour_before_midnight(string $midnight): void
    {
        $this->bulk('22:00', $midnight)->assertSessionHasNoErrors();

        $this->assertSame(['2026-11-06 22:00-22:59', '2026-11-06 23:00-23:59'], $this->slots());
    }

    public function test_a_shift_past_midnight_stores_each_slot_on_its_start_date_once(): void
    {
        $this->postJson(route('owner.schedule.bulk-preview'), $this->payload('18.00', '02.00'))->assertOk()->assertJson(['to_create' => 8, 'already_exist' => 0]);
        $this->bulk('18:00', '02:00')->assertSessionHasNoErrors();
        $this->bulk('18:00', '02:00');

        $slots = $this->slots();
        $this->assertCount(8, $slots);
        $this->assertSame(['2026-11-06 23:00-23:59', '2026-11-07 00:00-00:59', '2026-11-07 01:00-01:59'], array_slice($slots, 5));
        $this->postJson(route('owner.schedule.bulk-preview'), $this->payload('18:00', '02:00'))->assertJson(['to_create' => 0, 'already_exist' => 8]);
    }

    public function test_a_closed_date_opens_nothing_from_its_shift_nor_from_the_tail_of_the_day_before(): void
    {
        $this->close(self::SATURDAY);
        $this->bulk('22:00', '02:00');
        $this->assertSame(['2026-11-06 22:00-22:59', '2026-11-06 23:00-23:59'], $this->slots());

        Schedule::withoutGlobalScopes()->delete();
        OwnerBlockedDate::withoutGlobalScopes()->delete();
        $this->close(self::FRIDAY);
        $this->bulk('22:00', '02:00');
        $this->assertSame([], $this->slots());
    }

    public function test_the_days_ahead_limit_also_stops_the_tail(): void
    {
        $this->tenant->update(['slot_open_days_ahead' => 4]);

        $this->bulk('23:00', '01:00')->assertSessionHasNoErrors();

        $this->assertSame(['2026-11-06 23:00-23:59'], $this->slots());
    }

    public function test_a_slot_that_crosses_midnight_blocks_overlaps_on_both_dates(): void
    {
        $this->bulk('22:30', '00:30', 120);
        $this->assertSame(['2026-11-06 22:30-00:29'], $this->slots());

        $this->bulk('23:00', '24:00');
        $this->bulk('00:00', '02:00', 60, self::SATURDAY);

        $this->assertSame(['2026-11-06 22:30-00:29', '2026-11-07 01:00-01:59'], $this->slots());
    }

    public function test_automatic_opening_covers_midnight_and_the_tail_and_adds_nothing_twice(): void
    {
        $this->hours(5, '22:00:00', '24:00:00');
        $this->hours(6, '23:00:00', '01:00:00');
        $this->tenant->update(['slot_open_days_ahead' => 6]);

        $this->assertSame(4, app(OpenAutomaticSlots::class)->execute($this->tenant->fresh()));
        $this->assertSame(0, app(OpenAutomaticSlots::class)->execute($this->tenant->fresh()));
        $this->assertSame(['2026-11-06 22:00-22:59', '2026-11-06 23:00-23:59', '2026-11-07 23:00-23:59', '2026-11-08 00:00-00:59'], $this->slots());
    }

    public function test_automatic_opening_adds_the_part_of_todays_shift_that_falls_on_tomorrow(): void
    {
        $this->hours(1, '22:00:00', '02:00:00');
        $this->tenant->update(['slot_open_days_ahead' => 1]);

        app(OpenAutomaticSlots::class)->execute($this->tenant->fresh());

        $this->assertSame(['2026-11-03 00:00-00:59', '2026-11-03 01:00-01:59'], $this->slots());
    }

    public function test_opening_hours_store_midnight_and_refuse_equal_times_and_overlapping_tails(): void
    {
        $this->saveHours([5 => [['18:00', '00:00']], 6 => [['18:00', '02:00']], 7 => [['02:00', '24:00']]])->assertOk();
        $this->assertSame(['24:00:00', '02:00:00', '24:00:00'], OpeningHour::withoutGlobalScopes()->orderBy('day_of_week')->pluck('closes_at')->all());

        $this->saveHours([5 => [['18:00', '18:00']]])->assertUnprocessable()->assertJsonValidationErrors('days.5');
        $this->saveHours([5 => [['18:00', '02:00']], 6 => [['01:00', '05:00']]])->assertUnprocessable()->assertJsonValidationErrors('days.6');
        $this->saveHours([7 => [['18:00', '02:00']], 1 => [['01:00', '05:00']]])->assertUnprocessable()->assertJsonValidationErrors('days.1');
        $this->saveHours([5 => [['18:00', '24:30']]])->assertUnprocessable();
        $this->assertSame(3, OpeningHour::withoutGlobalScopes()->count());
    }

    public function test_bulk_opening_refuses_equal_and_impossible_times(): void
    {
        foreach ([['18:00', '18:00'], ['00:00', '00:00'], ['18:00', '24:30'], ['24:00', '02:00']] as [$start, $end]) {
            $this->bulk($start, $end)->assertSessionHasErrors();
        }

        $this->assertSame([], $this->slots());
    }

    public function test_a_customer_books_the_last_slot_of_the_day_and_sees_slots_after_midnight_on_their_own_date(): void
    {
        $this->bulk('23:00', '01:00');
        app(TenantContext::class)->setTenantId((int) $this->tenant->id);
        $listing = app(GetAvailableSchedules::class);

        $this->assertSame(['23:00 – 00:00'], array_column($listing->getTimeSlots($this->tenant->fresh(), $this->service, self::FRIDAY), 'label'));
        $this->assertSame(['00:00 – 01:00'], array_column($listing->getTimeSlots($this->tenant->fresh(), $this->service, self::SATURDAY), 'label'));

        $slot = Schedule::withoutGlobalScopes()->where('jam_mulai', '23:00:00')->sole();
        $result = app(CreateBooking::class)->execute($this->tenant->fresh(), $this->service, self::FRIDAY, ['23:00'], [$slot->id],
            ['namapelanggan' => 'Rani', 'nomorhp' => '081234567890', 'email' => 'rani@example.com', 'catatan' => null]);

        $this->assertArrayNotHasKey('error', $result);
        $this->assertSame((int) $slot->id, (int) Booking::withoutGlobalScopes()->sole()->idschedule);
    }

    public function test_the_calendar_and_slot_page_show_late_slots(): void
    {
        $this->bulk('23:00', '01:00');

        $this->get(route('owner.calendar', ['date' => self::FRIDAY]))->assertOk()->assertSee('23:00 – 00:00');
        $this->get(route('owner.calendar', ['date' => self::SATURDAY]))->assertOk()->assertSee('00:00 – 01:00');
        $this->get(route('owner.schedule', ['tab' => 'slots']))->assertOk()->assertSee('Isi 24.00 untuk tengah malam');
    }

    public function test_the_price_simulator_follows_the_hours_that_fall_on_the_date(): void
    {
        $this->hours(5, '22:00:00', '02:00:00');

        $times = fn (string $date): array => array_column($this->getJson(route('owner.schedule.price-simulator', ['idlayanan' => $this->service->id, 'tanggal' => $date]))->assertOk()->json('hours'), 'time');

        $this->assertSame(['22:00', '23:00'], $times(self::FRIDAY));
        $this->assertSame(['00:00', '01:00'], $times(self::SATURDAY));
    }

    public function test_staff_are_at_work_until_midnight_and_after_it(): void
    {
        $hours = ['5' => ['start' => '18:00', 'end' => '02:00'], '7' => ['start' => '18:00', 'end' => '24:00']];

        $this->assertTrue(StaffRoster::worksAt($hours, self::FRIDAY, '23:30:00', '00:29:00'));
        $this->assertTrue(StaffRoster::worksAt($hours, self::SATURDAY, '01:00:00', '01:59:00'));
        $this->assertFalse(StaffRoster::worksAt($hours, self::SATURDAY, '02:00:00', '02:59:00'));
        $this->assertFalse(StaffRoster::worksAt($hours, self::SATURDAY, '18:00:00', '18:59:00'));
        $this->assertTrue(StaffRoster::worksAt($hours, '2026-11-08', '23:00:00', '23:59:00'));
        $this->assertFalse(StaffRoster::worksAt($hours, '2026-11-09', '00:00:00', '00:59:00'));
    }

    private function bulk(string $start, string $end, int $interval = 60, string $date = self::FRIDAY): TestResponse
    {
        return $this->post(route('owner.schedule.bulk-store'), $this->payload($start, $end, $interval, $date));
    }

    /** @return array<string, mixed> */
    private function payload(string $start, string $end, int $interval = 60, string $date = self::FRIDAY): array
    {
        return ['jenisslot' => 'harian', 'idlayanan' => $this->service->id, 'tanggal' => $date, 'jammulai' => $start, 'jamselesai' => $end, 'intervalslot' => $interval];
    }

    /** @param array<int, list<array{string, string}>> $days */
    private function saveHours(array $days): TestResponse
    {
        return $this->putJson(route('owner.schedule.opening-hours'), ['days' => array_map(
            fn (array $intervals): array => array_map(fn (array $times): array => ['opens_at' => $times[0], 'closes_at' => $times[1]], $intervals), $days,
        )]);
    }

    private function hours(int $weekday, string $opens, string $closes): void
    {
        OpeningHour::create(['idtenant' => $this->tenant->id, 'day_of_week' => $weekday, 'opens_at' => $opens, 'closes_at' => $closes]);
    }

    private function close(string $date): void
    {
        OwnerBlockedDate::withoutGlobalScopes()->create(['idtenant' => $this->tenant->id, 'tanggal' => $date, 'alasan' => 'Libur']);
    }

    /** @return list<string> */
    private function slots(): array
    {
        return Schedule::withoutGlobalScopes()->orderBy('tanggal')->orderBy('jam_mulai')->get()
            ->map(fn (Schedule $slot): string => Carbon::parse($slot->tanggal)->toDateString().' '.substr($slot->jam_mulai, 0, 5).'-'.substr($slot->jam_selesai, 0, 5))->all();
    }
}
