<?php

namespace Tests\Feature\Owner;

use App\Actions\Booking\CompleteBookings;
use App\Domain\Integrations\BookingIntegrationEvent;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\BookingStatusChangedOwnerNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

/** BQ-171 T5-16: one outcome for a run of hours booked in one payment (INV-BOOK-08). */
class RunOutcomeTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    private const DATE = '2026-11-17';

    private User $owner;

    private Tenant $tenant;

    private Service $service;

    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse(self::DATE.' 20:00:00', 'Asia/Jakarta'));
        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id]);
        $this->tenant->forceFill(['auto_completion_started_at' => now()->startOfDay()])->save();
        $this->service = Service::factory()->create(['idtenant' => $this->tenant->id]);
        $this->givePlan($this->tenant);
        $this->payment = Payment::factory()->create(['idtenant' => $this->tenant->id, 'tipe' => 'booking', 'status' => 'sukses', 'jumlah' => 300000]);
    }

    #[TestWith(['completed'])]
    #[TestWith(['no_show'])]
    public function test_marking_one_hour_marks_the_whole_run_with_a_log_and_an_event_per_hour(string $status): void
    {
        $run = $this->hours('09:00', '10:00', '11:00');
        Event::fake([BookingIntegrationEvent::class]);

        $this->mark($run[1], $status)->assertSessionHasNoErrors();

        $this->assertStatuses([$status, $status, $status], $run);
        foreach ($run as $booking) {
            $this->assertSame(1, BookingLog::where('booking_id', $booking->id)->where('event', $status)->count());
            Event::assertDispatched(BookingIntegrationEvent::class, fn (BookingIntegrationEvent $event): bool => $event->bookingId === $booking->id && $event->name === 'booking.'.$status);
        }
        Event::assertDispatchedTimes(BookingIntegrationEvent::class, 3);
        $this->assertSame('sukses', $this->payment->fresh()->status);
        $text = $status === 'completed' ? 'Status booking diperbarui.' : 'Pelanggan tidak datang.';
        $history = $this->actingAs($this->owner)->getJson(route('owner.bookings.panel', $run[0]->id))->assertOk()->collect('history');
        $this->assertCount(1, $history->where('text', $text), $history->toJson());
    }

    #[TestWith(['completed'])]
    #[TestWith(['no_show'])]
    public function test_another_date_and_a_session_after_a_gap_keep_their_status(string $status): void
    {
        $run = $this->hours('09:00', '10:00');
        $afterGap = $this->hour('12:00');
        $dayBefore = $this->hour('11:00', '2026-11-16');

        $this->mark($run[0], $status)->assertSessionHasNoErrors();

        $this->assertStatuses([$status, $status, 'paid', 'paid'], [...$run, $afterGap, $dayBefore]);
    }

    #[TestWith(['completed', 'cancelled'])]
    #[TestWith(['completed', 'no_show'])]
    #[TestWith(['no_show', 'cancelled'])]
    #[TestWith(['no_show', 'completed'])]
    public function test_a_sibling_in_a_final_state_is_left_alone_and_does_not_block_the_others(string $status, string $final): void
    {
        $run = $this->hours('09:00', '10:00', '11:00');
        $run[1]->update(['status' => $final]);

        $this->mark($run[0], $status)->assertSessionHasNoErrors();

        $this->assertStatuses([$status, $final, $status], $run);
    }

    public function test_an_hour_that_has_not_started_is_not_completed_along(): void
    {
        $this->travelTo(Carbon::parse(self::DATE.' 10:15:00', 'Asia/Jakarta'));
        $run = $this->hours('09:00', '10:00', '11:00');

        $this->mark($run[0], 'completed')->assertSessionHasNoErrors();
        $this->assertStatuses(['completed', 'completed', 'paid'], $run);

        $this->travelTo(Carbon::parse(self::DATE.' 11:15:00', 'Asia/Jakarta'));
        $this->mark($run[2], 'completed')->assertSessionHasNoErrors();
        $this->assertStatuses(['completed', 'completed', 'completed'], $run);
    }

    public function test_no_show_waits_until_the_last_hour_of_the_run_has_ended(): void
    {
        $run = $this->hours('09:00', '10:00');
        $this->hour('19:30');
        $this->travelTo(Carbon::parse(self::DATE.' 10:15:00', 'Asia/Jakarta'));

        $this->mark($run[0], 'no_show')->assertSessionHasErrors('error');
        $this->assertStatuses(['paid', 'paid'], $run);

        $this->travelTo(Carbon::parse(self::DATE.' 11:00:00', 'Asia/Jakarta'));
        $this->assertStringContainsString('ikut ditandai tidak datang', $this->confirmation($run[0], 'Tidak datang'));
        $this->mark($run[0], 'no_show')->assertSessionHasNoErrors();
        $this->assertStatuses(['no_show', 'no_show'], $run);
    }

    public function test_the_panel_announces_the_other_hours_only_when_they_change_too(): void
    {
        $run = $this->hours('09:00', '10:00');
        $alone = $this->hour('12:00');

        $this->assertStringContainsString('ikut ditandai selesai', $this->confirmation($run[0], 'Tandai selesai'));
        $this->assertStringNotContainsString('ikut ditandai', $this->confirmation($alone, 'Tandai selesai'));
    }

    public function test_bookings_of_another_tenant_never_follow(): void
    {
        $own = $this->hour('09:00');
        $otherTenant = Tenant::factory()->create();
        $otherService = Service::factory()->create(['idtenant' => $otherTenant->id]);
        $foreign = $this->hour('10:00', tenant: $otherTenant, service: $otherService);
        $this->assertSame($own->idpayment, $foreign->idpayment);

        $this->mark($own, 'completed')->assertSessionHasNoErrors();
        $this->mark($foreign, 'completed')->assertNotFound();

        $this->assertSame('completed', $own->fresh()->status);
        $this->assertSame('paid', DB::table('bookings')->where('id', $foreign->id)->value('status'));
    }

    public function test_the_owner_gets_one_notification_and_a_repeat_changes_nothing(): void
    {
        Notification::fake();
        $run = $this->hours('09:00', '10:00', '11:00');

        $this->mark($run[0], 'completed')->assertSessionHasNoErrors();
        $this->mark($run[0], 'completed')->assertSessionHasNoErrors();
        $this->mark($run[2], 'completed')->assertSessionHasNoErrors();

        Notification::assertSentToTimes($this->owner, BookingStatusChangedOwnerNotification::class, 1);
        $this->assertSame(3, BookingLog::where('event', 'completed')->count());
    }

    public function test_a_repeated_no_show_writes_no_second_history_entry(): void
    {
        $run = $this->hours('09:00', '10:00');

        $this->mark($run[0], 'no_show')->assertSessionHasNoErrors();
        $this->mark($run[1], 'no_show')->assertSessionHasNoErrors();

        $this->assertSame(2, BookingLog::where('event', 'no_show')->count());
    }

    public function test_completing_an_unpaid_run_settles_it_once_and_completes_the_started_hours(): void
    {
        $this->payment->update(['status' => 'pending', 'order_id' => 'WLK-RUN-1', 'metode' => 'manual']);
        $run = $this->hours('19:00', '20:00', '21:00');
        array_walk($run, fn (Booking $booking) => $booking->update(['status' => 'pending']));

        $this->mark($run[0], 'completed')->assertSessionHasNoErrors();

        $this->assertSame('sukses', $this->payment->fresh()->status);
        $this->assertStatuses(['completed', 'completed', 'paid'], $run);
    }

    public function test_bulk_completion_takes_the_run_along_and_counts_each_hour_once(): void
    {
        $run = $this->hours('09:00', '10:00', '11:00');
        $complete = app(CompleteBookings::class);

        $this->assertSame(['completed' => 3, 'skipped' => 0], $complete->execute($this->tenant, [$run[0]->id, $run[1]->id], 'owner'));
        $this->assertStatuses(['completed', 'completed', 'completed'], $run);
        $this->assertSame(3, BookingLog::where('event', 'completed')->count());
        $this->assertSame(['completed' => 0, 'skipped' => 2], $complete->execute($this->tenant, [$run[0]->id, $run[1]->id], 'owner'));
    }

    public function test_bulk_completion_leaves_a_running_hour_of_the_run(): void
    {
        $run = $this->hours('18:00', '19:00', '20:00');
        $this->travelTo(Carbon::parse(self::DATE.' 20:30:00', 'Asia/Jakarta'));

        $this->assertSame(['completed' => 2, 'skipped' => 0], app(CompleteBookings::class)->execute($this->tenant, [$run[0]->id], 'owner'));
        $this->assertStatuses(['completed', 'completed', 'paid'], $run);
    }

    public function test_the_scheduler_completes_each_hour_only_after_its_own_six_hours(): void
    {
        $run = $this->hours('12:00', '13:00', '14:00');

        $this->artisan('bookings:complete-ended')->assertSuccessful();

        // 20.00 minus six hours: the hours that ended at 13.00 and 14.00
        $this->assertStatuses(['completed', 'completed', 'paid'], $run);
    }

    private function mark(Booking $booking, string $status): TestResponse
    {
        return $this->actingAs($this->owner)->patch(route('owner.bookings.status', $booking->id), ['status' => $status]);
    }

    private function confirmation(Booking $booking, string $label): string
    {
        return $this->actingAs($this->owner)->getJson(route('owner.bookings.panel', $booking->id))->assertOk()
            ->collect('actions')->firstWhere('label', $label)['confirm']['message'];
    }

    /**
     * @param  list<string>  $expected
     * @param  list<Booking>  $bookings
     */
    private function assertStatuses(array $expected, array $bookings): void
    {
        $this->assertSame($expected, array_map(fn (Booking $booking): string => $booking->fresh()->status, $bookings));
    }

    /** @return list<Booking> */
    private function hours(string ...$starts): array
    {
        return array_map(fn (string $start): Booking => $this->hour($start), array_values($starts));
    }

    /** One paid hour of the shared payment. */
    private function hour(string $start, string $date = self::DATE, ?Tenant $tenant = null, ?Service $service = null): Booking
    {
        $tenant ??= $this->tenant;
        $service ??= $this->service;
        $slot = Schedule::factory()->create([
            'idtenant' => $tenant->id, 'idlayanan' => $service->id, 'tanggal' => $date, 'jam_mulai' => $start.':00',
            'jam_selesai' => Carbon::parse($start)->addHour()->format('H:i:s'), 'status' => 'tersedia',
        ]);

        return Booking::factory()->create([
            'idtenant' => $tenant->id, 'idlayanan' => $service->id, 'idschedule' => $slot->id, 'idpayment' => $this->payment->id,
            'tanggalbooking' => $date, 'jam' => $start.':00', 'status' => 'paid',
        ]);
    }
}
