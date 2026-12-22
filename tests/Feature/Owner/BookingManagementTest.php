<?php

namespace Tests\Feature\Owner;

use App\Actions\Booking\ListOwnerBookings;
use App\Actions\Booking\RescheduleBooking;
use App\Actions\Owner\ListWalkInSlots;
use App\Actions\Subscription\CreateTrialSubscription;
use App\Models\Booking;
use App\Models\OwnerBlockedDate;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\User;
use App\Notifications\BookingStatusChangedOwnerNotification;
use App\Notifications\NewBookingOwnerNotification;
use App\Support\ScheduleAvailabilityCache;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Cache\Events\KeyForgotten;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class BookingManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Tenant $tenant;

    protected Service $service;

    protected Schedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-01 08:00:00', 'Asia/Jakarta'));

        $this->user = User::factory()->create([
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $this->tenant = Tenant::factory()->create([
            'iduser' => $this->user->id,
        ]);

        $this->service = Service::factory()->create([
            'idtenant' => $this->tenant->id,
        ]);

        $this->schedule = Schedule::factory()->create([
            'idtenant' => $this->tenant->id,
            'idlayanan' => $this->service->id,
        ]);
    }

    public function test_the_booking_list_opens_on_perlu_tindakan_unless_searching(): void
    {
        $this->actingAs($this->user)->get('/owner/bookings')->assertOk()->assertSee('aria-current="page"', false)
            ->assertViewHas('tab', 'action');
        $this->get('/owner/bookings?katakunci=abc')->assertOk()->assertViewHas('tab', 'all');
        $this->get('/owner/bookings?range=today&tab=all')->assertOk()
            ->assertViewHas('filters', fn (array $filters): bool => $filters['from'] === now('Asia/Jakarta')->toDateString() && $filters['to'] === $filters['from']);
    }

    public function test_owner_can_view_bookings_list(): void
    {
        Booking::factory()->create([
            'idtenant' => $this->tenant->id,
            'idlayanan' => $this->service->id,
            'idschedule' => $this->schedule->id,
            'namapelanggan' => 'Alice Customer',
            'status' => 'paid',
        ]);

        $response = $this->actingAs($this->user)->get('/owner/bookings?tab=all');
        $response->assertStatus(200);
        $response->assertSee('Alice Customer');
    }

    public function test_walk_in_picker_query_count_does_not_grow_per_slot(): void
    {
        app(TenantContext::class)->setTenantId((int) $this->tenant->id);
        $this->service->update(['kapasitas' => 3]);
        $this->schedule->update(['tanggal' => '2026-11-05', 'jam_mulai' => '09:00:00', 'jam_selesai' => '09:59:00']);
        Booking::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $this->schedule->id,
            'tanggalbooking' => '2026-11-05', 'jam' => '09:00:00', 'status' => 'paid', 'peserta' => 2,
        ]);
        $picker = app(ListWalkInSlots::class);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $first = $picker->picker($this->tenant, '2026-11-05');
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertSame(1, $first['slots'][0]['seats_left']);
        Schedule::factory()->count(3)->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'tanggal' => '2026-11-05',
        ]);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $picker->picker($this->tenant, '2026-11-05');
        $this->assertSame($queries, count(DB::getQueryLog()));
        DB::disableQueryLog();
    }

    public function test_owner_can_filter_bookings_by_status(): void
    {
        $schedule2 = Schedule::factory()->create([
            'idtenant' => $this->tenant->id,
            'idlayanan' => $this->service->id,
        ]);

        Booking::factory()->create([
            'idtenant' => $this->tenant->id,
            'idlayanan' => $this->service->id,
            'idschedule' => $this->schedule->id,
            'namapelanggan' => 'Pending Bob',
            'status' => 'pending',
        ]);

        Booking::factory()->create([
            'idtenant' => $this->tenant->id,
            'idlayanan' => $this->service->id,
            'idschedule' => $schedule2->id,
            'namapelanggan' => 'Paid Charlie',
            'status' => 'paid',
        ]);

        $response = $this->actingAs($this->user)->get('/owner/bookings?status=paid');
        $response->assertStatus(200);
        $response->assertSee('Paid Charlie');
        $response->assertDontSee('Pending Bob');
    }

    public function test_waiting_for_payment_lists_only_bookings_whose_slot_is_still_held(): void
    {
        $held = Payment::factory()->create(['idtenant' => $this->tenant->id, 'tipe' => 'booking', 'status' => 'pending', 'expired_at' => now()->addMinutes(30)]);
        $lapsed = Payment::factory()->create(['idtenant' => $this->tenant->id, 'tipe' => 'booking', 'status' => 'pending', 'expired_at' => now()->subDay()]);
        foreach (['Masih Bisa Bayar' => $held, 'Sudah Lewat Batas' => $lapsed] as $name => $payment) {
            Booking::factory()->create([
                'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'status' => 'pending', 'namapelanggan' => $name,
                'idschedule' => Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id])->id,
                'idpayment' => $payment->id, 'created_at' => now()->subDays(2),
            ]);
        }

        $response = $this->actingAs($this->user)->get('/owner/bookings?tab=pending');

        $response->assertOk()->assertSee('Masih Bisa Bayar')->assertDontSee('Sudah Lewat Batas');
        $this->assertSame(1, $response->viewData('tabCounts')['pending']);
        $this->get('/owner/bookings?tab=all')->assertSee('Sudah Lewat Batas');
    }

    public function test_owner_can_update_booking_status(): void
    {
        $booking = Booking::factory()->create([
            'idtenant' => $this->tenant->id,
            'idlayanan' => $this->service->id,
            'idschedule' => $this->schedule->id,
            'tanggalbooking' => $this->schedule->tanggal,
            'jam' => $this->schedule->jam_mulai,
            'status' => 'paid',
        ]);
        $this->travelTo(Carbon::parse($this->schedule->tanggal->toDateString().' '.$this->schedule->jam_mulai, 'Asia/Jakarta')->addMinute());

        $response = $this->actingAs($this->user)->patch("/owner/bookings/{$booking->id}/status", [
            'status' => 'completed',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('sukses');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'completed',
        ]);
    }

    public function test_online_payment_blocks_owner_actions_until_the_settlement_margin_ends(): void
    {
        $payment = Payment::factory()->create([
            'idtenant' => $this->tenant->id, 'provider' => 'singapay',
            'payment_url' => 'https://provider.example/checkout', 'expired_at' => now()->subMinute(),
        ]);
        $bookings = collect([$this->schedule, Schedule::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id,
        ])])->map(fn (Schedule $schedule) => Booking::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id,
            'idschedule' => $schedule->id, 'idpayment' => $payment->id, 'status' => 'pending',
        ]));
        $booking = $bookings->first();
        $url = "/owner/bookings/{$booking->id}/status";
        $this->actingAs($this->user)->get('/owner/bookings?tab=all')->assertOk()
            ->assertSee('Menunggu pembayaran online')->assertSee('08:01 WIB')
            ->assertDontSee('id="cancel-booking-'.$booking->id.'"', false);
        foreach (['paid', 'completed', 'cancelled'] as $status) {
            $this->patch($url, ['status' => $status])->assertSessionHasErrors('error');
        }
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('pending', $booking->fresh()->status);

        $this->travelTo(now()->addMinute());
        $this->patch($url, ['status' => 'paid'])->assertSessionHasErrors('error');
        $this->patch($url, ['status' => 'cancelled', 'reason' => 'Lokasi ditutup'])->assertSessionHas('sukses');
        $this->assertSame('gagal', $payment->fresh()->status);
        foreach ($bookings as $member) {
            $this->assertSame('cancelled', $member->fresh()->status);
        }
    }

    public function test_owner_can_cancel_multi_slot_booking_group(): void
    {
        $payment = Payment::create([
            'idtenant' => $this->tenant->id,
            'tipe' => 'booking',
            'jumlah' => 150000,
            'status' => 'sukses',
            'metode' => 'midtrans',
            'order_id' => 'BKG-OWNER-CANCEL-GRP',
            'manage_token' => Booking::generateSecureToken(),
            'nama_pembayar' => 'Multi Slot Customer',
            'email_pembayar' => 'customer@example.com',
            'hp_pembayar' => '081234567890',
        ]);

        $schedule2 = Schedule::factory()->create([
            'idtenant' => $this->tenant->id,
            'idlayanan' => $this->service->id,
            'tanggal' => now()->addDays(2)->toDateString(),
        ]);

        $b1 = Booking::create([
            'idtenant' => $this->tenant->id,
            'idlayanan' => $this->service->id,
            'idschedule' => $this->schedule->id,
            'idpayment' => $payment->id,
            'namapelanggan' => 'Multi Slot Customer',
            'nomorhp' => '081234567890',
            'email' => 'customer@example.com',
            'tanggalbooking' => $this->schedule->tanggal,
            'jam' => $this->schedule->jam_mulai,
            'status' => 'paid',
            'booking_code' => 'BK-MULTI-OWNER-1',
            'cancellation_token' => Booking::generateSecureToken(),
            'reschedule_token' => Booking::generateSecureToken(),
        ]);

        $b2 = Booking::create([
            'idtenant' => $this->tenant->id,
            'idlayanan' => $this->service->id,
            'idschedule' => $schedule2->id,
            'idpayment' => $payment->id,
            'namapelanggan' => 'Multi Slot Customer',
            'nomorhp' => '081234567890',
            'email' => 'customer@example.com',
            'tanggalbooking' => $schedule2->tanggal,
            'jam' => $schedule2->jam_mulai,
            'status' => 'paid',
            'booking_code' => 'BK-MULTI-OWNER-2',
            'cancellation_token' => Booking::generateSecureToken(),
            'reschedule_token' => Booking::generateSecureToken(),
        ]);

        $this->assertTrue($b1->isMultiSlot());

        // Owner cancels one slot -> both slots should be cancelled
        $response = $this->actingAs($this->user)->patch("/owner/bookings/{$b1->id}/status", [
            'status' => 'cancelled',
            'reason' => 'Lokasi ditutup',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('sukses');

        $b1->refresh();
        $b2->refresh();
        $this->assertSame('cancelled', $b1->status);
        $this->assertSame('cancelled', $b2->status);
    }

    public function test_owner_walk_in_without_email_is_recorded_without_a_management_delivery(): void
    {
        // BQ-139: successful creation requires an active period; original behavior assertions remain.
        app(CreateTrialSubscription::class)->execute($this->tenant);
        $walkinSchedule = Schedule::factory()->create([
            'idtenant' => $this->tenant->id,
            'idlayanan' => $this->service->id,
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam_mulai' => '18:00',
            'jam_selesai' => '19:00',
            'status' => 'tersedia',
        ]);

        $this->actingAs($this->user)->post('/owner/bookings/walkin', [
            'idschedule' => $walkinSchedule->id,
            'namapelanggan' => 'Walkin Tanpa Email',
            'nomorhp' => '089988776600',
            'metode' => 'cash',
        ])->assertRedirect()->assertSessionHas('sukses');

        $booking = Booking::withoutGlobalScopes()->where('namapelanggan', 'Walkin Tanpa Email')->firstOrFail();
        $this->assertNull($booking->email);
        $this->assertSame('paid', $booking->status);
        $this->assertDatabaseMissing('customer_access_deliveries', ['payment_id' => $booking->idpayment]);
        $this->assertDatabaseHas('booking_logs', ['booking_id' => $booking->id, 'event' => 'walk_in_created']);
    }

    public function test_owner_walk_in_booking_creates_payment_with_management_delivery_and_provider(): void
    {
        // BQ-139: successful creation requires an active period; original behavior assertions remain.
        app(CreateTrialSubscription::class)->execute($this->tenant);
        $walkinSchedule = Schedule::factory()->create([
            'idtenant' => $this->tenant->id,
            'idlayanan' => $this->service->id,
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam_mulai' => '14:00',
            'jam_selesai' => '15:00',
            'status' => 'tersedia',
        ]);

        $response = $this->actingAs($this->user)->post('/owner/bookings/walkin', [
            'idschedule' => $walkinSchedule->id,
            'namapelanggan' => 'Walkin Guest',
            'nomorhp' => '089988776655',
            'email' => 'walkin@example.com',
            'metode' => 'cash',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('sukses');

        $booking = app(TenantContext::class)->run((int) $this->tenant->id,
            fn (): ?Booking => Booking::with('payment')->where('namapelanggan', 'Walkin Guest')->first());
        $this->assertNotNull($booking);
        $this->assertNotNull($booking->payment);
        $this->assertNull($booking->payment->manage_token);
        $this->assertSame('manual', $booking->payment->provider);
        $this->assertDatabaseHas('customer_access_deliveries', ['payment_id' => $booking->idpayment]);
    }

    public function test_walk_in_rejects_a_full_small_plan_in_both_response_formats_and_allows_pro(): void
    {
        $small = Plan::updateOrCreate(['namapaket' => 'small'], [
            'hargabulanan' => 50000, 'maxlayanan' => 5, 'maxbooking' => 1, 'isunlimited' => false,
        ]);
        $subscription = Subscription::create([
            'idtenant' => $this->tenant->id,
            'idplan' => $small->id,
            'status' => 'active',
            'langganan_mulai' => now()->subDay(),
            'langganan_berakhir' => now()->addMonth(),
        ]);
        $date = now()->addDays(3)->toDateString();
        $usedSchedule = Schedule::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id,
            'tanggal' => $date, 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00',
        ]);
        Booking::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id,
            'idschedule' => $usedSchedule->id, 'tanggalbooking' => $date, 'status' => 'paid',
        ]);
        $openSchedule = Schedule::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id,
            'tanggal' => $date, 'jam_mulai' => '16:00:00', 'jam_selesai' => '17:00:00', 'status' => 'tersedia',
        ]);
        $input = [
            'idschedule' => $openSchedule->id, 'namapelanggan' => 'Pelanggan Walk-in',
            'nomorhp' => '089988776600', 'metode' => 'cash',
        ];
        $message = 'Kuota booking bulan ini habis. Booking yang ada tetap bisa diurus.';

        $this->actingAs($this->user)->postJson(route('owner.bookings.walkin'), $input)
            ->assertUnprocessable()->assertJsonPath('errors.quota.0', $message);
        $this->from(route('owner.bookings'))->post(route('owner.bookings.walkin'), $input)
            ->assertRedirect(route('owner.bookings'))->assertSessionHasErrors(['quota' => $message]);
        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseCount('payments', 0);

        $pro = Plan::updateOrCreate(['namapaket' => 'pro'], [
            'hargabulanan' => 200000, 'maxlayanan' => 0, 'maxbooking' => 1, 'isunlimited' => true,
        ]);
        $subscription->update(['idplan' => $pro->id]);
        $this->postJson(route('owner.bookings.walkin'), $input)->assertCreated();
        $this->assertDatabaseHas('bookings', ['idschedule' => $openSchedule->id, 'status' => 'paid']);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_owner_bookings_page_does_not_expose_customer_credentials(): void
    {
        $booking = Booking::create([
            'idtenant' => $this->tenant->id,
            'idlayanan' => $this->service->id,
            'idschedule' => $this->schedule->id,
            'namapelanggan' => 'Secure Token Test',
            'nomorhp' => '081234567890',
            'email' => 'token@example.com',
            'tanggalbooking' => $this->schedule->tanggal,
            'jam' => $this->schedule->jam_mulai,
            'status' => 'paid',
            'booking_code' => 'BK-SECURE-TOKEN',
            'cancellation_token' => 'my-secret-cancel-token',
            'reschedule_token' => 'my-secret-reschedule-token',
        ]);

        $response = $this->actingAs($this->user)->get('/owner/bookings');
        $response->assertStatus(200);
        $response->assertDontSee('my-secret-cancel-token');
        $response->assertDontSee('my-secret-reschedule-token');
    }

    public function test_owner_walk_in_booking_blocked_when_subscription_expired(): void
    {
        $plan = Plan::firstOrCreate(
            ['namapaket' => 'small'],
            ['hargabulanan' => 50000, 'maxlayanan' => 5, 'maxbooking' => 50, 'isunlimited' => false]
        );

        Subscription::create([
            'idtenant' => $this->tenant->id,
            'idplan' => $plan->id,
            'status' => 'expired',
            'langganan_berakhir' => now()->subDay(),
        ]);

        $walkinSchedule = Schedule::factory()->create([
            'idtenant' => $this->tenant->id,
            'idlayanan' => $this->service->id,
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam_mulai' => '16:00',
            'jam_selesai' => '17:00',
            'status' => 'tersedia',
        ]);

        $response = $this->actingAs($this->user)->post('/owner/bookings/walkin', [
            'idschedule' => $walkinSchedule->id,
            'namapelanggan' => 'Walkin Blocked Guest',
            'nomorhp' => '089988776611',
            'email' => 'blocked@example.com',
            'metode' => 'cash',
        ]);

        $response->assertForbidden()->assertSee('Paket berakhir');
        $this->assertDatabaseMissing('bookings', [
            'namapelanggan' => 'Walkin Blocked Guest',
        ]);
    }

    public function test_reschedule_rejects_a_slot_from_another_selected_date_without_mutation(): void
    {
        $booking = Booking::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $this->schedule->id, 'status' => 'paid']);
        $target = Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'tanggal' => '2026-11-05', 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00']);
        $this->actingAs($this->user)->postJson('/owner/bookings/'.$booking->id.'/reschedule', ['tanggal' => '2026-11-06', 'schedule_id' => $target->id])->assertUnprocessable();
        $this->assertSame($this->schedule->id, $booking->fresh()->idschedule);
    }

    public function test_reschedule_accepts_a_slot_matching_the_selected_date(): void
    {
        $booking = Booking::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $this->schedule->id, 'status' => 'paid']);
        $target = Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'tanggal' => '2026-11-05', 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00']);
        $this->actingAs($this->user)->postJson('/owner/bookings/'.$booking->id.'/reschedule', ['tanggal' => '2026-11-05', 'schedule_id' => $target->id])->assertOk()->assertJsonPath('success', true);
        $this->assertSame($target->id, $booking->fresh()->idschedule);
        $this->assertSame('2026-11-05', $booking->fresh()->tanggalbooking->toDateString());
    }

    public function test_reschedule_clears_the_cached_slots_of_both_dates_after_the_commit(): void
    {
        $booking = Booking::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $this->schedule->id, 'tanggalbooking' => '2026-11-04', 'status' => 'paid']);
        $target = Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'tanggal' => '2026-11-05', 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00']);
        $cache = app(ScheduleAvailabilityCache::class);
        $keys = array_map(fn (string $date): string => $cache->getSchedulesCacheKey($this->tenant->id, $this->service->id, $date), ['2026-11-04', '2026-11-05']);
        foreach ($keys as $key) {
            Cache::put($key, []);
        }
        $outside = DB::transactionLevel();
        $levels = [];
        Event::listen(KeyForgotten::class, function (KeyForgotten $event) use (&$levels, $keys): void {
            if (in_array($event->key, $keys, true)) {
                $levels[$event->key] = DB::transactionLevel();
            }
        });

        app(TenantContext::class)->setTenantId($this->tenant->id);
        $result = app(RescheduleBooking::class)->execute($booking, $target->id, 'owner');

        $this->assertTrue($result['success']);
        $this->assertSame(array_fill_keys($keys, $outside), $levels);
    }

    public function test_closed_date_slots_are_unselectable_and_reopening_restores_bookability(): void
    {
        $booking = Booking::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $this->schedule->id, 'status' => 'paid']);
        $target = Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'tanggal' => '2026-11-05', 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00']);
        $closed = OwnerBlockedDate::create(['idtenant' => $this->tenant->id, 'tanggal' => '2026-11-05', 'alasan' => 'Libur']);
        $this->actingAs($this->user)->getJson('/owner/bookings/'.$booking->id.'/available-slots?tanggal=2026-11-05')
            ->assertOk()->assertJsonPath('slots.0.is_available', false);
        $this->postJson('/owner/bookings/'.$booking->id.'/reschedule', ['tanggal' => '2026-11-05', 'schedule_id' => $target->id])->assertUnprocessable();
        $this->assertSame($this->schedule->id, $booking->fresh()->idschedule);
        $closed->delete();
        $this->getJson('/owner/bookings/'.$booking->id.'/available-slots?tanggal=2026-11-05')
            ->assertOk()->assertJsonPath('slots.0.is_available', true);
        $this->postJson('/owner/bookings/'.$booking->id.'/reschedule', ['tanggal' => '2026-11-05', 'schedule_id' => $target->id])->assertOk();
        $this->assertSame($target->id, $booking->fresh()->idschedule);
    }

    public function test_available_slots_rejects_an_invalid_date(): void
    {
        $booking = Booking::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $this->schedule->id, 'status' => 'paid']);
        $url = '/owner/bookings/'.$booking->id.'/available-slots?';

        foreach (['tanggal=besok-lusa', 'tanggal[]=2026-11-05', 'tanggal=2026-02-31'] as $query) {
            $this->actingAs($this->user)->getJson($url.$query)
                ->assertUnprocessable()->assertJsonValidationErrors('tanggal');
        }
    }

    public function test_walk_in_accepts_schedule_id_as_the_slot_and_reports_a_taken_slot_per_format(): void
    {
        app(CreateTrialSubscription::class)->execute($this->tenant);
        $this->service->update(['kapasitas' => 1]);
        $input = ['schedule_id' => $this->schedule->id, 'namapelanggan' => 'Rani', 'nomorhp' => '081234567890'];

        $this->actingAs($this->user)->postJson(route('owner.bookings.walkin'), $input)->assertCreated()
            ->assertJsonStructure(['code', 'panelUrl', 'href']);
        $booking = Booking::withoutGlobalScopes()->where('idschedule', $this->schedule->id)->sole();
        $this->assertSame('Rani', $booking->namapelanggan);

        $message = 'Slot waktu yang dipilih tidak tersedia atau sudah terisi.';
        $this->postJson(route('owner.bookings.walkin'), $input)->assertConflict()->assertExactJson(['message' => $message, 'alternatives' => []]);
        $this->from(route('owner.bookings'))->post(route('owner.bookings.walkin'), $input)
            ->assertRedirect(route('owner.bookings'))->assertSessionHasErrors(['idschedule' => $message]);

        $foreign = Schedule::factory()->create();
        $this->postJson(route('owner.bookings.walkin'), ['schedule_id' => $foreign->id] + $input)->assertUnprocessable()->assertJsonValidationErrors('idschedule');
    }

    public function test_a_kasir_is_refused_the_export_before_its_filters_are_checked(): void
    {
        app(CreateTrialSubscription::class)->execute($this->tenant);
        $kasir = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        TenantMember::create(['idtenant' => $this->tenant->id, 'iduser' => $kasir->id, 'role' => 'kasir', 'accepted_at' => now()]);

        $this->actingAs($kasir)->getJson(route('owner.bookings.export', ['sort' => 'salah']))->assertForbidden();
        $this->getJson(route('owner.bookings', ['sort' => 'salah']))->assertUnprocessable()->assertJsonValidationErrors('sort');
    }

    public function test_reschedule_slots_describe_each_slot_with_its_price_and_the_current_one(): void
    {
        $this->service->update(['harga' => 100000, 'kapasitas' => 1]);
        $slot = fn (string $start, string $end): Schedule => Schedule::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'tanggal' => '2026-11-05', 'jam_mulai' => $start, 'jam_selesai' => $end,
        ]);
        $current = $slot('09:00:00', '10:00:00');
        $free = $slot('10:00:00', '11:00:00');
        $booking = Booking::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $current->id,
            'tanggalbooking' => '2026-11-05', 'jam' => '09:00:00', 'status' => 'paid', 'idpayment' => null]);

        $this->actingAs($this->user)->getJson(route('owner.bookings.available-slots', ['booking' => $booking->id, 'tanggal' => '2026-11-05']))
            ->assertOk()->assertExactJson([
                'success' => true, 'tanggal' => '2026-11-05', 'service_name' => $this->service->namalayanan, 'current_slot_id' => $current->id,
                'slots' => [
                    ['id' => $current->id, 'jam_mulai' => '09:00', 'jam_selesai' => '10:00', 'formatted_time' => '09.00 – 10.00', 'price' => 100000,
                        'formatted_price' => 'Rp100.000', 'price_difference' => null, 'is_available' => true, 'is_current' => true],
                    ['id' => $free->id, 'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'formatted_time' => '10.00 – 11.00', 'price' => 100000,
                        'formatted_price' => 'Rp100.000', 'price_difference' => null, 'is_available' => true, 'is_current' => false],
                ],
            ]);

        $this->from(route('owner.bookings'))->post(route('owner.bookings.reschedule', $booking->id), ['schedule_id' => $free->id, 'tanggal' => '2026-11-05'])
            ->assertRedirect(route('owner.bookings'))
            ->assertSessionHas('sukses', "Jadwal booking #{$booking->booking_code} ({$booking->namapelanggan}) berhasil diubah ke Kamis, 05 November 2026 pukul 10:00 WIB!");
    }

    public function test_bulk_completion_needs_ids_or_all_ended_and_reports_an_empty_result(): void
    {
        $this->actingAs($this->user)->postJson(route('owner.bookings.complete-many'), [])->assertUnprocessable()->assertJsonValidationErrors('ids');
        $this->post(route('owner.bookings.complete-many'), ['all_ended' => 1])->assertSessionHas('sukses', 'Tidak ada sesi lewat yang perlu ditutup.');
    }

    public function test_paid_amount_is_the_payment_amount_unless_several_slots_share_it(): void
    {
        $line = ['schedule_id' => $this->schedule->id, 'amount' => 150000];
        $payment = Payment::factory()->create([
            'idtenant' => $this->tenant->id, 'status' => 'sukses', 'jumlah' => 175000,
            'price_breakdown' => ['lines' => [$line]],
        ]);
        $booking = Booking::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $this->schedule->id,
            'idpayment' => $payment->id, 'status' => 'paid',
        ]);
        app(TenantContext::class)->setTenantId((int) $this->tenant->id);
        $list = app(ListOwnerBookings::class);

        $this->assertSame(175000, $list->paidAmount($booking->load('payment')));

        $payment->update(['jumlah' => 300000, 'price_breakdown' => ['lines' => [$line, ['schedule_id' => $this->schedule->id + 1, 'amount' => 150000]]]]);
        $this->assertSame(150000, $list->paidAmount($booking->load('payment')));
    }

    public function test_owner_notifications_show_the_time_without_seconds(): void
    {
        $booking = Booking::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $this->schedule->id, 'jam' => '09:00:00',
        ]);

        foreach ([new NewBookingOwnerNotification($booking), new BookingStatusChangedOwnerNotification($booking, 'rescheduled')] as $notification) {
            $this->assertStringEndsWith('pukul 09:00', $notification->toArray($this->user)['message']);
        }
    }
}
