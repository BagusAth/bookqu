<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Actions\Schedule\ClaimSlots;
use App\Actions\Schedule\SlotClaimRefused;
use App\Domain\Schedule\SlotRefusal;
use App\Domain\Subscription\SubscriptionUsage;
use App\Models\Booking;
use App\Models\OwnerBlockedDate;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\Unit;
use App\Models\User;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\GivesPlan;
use Tests\Concerns\UsesCustomerAccess;
use Tests\TestCase;

/** BQ-194: a weekly booking recorded by the business, with one payment per meeting. */
class RecurringBookingTest extends TestCase
{
    use GivesPlan, RefreshDatabase, UsesCustomerAccess;

    private const DATES = ['2027-01-05', '2027-01-12', '2027-01-19', '2027-01-26'];

    private Tenant $tenant;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-01-04 08:00:00', 'Asia/Jakarta'));
        Mail::fake();
        Notification::fake();
        Queue::fake();
        Http::fake();
        $this->tenant = Tenant::factory()->create(['iduser' => User::factory()->create(['role' => 'owner', 'email_verified_at' => now()])->id]);
        $this->givePlan($this->tenant);
        $this->service = $this->service();
        $this->actingAs($this->tenant->user);
        app(TenantContext::class)->setTenantId((int) $this->tenant->id);
    }

    public function test_the_preview_shows_every_meeting_and_saves_nothing(): void
    {
        $first = $this->openWeeks(['2027-01-05', '2027-01-12']);

        $this->preview(['schedule_ids' => $first, 'weeks' => 3])->assertOk()->assertExactJson([
            'meetings' => [
                ['date' => '2027-01-05', 'label' => 'Selasa, 5 Jan 2027', 'time' => '19.00–21.00', 'status' => 'ready', 'reason' => null],
                ['date' => '2027-01-12', 'label' => 'Selasa, 12 Jan 2027', 'time' => '19.00–21.00', 'status' => 'ready', 'reason' => null],
                ['date' => '2027-01-19', 'label' => 'Selasa, 19 Jan 2027', 'time' => '19.00–21.00', 'status' => 'will_open', 'reason' => null],
            ],
            'ready' => 3, 'conflicts' => 0,
        ]);
        $this->assertSame([4, 0, 0], [Schedule::count(), Booking::count(), Payment::count()]);
    }

    public function test_the_customer_booking_window_does_not_limit_a_weekly_booking(): void
    {
        $this->tenant->forceFill(['booking_max_days_ahead' => 7])->save();
        $first = $this->openWeeks(['2027-01-05']);

        $this->preview(['schedule_ids' => $first, 'weeks' => 4])->assertOk()->assertJson(['ready' => 4, 'conflicts' => 0]);
        $this->store(['schedule_ids' => $first, 'weeks' => 4])->assertCreated()->assertJson(['created' => 4, 'skipped' => 0]);
    }

    public function test_four_weeks_of_two_hours_become_four_unpaid_bookings_of_one_series(): void
    {
        $first = $this->openWeeks(self::DATES);

        $response = $this->store(['schedule_ids' => $first, 'weeks' => 4, 'email' => 'rani@example.com'])->assertCreated();

        $booking = Booking::orderBy('id')->firstOrFail();
        $response->assertExactJson([
            'code' => $booking->booking_code, 'panelUrl' => route('owner.bookings.panel', $booking->id),
            'href' => route('owner.bookings', ['panel' => $booking->id]), 'created' => 4, 'skipped' => 0,
        ])->assertSessionHas('walkin_booking', fn (array $notice): bool => $notice['meetings'] === 4)->assertSessionMissing('sukses');
        $this->assertSame(8, Booking::where('status', 'pending')->count());
        $this->assertSame(1, Booking::distinct()->count('series_id'));
        $payments = Payment::orderBy('id')->get();
        $this->assertSame([200000.0, 200000.0, 200000.0, 200000.0], $payments->map(fn (Payment $payment): float => (float) $payment->jumlah)->all());
        $this->assertSame(['pending', 'manual', '2027-01-12 21:00'], [$payments[0]->status, $payments[0]->provider, $payments[0]->expired_at->format('Y-m-d H:i')]);

        $second = Booking::where('idpayment', $payments[1]->id)->firstOrFail();
        $this->assertSame(['position' => 2, 'total' => 4], $this->getJson(route('owner.bookings.panel', $second->id))->json('series'));
        Mail::assertNothingOutgoing();
        Queue::assertNothingPushed();
        Http::assertNothingSent();
    }

    public function test_a_conflict_saves_nothing_until_the_owner_skips_it(): void
    {
        $first = $this->openWeeks(self::DATES);
        $this->occupy($this->slot('2027-01-12', '20:00'));
        $this->slot('2027-01-19', '19:00')->update(['status' => 'tidak_tersedia']);
        $before = Booking::count();

        $refused = $this->store(['schedule_ids' => $first, 'weeks' => 4])->assertConflict()->assertJson(['ready' => 2, 'conflicts' => 2]);
        $this->assertSame([null, 'Sudah terisi', 'Slot ditutup', null], array_column($refused->json('meetings'), 'reason'));
        $this->assertNotEmpty($refused->json('message'));
        $this->assertSame($before, Booking::count());

        $this->store(['schedule_ids' => $first, 'weeks' => 4, 'skip_conflicts' => true])->assertCreated()->assertJson(['created' => 2, 'skipped' => 2]);
        $this->assertSame($before + 4, Booking::count());
    }

    public function test_when_every_date_conflicts_nothing_is_saved_even_when_skipping(): void
    {
        $first = $this->openWeeks(['2027-01-05', '2027-01-12']);
        $this->occupy($this->slot('2027-01-05', '19:00'));
        $this->occupy($this->slot('2027-01-12', '19:00'));

        $this->store(['schedule_ids' => $first, 'weeks' => 2, 'skip_conflicts' => true])->assertConflict()->assertJson(['ready' => 0, 'conflicts' => 2]);
        $this->assertSame(2, Booking::count());
    }

    public function test_missing_slots_are_opened_but_not_on_a_closed_date_or_over_another_slot(): void
    {
        $first = $this->openWeeks(['2027-01-05']);
        OwnerBlockedDate::create(['idtenant' => $this->tenant->id, 'tanggal' => '2027-01-12']);
        $this->open('2027-01-19', '19:30', '20:29');

        $response = $this->store(['schedule_ids' => $first, 'weeks' => 4, 'skip_conflicts' => true])->assertCreated()->assertJson(['created' => 2, 'skipped' => 2]);

        $this->assertSame(0, Schedule::whereDate('tanggal', '2027-01-12')->count());
        $this->assertSame(1, Schedule::whereDate('tanggal', '2027-01-19')->count());
        $opened = Schedule::whereDate('tanggal', '2027-01-26')->orderBy('jam_mulai')->get();
        $this->assertSame([['19:00:00', '19:59:00'], ['20:00:00', '20:59:00']], $opened->map(fn (Schedule $slot): array => [$slot->jam_mulai, $slot->jam_selesai])->all());
        $this->assertSame(['tersedia', null], [$opened[0]->status, $opened[0]->harga_override]);
        $this->assertSame(2, $response->json('created'));

        $this->assertSame(['Sudah terisi', 'Tanggal ditutup', 'Bentrok dengan jadwal lain', 'Sudah terisi'],
            array_column($this->preview(['schedule_ids' => $first, 'weeks' => 4])->json('meetings'), 'reason'));
    }

    public function test_a_unit_in_use_blocks_a_meeting_with_and_without_an_open_slot(): void
    {
        $other = $this->service();
        $unit = Unit::factory()->create(['idtenant' => $this->tenant->id]);
        DB::table('service_unit')->insert([['idservice' => $this->service->id, 'idunit' => $unit->id], ['idservice' => $other->id, 'idunit' => $unit->id]]);
        $first = $this->openWeeks(['2027-01-05', '2027-01-12']);
        $this->occupy($this->open('2027-01-12', '19:00', '19:59', $other));
        $this->occupy($this->open('2027-01-19', '20:00', '20:59', $other));

        $this->assertSame([null, 'Bentrok dengan jadwal lain', 'Bentrok dengan jadwal lain', null],
            array_column($this->preview(['schedule_ids' => $first, 'weeks' => 4])->json('meetings'), 'reason'));
    }

    public function test_a_busy_staff_member_blocks_a_meeting_and_the_chosen_person_serves_the_rest(): void
    {
        $other = $this->service();
        $budi = Staff::factory()->create(['idtenant' => $this->tenant->id]);
        $budi->services()->sync([$this->service->id, $other->id]);
        $first = $this->openWeeks(['2027-01-05', '2027-01-12']);
        $this->occupy($this->open('2027-01-12', '19:00', '19:59', $other), $budi);
        $this->occupy($this->open('2027-01-19', '20:00', '20:59', $other), $budi);
        $data = ['schedule_ids' => $first, 'weeks' => 4, 'idstaff' => $budi->id];

        $this->assertSame([null, 'Staf tidak tersedia', 'Staf tidak tersedia', null], array_column($this->preview($data)->json('meetings'), 'reason'));
        $this->store($data + ['skip_conflicts' => true])->assertCreated();
        $this->assertSame([$budi->id], Booking::whereNotNull('series_id')->distinct()->pluck('idstaff')->all());
    }

    public function test_paying_one_meeting_and_cancelling_another_leaves_the_rest_alone(): void
    {
        $this->store(['schedule_ids' => $this->openWeeks(self::DATES), 'weeks' => 4])->assertCreated();
        $payments = Payment::orderBy('id')->get();
        $booking = fn (int $meeting): Booking => Booking::where('idpayment', $payments[$meeting]->id)->orderBy('id')->firstOrFail();
        $labels = array_column($this->getJson(route('owner.bookings.panel', $booking(0)->id))->json('actions'), 'label');
        $this->assertContains('Lunas, tunai', $labels);
        $this->assertContains('Batalkan booking', $labels);

        $this->patch(route('owner.bookings.status', $booking(0)->id), ['status' => 'paid', 'metode' => 'transfer'])->assertSessionHas('sukses');
        $this->patch(route('owner.bookings.status', $booking(1)->id), ['status' => 'cancelled', 'reason' => 'Libur'])->assertSessionHas('sukses');

        $this->assertSame(['sukses', 'gagal', 'pending', 'pending'], $payments->map(fn (Payment $payment): string => $payment->fresh()->status)->all());
        $this->assertSame(['paid', 'cancelled', 'pending', 'pending'], array_map(fn (int $meeting): string => $booking($meeting)->status, [0, 1, 2, 3]));
        $this->assertDatabaseHas('booking_logs', ['booking_id' => $booking(1)->id, 'event' => 'cancelled', 'description' => 'Libur']);

        $this->travelTo(Carbon::parse('2027-01-19 21:30:00', 'Asia/Jakarta'));
        $this->patch(route('owner.bookings.status', $booking(2)->id), ['status' => 'completed'])->assertSessionHas('sukses');
        $this->assertSame(['completed', 'sukses'], [$booking(2)->status, $payments[2]->fresh()->status]);
    }

    public function test_an_unpaid_meeting_holds_its_slot_until_a_week_after_it_and_then_expires(): void
    {
        $this->store(['schedule_ids' => $this->openWeeks(self::DATES), 'weeks' => 4])->assertCreated();
        $last = $this->slot('2027-01-26', '19:00');

        try {
            // The claim every storefront checkout goes through
            DB::transaction(fn () => app(ClaimSlots::class)->execute($this->tenant, (int) $this->service->id, [(int) $last->id]));
            $this->fail('The slot must be held.');
        } catch (SlotClaimRefused $refused) {
            $this->assertSame(SlotRefusal::Occupied, $refused->refusal);
        }

        $this->travelTo(Carbon::parse('2027-01-12 20:59:00', 'Asia/Jakarta'));
        $this->artisan('bookings:expire-payments')->assertSuccessful();
        $this->assertSame(8, Booking::where('status', 'pending')->count());

        $this->travelTo(Carbon::parse('2027-01-12 21:05:00', 'Asia/Jakarta'));
        $this->artisan('bookings:expire-payments')->assertSuccessful();
        $this->assertSame(['gagal', 'pending', 'pending', 'pending'], Payment::orderBy('id')->pluck('status')->all());
        $this->assertSame(2, Booking::where('status', 'cancelled')->count());
        Http::assertNothingSent();
    }

    public function test_an_unpaid_meeting_can_move_and_keeps_its_slots_until_a_week_after_the_new_time(): void
    {
        $this->store(['schedule_ids' => $this->openWeeks(['2027-01-05']), 'weeks' => 2])->assertCreated();
        $booking = Booking::orderBy('id')->firstOrFail();
        $start = $this->open('2027-01-07', '19:00', '20:00');
        $this->open('2027-01-07', '20:00', '21:00');

        $actions = $this->getJson(route('owner.bookings.panel', $booking))->assertOk()->json('actions');
        $this->assertStringStartsWith('Lunas', $actions[0]['label']);
        $this->assertContains('Pindah jadwal', array_column($actions, 'label'));

        $this->postJson(route('owner.bookings.reschedule', $booking), ['schedule_id' => $start->id, 'tanggal' => '2027-01-07', 'alasan' => 'Hujan'])->assertOk();

        $payment = Payment::findOrFail($booking->idpayment);
        $this->assertSame(['pending', '2027-01-14 21:00'], [$payment->status, Carbon::parse($payment->expired_at)->timezone('Asia/Jakarta')->format('Y-m-d H:i')]);
        $this->assertSame(['2027-01-07', '2027-01-07'], Booking::where('idpayment', $payment->id)->get()->map(fn (Booking $row): string => $row->tanggalbooking->toDateString())->all());
    }

    public function test_a_customer_with_the_link_cannot_pay_or_cancel_the_unpaid_meeting_online(): void
    {
        $this->store(['schedule_ids' => $this->openWeeks(self::DATES), 'weeks' => 2, 'email' => 'rani@example.com'])->assertCreated();
        $payment = Payment::orderBy('id')->firstOrFail();
        $booking = Booking::where('idpayment', $payment->id)->firstOrFail();
        $this->grantCustomerAccess($payment);

        $this->get(route('booking.manage', ['booking_code' => $booking->booking_code]))->assertOk()
            ->assertViewHas('continuePaymentUrl', null)->assertDontSee('Lanjutkan pembayaran');
        $this->get('/'.$this->tenant->slug.'/booking/payment/'.$payment->order_id)->assertNotFound();
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_the_slot_of_another_business_is_refused(): void
    {
        $other = Tenant::factory()->create();
        $service = Service::factory()->create(['idtenant' => $other->id]);
        $foreign = Schedule::factory()->create(['idtenant' => $other->id, 'idlayanan' => $service->id, 'tanggal' => '2027-01-05']);

        foreach ([['idschedule' => $foreign->id], ['schedule_ids' => [$foreign->id]]] as $slot) {
            $this->preview($slot + ['weeks' => 2])->assertUnprocessable();
            $this->store($slot + ['weeks' => 2])->assertUnprocessable();
        }
        $this->assertSame(0, DB::table('bookings')->count());
    }

    public function test_a_kasir_may_record_a_weekly_booking(): void
    {
        $kasir = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        TenantMember::factory()->create(['idtenant' => $this->tenant->id, 'iduser' => $kasir->id, 'role' => 'kasir']);
        $first = $this->openWeeks(['2027-01-05']);
        $this->actingAs($kasir);

        $this->preview(['idschedule' => $first[0], 'weeks' => 2])->assertOk();
        $this->store(['idschedule' => $first[0], 'weeks' => 2])->assertCreated();
    }

    public function test_weeks_out_of_range_and_slots_with_a_gap_are_refused(): void
    {
        $first = $this->openWeeks(['2027-01-05']);
        foreach ([1, 13, null] as $weeks) {
            $this->store(['schedule_ids' => $first, 'weeks' => $weeks])->assertUnprocessable()->assertJsonValidationErrors('weeks');
        }
        $late = $this->open('2027-01-05', '22:00', '22:59');
        $this->preview(['schedule_ids' => [$first[0], $late->id], 'weeks' => 2])->assertUnprocessable()->assertJsonValidationErrors('schedule_ids');
    }

    public function test_a_weekly_booking_does_not_use_the_online_booking_quota(): void
    {
        $this->store(['schedule_ids' => $this->openWeeks(self::DATES), 'weeks' => 4])->assertCreated();

        $this->assertSame(0, SubscriptionUsage::countOnlineBookings((int) $this->tenant->id, withHolds: true));
    }

    /** A request clears the tenant; the assertions read this business. */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
        app(TenantContext::class)->setTenantId((int) $this->tenant->id);

        return $response;
    }

    /** @param array<string, mixed> $data */
    private function preview(array $data): TestResponse
    {
        return $this->postJson(route('owner.bookings.recurring.preview'), $data);
    }

    /** @param array<string, mixed> $data */
    private function store(array $data): TestResponse
    {
        return $this->postJson(route('owner.bookings.recurring.store'), $data + ['namapelanggan' => 'Rani', 'nomorhp' => '081234567890', 'metode' => 'cash']);
    }

    private function service(): Service
    {
        return Service::factory()->create(['idtenant' => $this->tenant->id, 'is_active' => true, 'harga' => 100000, 'durasi' => 60, 'kapasitas' => 1]);
    }

    /**
     * 19.00–21.00 as two slots on each date.
     *
     * @param  list<string>  $dates
     * @return list<int> the slots of the first date
     */
    private function openWeeks(array $dates): array
    {
        $ids = [];
        foreach ($dates as $date) {
            $ids[] = [(int) $this->open($date, '19:00', '19:59')->id, (int) $this->open($date, '20:00', '20:59')->id];
        }

        return $ids[0];
    }

    private function open(string $date, string $start, string $end, ?Service $service = null): Schedule
    {
        return Schedule::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => ($service ?? $this->service)->id, 'tanggal' => $date,
            'jam_mulai' => $start.':00', 'jam_selesai' => $end.':00', 'status' => 'tersedia',
        ]);
    }

    private function slot(string $date, string $start): Schedule
    {
        return Schedule::where('idlayanan', $this->service->id)->whereDate('tanggal', $date)->where('jam_mulai', $start.':00')->firstOrFail();
    }

    private function occupy(Schedule $slot, ?Staff $staff = null): void
    {
        $payment = Payment::factory()->create(['idtenant' => $this->tenant->id, 'tipe' => 'booking', 'status' => 'sukses', 'jumlah' => 100000]);
        Booking::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $slot->idlayanan, 'idschedule' => $slot->id, 'idpayment' => $payment->id, 'idstaff' => $staff?->id,
            'tanggalbooking' => $slot->tanggal, 'jam' => $slot->jam_mulai, 'status' => 'paid', 'peserta' => 1,
        ]);
    }
}
