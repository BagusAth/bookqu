<?php

namespace Tests\Feature\Owner;

use App\Actions\Booking\ListOwnerBookings;
use App\Actions\Booking\ListWalkInSlots;
use App\Actions\Booking\RescheduleBooking;
use App\Actions\Customer\GetCustomerPanel;
use App\Actions\Schedule\GetAvailableSchedules;
use App\Actions\Subscription\CreateTrialSubscription;
use App\Domain\Customer\CustomerIdentity;
use App\Domain\Subscription\SubscriptionUsage;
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
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

class BookingManagementTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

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
        Schedule::factory()->count(3)->sequence(['jam_mulai' => '10:00:00'], ['jam_mulai' => '11:00:00'], ['jam_mulai' => '12:00:00'])->create([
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

    public function test_a_pending_booking_past_its_deadline_is_not_labelled_as_waiting_for_payment(): void
    {
        $expected = [
            'Masih Bisa Bayar' => ['pending', now()->addMinutes(30), 'Menunggu bayar'],
            'Lewat Batas' => ['pending', now()->subDay(), 'Waktu bayar habis'],
            'Gagal Bayar' => ['gagal', now()->addMinutes(30), 'Pembayaran gagal'],
            'Dibayar Telat' => ['sukses', now()->subDay(), 'Dibayar, belum terkonfirmasi'],
        ];
        $ids = [];
        foreach ($expected as $name => [$status, $deadline]) {
            $ids[$name] = Booking::factory()->create([
                'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'status' => 'pending', 'namapelanggan' => $name,
                'idschedule' => Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id])->id,
                'idpayment' => Payment::factory()->create(['idtenant' => $this->tenant->id, 'tipe' => 'booking', 'status' => $status, 'expired_at' => $deadline])->id,
                'created_at' => now()->subDays(2),
            ])->id;
        }

        $response = $this->actingAs($this->user)->get('/owner/bookings?tab=all')->assertOk()->assertSee('Waktu bayar habis');

        foreach ($expected as $name => [, , $label]) {
            $this->assertSame($label, $response->viewData('rows')[$ids[$name]]['status'][0]);
            $this->getJson(route('owner.bookings.panel', $ids[$name]))->assertJsonPath('status.label', $label);
        }
        // The search, Kalender and the customer panel read the same label.
        $this->getJson(route('owner.search', ['q' => 'Lewat Batas']))->assertJsonPath('bookings.0.status.label', 'Waktu bayar habis');
        $lapsed = Booking::withoutGlobalScopes()->findOrFail($ids['Lewat Batas']);
        $this->get(route('owner.calendar', ['view' => 'day', 'date' => Carbon::parse($lapsed->tanggalbooking)->toDateString()]))->assertOk()->assertSee('Waktu bayar habis');
        $panel = app(GetCustomerPanel::class)->execute($this->tenant, CustomerIdentity::forBooking($lapsed), true);
        $this->assertContains('Waktu bayar habis', array_column(array_column($panel['bookings'], 'status'), 'label'));
        $this->assertSame(1, $response->viewData('tabCounts')['pending']);
        $this->get('/owner/bookings?tab=cancelled')->assertSee('Lewat Batas')->assertSee('Gagal Bayar')->assertDontSee('Dibayar Telat')->assertDontSee('Masih Bisa Bayar');
        $this->assertSame(['pending'], Booking::withoutGlobalScopes()->whereKey($ids)->distinct()->pluck('status')->all(), 'Reading the page changes no status.');
    }

    public function test_tab_counts_stay_the_real_totals_while_searching(): void
    {
        foreach (['Rini' => 'completed', 'Budi' => 'completed', 'Tono' => 'cancelled'] as $name => $status) {
            Booking::factory()->create([
                'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'status' => $status, 'namapelanggan' => $name,
                'idschedule' => Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id])->id,
            ]);
        }
        Booking::factory()->create(['status' => 'completed', 'namapelanggan' => 'Rini Bisnis Lain']);

        $found = $this->actingAs($this->user)->get('/owner/bookings?tab=completed&katakunci=rini')->assertOk()
            ->assertSee('2 booking selesai atau tidak datang.')->assertSee('1 booking cocok dengan “rini” di Selesai')->assertDontSee('Rini Bisnis Lain');
        $this->assertSame(2, $found->viewData('tabCounts')['completed']);
        $this->assertSame(1, $found->viewData('tabCounts')['cancelled']);
        $this->assertSame(1, $found->viewData('daftarbooking')->total());

        $this->get('/owner/bookings?tab=completed&katakunci=tidak-ada')->assertSee('2 booking selesai atau tidak datang.')->assertSee('Tidak ada booking cocok dengan “tidak-ada” di Selesai');
        $this->get('/owner/bookings?tab=completed')->assertDontSee('cocok dengan');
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
            ->assertSee('Menunggu pembayaran online')->assertSee('08.01 WIB')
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
        $panel = route('owner.bookings.panel', $booking->id);
        $this->getJson($panel)->assertOk()->assertJsonPath('note', null)->assertJsonFragment(['label' => 'Batalkan booking']);
        $booking->update(['status' => 'cancelled']);
        $this->getJson($panel)->assertOk()->assertJsonMissing(['label' => 'Batalkan booking']);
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

    public function test_walk_in_is_never_refused_by_the_online_booking_quota(): void
    {
        // D-032 point 4: only bookings made online count, so the counter keeps working when the quota is full.
        config(['plans.basic.limits.bookings' => 1]);
        $payment = Payment::factory()->create(['idtenant' => $this->tenant->id, 'order_id' => 'BKQ-ONLINE-1', 'status' => 'sukses']);
        Booking::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $this->schedule->id,
            'idpayment' => $payment->id, 'status' => 'paid',
        ]);
        $this->assertSame(1, SubscriptionUsage::countOnlineBookings((int) $this->tenant->id));
        $openSchedule = Schedule::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id,
            'tanggal' => now()->addDays(3)->toDateString(), 'jam_mulai' => '16:00:00', 'jam_selesai' => '17:00:00', 'status' => 'tersedia',
        ]);

        $this->actingAs($this->user)->postJson(route('owner.bookings.walkin'), [
            'idschedule' => $openSchedule->id, 'namapelanggan' => 'Pelanggan Walk-in', 'nomorhp' => '089988776600', 'metode' => 'cash',
        ])->assertCreated();

        $this->assertDatabaseHas('bookings', ['idschedule' => $openSchedule->id, 'status' => 'paid']);
        $this->assertSame(1, SubscriptionUsage::countOnlineBookings((int) $this->tenant->id), 'A walk-in uses no quota.');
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

    public function test_owner_walk_in_booking_continues_on_basic_after_the_plan_ends(): void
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
            'namapelanggan' => 'Walkin Basic Guest',
            'nomorhp' => '089988776611',
            'email' => 'basic@example.com',
            'metode' => 'cash',
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookings', [
            'namapelanggan' => 'Walkin Basic Guest',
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

    public function test_reschedule_frees_the_old_slot_and_fills_the_new_one_for_customers(): void
    {
        $booking = Booking::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $this->schedule->id, 'tanggalbooking' => '2026-11-04', 'status' => 'paid']);
        $this->schedule->update(['tanggal' => '2026-11-04']);
        $target = Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'tanggal' => '2026-11-05', 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00']);
        app(TenantContext::class)->setTenantId($this->tenant->id);
        $booked = fn (): array => array_map(fn (string $date): bool => app(GetAvailableSchedules::class)->getTimeSlots($this->tenant, $this->service, $date)[0]['is_booked'], ['2026-11-04', '2026-11-05']);
        $this->assertSame([true, false], $booked());

        $this->assertTrue(app(RescheduleBooking::class)->execute($booking, $target->id, 'owner')['success']);

        $this->assertSame([false, true], $booked());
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
                        'formatted_price' => 'Rp100.000', 'price_difference' => null, 'is_available' => true, 'reason' => null, 'is_current' => true],
                    ['id' => $free->id, 'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'formatted_time' => '10.00 – 11.00', 'price' => 100000,
                        'formatted_price' => 'Rp100.000', 'price_difference' => null, 'is_available' => true, 'reason' => null, 'is_current' => false],
                ],
            ]);

        $this->from(route('owner.bookings'))->post(route('owner.bookings.reschedule', $booking->id), ['schedule_id' => $free->id, 'tanggal' => '2026-11-05'])
            ->assertRedirect(route('owner.bookings'))
            ->assertSessionHas('sukses', "Jadwal booking #{$booking->booking_code} ({$booking->namapelanggan}) diubah ke Kamis, 5 November 2026 pukul 10.00 WIB.");
    }

    public function test_bulk_completion_needs_ids_or_all_ended_and_reports_an_empty_result(): void
    {
        $this->givePlan($this->tenant);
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
            $this->assertStringEndsWith('pukul 09.00', $notification->toArray($this->user)['message']);
        }
    }

    public function test_every_booking_stands_in_a_tab_and_semua_starts_with_today(): void
    {
        $this->travelTo(Carbon::parse('2026-11-10 12:30:00', 'Asia/Jakarta'));
        $this->schedule->update(['tanggal' => '2027-01-01']);
        $pending = fn (string $deadline): int => (int) Payment::factory()->create(['idtenant' => $this->tenant->id, 'status' => 'pending', 'provider' => 'singapay', 'expired_at' => $deadline])->id;
        foreach ([
            'Kemarin' => ['2026-11-09', '10:00:00', 'paid', null], 'Berjalan' => ['2026-11-10', '12:00:00', 'paid', null],
            'Besok' => ['2026-11-11', '10:00:00', 'paid', null], 'Menunggu' => ['2026-11-12', '10:00:00', 'pending', $pending('2026-11-10 13:00:00')],
            'Habis' => ['2026-11-13', '10:00:00', 'pending', $pending('2026-11-10 09:00:00')], 'Lama' => ['2026-11-01', '10:00:00', 'completed', null],
            'Batal' => ['2026-11-02', '10:00:00', 'cancelled', null], 'Absen' => ['2026-11-03', '10:00:00', 'no_show', null],
        ] as $name => [$date, $start, $status, $payment]) {
            $slot = Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'tanggal' => $date, 'jam_mulai' => $start, 'jam_selesai' => Carbon::parse($start)->addHour()->format('H:i:s')]);
            Booking::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $slot->id, 'tanggalbooking' => $date,
                'jam' => $start, 'status' => $status, 'idpayment' => $payment, 'namapelanggan' => $name]);
        }

        $page = $this->actingAs($this->user)->get('/owner/bookings?tab=all')->assertOk();

        $counts = $page->viewData('tabCounts');
        $this->assertSame(['action' => 1, 'upcoming' => 2, 'pending' => 1, 'completed' => 2, 'cancelled' => 2, 'all' => 8],
            array_merge(array_flip(['action', 'upcoming', 'pending', 'completed', 'cancelled', 'all']), array_intersect_key($counts, array_flip(['action', 'upcoming', 'pending', 'completed', 'cancelled', 'all']))));
        $this->assertSame(['Berjalan', 'Besok', 'Menunggu', 'Habis', 'Kemarin', 'Absen', 'Batal', 'Lama'], $page->viewData('daftarbooking')->pluck('namapelanggan')->all());
        $yesterday = $page->viewData('daftarbooking')->firstWhere('namapelanggan', 'Kemarin');
        $this->assertSame('Belum ditutup', $page->viewData('rows')[$yesterday->id]['status'][0]);
        $this->getJson(route('owner.bookings.panel', $yesterday->id))->assertJsonPath('status.label', 'Belum ditutup');
        $this->assertStringContainsString('tab=all', $this->get('/owner/bookings?tab=all&katakunci=tidak-ada')->assertSee('Hapus filter')->getContent());
    }

    public function test_a_page_past_the_end_shows_the_last_page_with_bookings(): void
    {
        Booking::factory()->count(26)->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $this->schedule->id, 'status' => 'cancelled']);

        $page = $this->actingAs($this->user)->get('/owner/bookings?tab=cancelled&page=9')->assertOk();

        $this->assertSame([2, 1], [$page->viewData('daftarbooking')->currentPage(), $page->viewData('daftarbooking')->count()]);
    }

    public function test_a_refused_status_change_names_the_statuses_in_words(): void
    {
        $booking = Booking::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $this->schedule->id, 'status' => 'no_show']);

        $this->actingAs($this->user)->patch(route('owner.bookings.status', $booking->id), ['status' => 'completed'])
            ->assertSessionHasErrors(['error' => 'Status booking ini “Tidak datang”, jadi tidak bisa diubah menjadi “Selesai”.']);
    }
}
