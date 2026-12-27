<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Actions\Booking\GetAddOnSales;
use App\Actions\Booking\GetNextOpenDays;
use App\Actions\Booking\ListOwnerBookings;
use App\Actions\Customer\PrepareGreetings;
use App\Actions\Dashboard\GetDashboardAgenda;
use App\Actions\Owner\GetHelpPage;
use App\Actions\Schedule\GetDayOccupancy;
use App\Actions\Schedule\GetScheduleOverview;
use App\Actions\Schedule\GetSlotRunway;
use App\Actions\Staff\GetStaffLoad;
use App\Actions\Subscription\CreateTrialSubscription;
use App\Domain\Notifications\NotificationPreferences;
use App\Models\Booking;
use App\Models\OpeningHour;
use App\Models\OwnerBlockedDate;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\User;
use App\Models\Voucher;
use App\Notifications\NewBookingOwnerNotification;
use App\Notifications\OwnerPayoutStatusChangedNotification;
use App\Notifications\RefundTeamNotification;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Figures the owner pages show next to their lists: each is counted from real records of this business only.
 */
final class OwnerPageFiguresTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        // A Friday.
        $this->travelTo(CarbonImmutable::parse('2026-11-20 10:30:00', 'Asia/Jakarta'));
        $this->tenant = Tenant::factory()->create(['namabisnis' => 'Studio Uji']);
        app(CreateTrialSubscription::class)->execute($this->tenant);
        $this->service = Service::factory()->create(['idtenant' => $this->tenant->id, 'namalayanan' => 'Foto Studio']);
        app(TenantContext::class)->setTenantId($this->tenant->id);
    }

    private function slot(string $date, string $start, string $end, ?Tenant $tenant = null, ?Service $service = null): Schedule
    {
        return Schedule::factory()->create([
            'idtenant' => ($tenant ?? $this->tenant)->id, 'idlayanan' => ($service ?? $this->service)->id,
            'tanggal' => $date, 'jam_mulai' => $start.':00', 'jam_selesai' => $end.':00',
        ]);
    }

    /** @param  array<string, mixed>  $attributes */
    private function book(Schedule $slot, array $attributes = []): Booking
    {
        return Booking::factory()->create([
            'idtenant' => $slot->idtenant, 'idlayanan' => $slot->idlayanan, 'idschedule' => $slot->id,
            'tanggalbooking' => $slot->tanggal->toDateString(), 'jam' => $slot->jam_mulai, 'status' => 'paid', ...$attributes,
        ]);
    }

    public function test_day_occupancy_counts_booked_slots_and_names_closed_days(): void
    {
        $this->book($this->slot('2026-11-21', '09:00', '10:00'));
        $this->book($this->slot('2026-11-21', '10:00', '11:00'), ['status' => 'cancelled']);
        $other = Tenant::factory()->create();
        $this->book($this->slot('2026-11-21', '09:00', '10:00', $other, Service::factory()->create(['idtenant' => $other->id])));
        OwnerBlockedDate::create(['idtenant' => $this->tenant->id, 'tanggal' => '2026-11-22', 'alasan' => 'Libur keluarga']);

        $days = app(GetDayOccupancy::class)->execute($this->tenant, CarbonImmutable::parse('2026-11-21'), 3);

        $this->assertSame(['2026-11-21', '2026-11-22', '2026-11-23'], array_keys($days));
        $this->assertSame([2, 50, null], [$days['2026-11-21']['total'], $days['2026-11-21']['occupancy'], $days['2026-11-21']['closed']]);
        $this->assertSame('Libur keluarga', $days['2026-11-22']['closed']);
        $this->assertSame([0, 0], [$days['2026-11-23']['total'], $days['2026-11-23']['occupancy']]);
    }

    public function test_beranda_looks_three_days_ahead(): void
    {
        $this->book($this->slot('2026-11-21', '09:00', '10:00'));
        $this->slot('2026-11-22', '09:00', '10:00');

        $ahead = app(GetDashboardAgenda::class)->ahead($this->tenant);

        $this->assertSame(['Besok', 1, 100, null], [$ahead[0]['label'], $ahead[0]['bookings'], $ahead[0]['occupancy'], $ahead[0]['note']]);
        $this->assertSame([0, 0, null], [$ahead[1]['bookings'], $ahead[1]['occupancy'], $ahead[1]['note']]);
        $this->assertSame('Belum ada slot', $ahead[2]['note']);
    }

    public function test_staff_load_is_the_share_of_working_hours_taken_without_closed_dates(): void
    {
        // Open two hours on Saturday and Sunday; Sunday is closed.
        foreach ([6, 7] as $day) {
            OpeningHour::create(['idtenant' => $this->tenant->id, 'day_of_week' => $day, 'opens_at' => '09:00', 'closes_at' => '11:00']);
        }
        OwnerBlockedDate::create(['idtenant' => $this->tenant->id, 'tanggal' => '2026-11-22']);
        $busy = Staff::factory()->create(['idtenant' => $this->tenant->id]);
        $free = Staff::factory()->create(['idtenant' => $this->tenant->id]);
        $off = Staff::factory()->create(['idtenant' => $this->tenant->id, 'working_hours' => []]);
        $this->book($this->slot('2026-11-21', '09:00', '10:00'), ['idstaff' => $busy->id]);

        $result = app(GetStaffLoad::class)->execute((int) $this->tenant->id, Staff::where('idtenant', $this->tenant->id)->get());

        $this->assertSame(50, $result['load'][$busy->id]);
        $this->assertSame(0, $result['load'][$free->id]);
        $this->assertArrayNotHasKey($off->id, $result['load']);
        $this->assertSame('Minggu, 22 November', $result['closed']);
    }

    public function test_add_on_sales_count_pieces_ever_and_income_of_this_month(): void
    {
        $line = fn (int $quantity, int $amount): array => ['add_ons' => [['id' => 7, 'name' => 'Cetak', 'quantity' => $quantity, 'amount' => $amount]]];
        foreach ([['sukses', $line(2, 50000), now()], ['sukses', $line(1, 25000), now()->subMonths(2)], ['pending', $line(9, 90000), now()]] as [$status, $breakdown, $at]) {
            $payment = Payment::factory()->create(['idtenant' => $this->tenant->id, 'tipe' => 'booking', 'status' => $status, 'price_breakdown' => $breakdown]);
            $payment->forceFill(['created_at' => $at])->save();
        }

        $this->assertSame(['sold' => [7 => 3], 'month' => 50000.0], app(GetAddOnSales::class)->execute($this->tenant));
    }

    public function test_the_first_free_session_of_a_service_names_its_day_and_time(): void
    {
        $this->slot('2026-11-20', '09:00', '10:00');
        $this->book($this->slot('2026-11-20', '13:00', '14:00'));
        $this->slot('2026-11-20', '15:00', '16:00');
        $later = Service::factory()->create(['idtenant' => $this->tenant->id]);
        $this->slot('2026-11-24', '08:30', '09:30', service: $later);
        $none = Service::factory()->create(['idtenant' => $this->tenant->id]);
        $ids = [(int) $this->service->id, (int) $later->id, (int) $none->id];
        $expected = array_combine($ids, ['Hari ini 15.00', 'Selasa 08.30', null]);

        $this->assertSame($expected, app(GetNextOpenDays::class)->execute($this->tenant, $ids));

        // The same answer when a booking policy makes every slot be checked on its own.
        $this->tenant->forceFill(['booking_min_lead_hours' => 1])->save();
        $this->assertSame($expected, app(GetNextOpenDays::class)->execute($this->tenant->fresh(), $ids));
    }

    public function test_a_greeting_offers_only_what_is_true_now(): void
    {
        $greet = fn (): array => app(PrepareGreetings::class)->execute($this->tenant, ['wa:1' => $this->service], 'https://bookqu.test/uji')('wa:1', 'Rani Putri');
        $this->assertSame(['Apa kabar'], array_column($greet(), 'label'));

        $this->slot('2026-11-21', '14:00', '15:00');
        Voucher::create(['idtenant' => $this->tenant->id, 'code' => 'KEMBALI', 'discount_type' => 'percentage', 'discount_value' => 10, 'is_active' => true]);

        $greetings = array_column($greet(), 'text', 'label');
        $this->assertSame(['Apa kabar', 'Tawarkan promo', 'Kabari jam kosong'], array_keys($greetings));
        $this->assertStringContainsString('Halo Kak Rani,', $greetings['Apa kabar']);
        $this->assertStringContainsString('KEMBALI untuk potongan 10%', $greetings['Tawarkan promo']);
        $this->assertStringContainsString('Foto Studio masih kosong Sabtu, 21 Nov pukul 14.00', $greetings['Kabari jam kosong']);
    }

    public function test_the_customer_panel_counts_finished_visits_per_month(): void
    {
        $customer = ['namapelanggan' => 'Rani', 'nomorhp' => '081234567890', 'email' => 'rani@contoh.test'];
        $this->book($this->slot('2026-11-03', '09:00', '10:00'), [...$customer, 'status' => 'completed']);
        $this->book($this->slot('2026-09-03', '09:00', '10:00'), [...$customer, 'status' => 'completed']);
        $this->book($this->slot('2026-09-04', '09:00', '10:00'), [...$customer, 'status' => 'no_show']);

        $identifier = $this->actingAs($this->tenant->user)->get(route('owner.customers'))->assertOk()->viewData('customers')->first()->identifier;
        $visits = $this->getJson(route('owner.customers.panel', ['identifier' => $identifier]))->assertOk()->json('visits');

        $this->assertSame([0, 0, 0, 1, 0, 1], array_column($visits, 'count'));
        $this->assertSame('Nov', $visits[5]['month']);
    }

    public function test_the_counter_gets_a_greeting_and_the_running_session_instead_of_the_board(): void
    {
        $this->book($this->slot('2026-11-20', '10:00', '11:00'), ['namapelanggan' => 'Rani']);
        $kasir = User::factory()->create(['role' => 'owner', 'namalengkap' => 'Rosa Septiani']);
        TenantMember::create(['idtenant' => $this->tenant->id, 'iduser' => $kasir->id, 'role' => 'kasir', 'accepted_at' => now()]);

        $this->actingAs($kasir)->get(route('owner.dashboard'))->assertOk()
            ->assertViewHas('counter', ['greeting' => 'Selamat pagi', 'name' => 'Rosa'])
            ->assertSee('Selamat pagi, Rosa')->assertSee('counter-complete', false)->assertDontSee('Papan hari ini');

        $this->actingAs($this->tenant->user)->get(route('owner.dashboard'))->assertOk()
            ->assertViewHas('counter', null)->assertSee('Papan hari ini')->assertDontSee('counter-complete', false);
    }

    public function test_notification_groups_join_several_categories_and_follow_the_role(): void
    {
        $owner = $this->tenant->user;
        foreach ([[NewBookingOwnerNotification::class, 'Booking baru', 'new_booking'], [RefundTeamNotification::class, 'Refund masuk', 'refund_request'], [RefundTeamNotification::class, 'Refund terkirim', 'refund_processed'], [OwnerPayoutStatusChangedNotification::class, 'Pencairan berhasil', 'payout_status']] as [$type, $title, $event]) {
            $owner->notifications()->create(['id' => (string) Str::uuid(), 'type' => $type, 'data' => ['title' => $title, 'event_type' => $event]]);
        }

        $this->actingAs($owner)->get(route('owner.notifications', ['type' => 'perlu']))->assertOk()
            ->assertViewHas('needsYouCount', 1)->assertSee('Refund masuk')->assertDontSee('Refund terkirim')->assertDontSee('Pencairan berhasil');
        $this->get(route('owner.notifications', ['type' => 'uang']))->assertOk()
            ->assertSee('Refund masuk')->assertSee('Pencairan berhasil')->assertDontSee('Booking baru');

        $kasir = User::factory()->create(['role' => 'owner']);
        TenantMember::create(['idtenant' => $this->tenant->id, 'iduser' => $kasir->id, 'role' => 'kasir', 'accepted_at' => now()]);
        $this->actingAs($kasir)->get(route('owner.notifications'))->assertOk()
            ->assertViewHas('groups', fn (array $groups): bool => ! isset($groups['uang'], $groups['perlu']));
    }

    public function test_a_cashier_only_gets_the_switches_and_help_topics_of_their_own_pages(): void
    {
        $kasir = User::factory()->create(['role' => 'owner']);
        TenantMember::create(['idtenant' => $this->tenant->id, 'iduser' => $kasir->id, 'role' => 'kasir', 'accepted_at' => now()]);

        $this->assertSame([], array_intersect(['refund_request', 'payout_status', 'plan_status'], NotificationPreferences::eventsFor('kasir')));
        $this->assertSame(['refund_request'], NotificationPreferences::eventsFor('manajer'));
        $this->assertSame(NotificationPreferences::EVENTS, NotificationPreferences::eventsFor('pemilik'));

        $topics = fn (string $role): array => array_column(app(GetHelpPage::class)->execute($this->tenant, $role)['topics'], 'name');
        $this->assertNotContains('Pembayaran', $topics('kasir'));
        $this->assertNotContains('Paket & Tagihan', $topics('kasir'));
        $this->assertContains('Booking', $topics('kasir'));
        $this->actingAs($kasir)->get(route('owner.help'))->assertOk()->assertDontSee('Paket &amp; Tagihan', false);
    }

    public function test_the_menu_badge_counts_the_same_bookings_as_the_action_tab(): void
    {
        // Two sessions are over and still open, one is ahead.
        $this->book($this->slot('2026-11-18', '09:00', '10:00'));
        $this->book($this->slot('2026-11-19', '09:00', '10:00'));
        $this->book($this->slot('2026-11-25', '09:00', '10:00'));

        $this->actingAs($this->tenant->user);
        $list = app(ListOwnerBookings::class);
        $this->assertSame(2, $list->tab($list->query($this->tenant, []), $this->tenant, 'action', true)->count());
        $this->get(route('owner.bookings'))->assertOk()->assertSee('2 booking perlu tindakan');
    }

    public function test_slot_warnings_name_the_real_reason(): void
    {
        $problem = fn (): string => GetScheduleOverview::problem(collect(app(GetSlotRunway::class)->execute($this->tenant))->firstWhere('service_id', $this->service->id));

        $this->assertSame('belum ada slot terbuka', $problem());

        // Every slot of this week is booked; the next free one is weeks away.
        $this->book($this->slot('2026-11-21', '09:00', '10:00'));
        $this->slot('2026-12-15', '09:00', '10:00');
        $this->assertSame('tidak ada jam kosong 7 hari ke depan', $problem());
    }
}
