<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * BQ-137 (owner-portal.md §8.5): the Pelanggan page and the customer panel.
 */
class CustomersPageTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected Tenant $tenant;

    protected Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));

        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id]);
        app(CreateTrialSubscription::class)->execute($this->tenant);
        $this->service = Service::factory()->create(['idtenant' => $this->tenant->id, 'harga' => 100000, 'durasi' => 60]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function booking(array $attributes = [], ?Tenant $tenant = null): Booking
    {
        $tenant ??= $this->tenant;
        $service = $tenant->is($this->tenant) ? $this->service : Service::factory()->create(['idtenant' => $tenant->id]);
        $slot = Schedule::factory()->create(['idtenant' => $tenant->id, 'idlayanan' => $service->id]);

        return Booking::factory()->create(array_merge([
            'idtenant' => $tenant->id,
            'idlayanan' => $service->id,
            'idschedule' => $slot->id,
            'namapelanggan' => 'Rani Putri',
            'email' => 'rani@example.com',
            'nomorhp' => '081234567890',
            'tanggalbooking' => '2026-11-10',
            'jam' => '10:00:00',
            'status' => 'paid',
            'created_at' => now()->subDays(10),
        ], $attributes));
    }

    private function pay(Booking $booking, float $amount, string $status = 'sukses'): Payment
    {
        $payment = Payment::create([
            'idtenant' => $booking->idtenant, 'tipe' => 'booking', 'jumlah' => $amount,
            'status' => $status, 'metode' => 'manual', 'order_id' => 'ORD-'.$booking->id.'-'.uniqid(),
        ]);
        $booking->forceFill(['idpayment' => $payment->id])->save();

        return $payment;
    }

    private function kasir(): User
    {
        $kasir = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        TenantMember::create(['idtenant' => $this->tenant->id, 'iduser' => $kasir->id, 'role' => 'kasir', 'accepted_at' => now()]);

        return $kasir;
    }

    public function test_page_shows_segment_counts_and_keeps_contact_details_in_the_panel(): void
    {
        $this->booking(['created_at' => now()->subMonths(3), 'tanggalbooking' => '2026-08-01']);
        $this->booking(['tanggalbooking' => '2026-11-12']);
        $this->booking(['namapelanggan' => 'Dewi', 'email' => 'dewi@example.com', 'nomorhp' => '0899', 'created_at' => now()->subDays(2)]);

        $this->actingAs($this->owner)->get(route('owner.customers'))
            ->assertOk()
            ->assertViewHas('counts', ['' => 2, 'new' => 1, 'regular' => 0, 'dormant' => 0])
            ->assertSee(route('owner.customers', ['filter' => 'new']))
            ->assertSee(route('owner.customers', ['filter' => 'regular']))
            ->assertSee(route('owner.customers', ['filter' => 'dormant']))
            ->assertSee('Rani Putri')
            ->assertDontSee('rani@example.com')
            ->assertSee('Dewi')
            ->assertViewHas('summary', ['total' => 2, 'new' => 1, 'returning' => 1]);
    }

    public function test_empty_state_explains_where_customers_come_from(): void
    {
        $this->actingAs($this->owner)->get(route('owner.customers'))
            ->assertOk()
            ->assertSee('Pelanggan muncul otomatis setelah booking pertama.');
    }

    public function test_ac_plg_01_one_row_per_identity_matching_the_note_identifier(): void
    {
        $this->booking(['email' => 'Rani@Example.com ']);
        $this->booking(['email' => 'rani@example.com', 'nomorhp' => '0811111']);
        $this->booking(['email' => '', 'nomorhp' => '0822 333', 'namapelanggan' => 'Tanpa Email']);

        $response = $this->actingAs($this->owner)->get(route('owner.customers'))->assertOk();
        $rows = collect($response->viewData('customers')->items());
        $this->assertCount(2, $rows);
        $this->assertSame(2, (int) $rows->firstWhere('identifier', 'rani@example.com')->total_bookings);

        $this->postJson(route('owner.customers.note'), ['customer_identifier' => 'rani@example.com', 'notes' => 'Suka sesi pagi'])->assertOk();
        $this->assertDatabaseHas('customers', ['idtenant' => $this->tenant->id, 'identity' => 'rani@example.com']);

        $this->getJson(route('owner.customers.panel', ['identifier' => 'rani@example.com']))
            ->assertOk()
            ->assertJsonPath('identifier', 'rani@example.com')
            ->assertJsonPath('note', 'Suka sesi pagi');
    }

    public function test_quick_filters_select_new_regular_and_dormant_customers(): void
    {
        $this->booking(['namapelanggan' => 'Pelanggan Baru', 'email' => 'baru@example.com', 'created_at' => now()->subDays(3), 'tanggalbooking' => '2026-11-18']);
        foreach (['2026-09-01', '2026-10-01', '2026-11-01'] as $date) {
            $this->booking(['namapelanggan' => 'Pelanggan Tetap', 'email' => 'tetap@example.com', 'created_at' => now()->subMonths(4), 'tanggalbooking' => $date]);
        }
        $this->booking(['namapelanggan' => 'Lama Hilang', 'email' => 'hilang@example.com', 'created_at' => now()->subMonths(6), 'tanggalbooking' => '2026-08-01']);

        $this->actingAs($this->owner)->get(route('owner.customers', ['filter' => 'new']))
            ->assertSee('Pelanggan Baru')->assertDontSee('Pelanggan Tetap')->assertDontSee('Lama Hilang');
        $this->get(route('owner.customers', ['filter' => 'regular']))
            ->assertSee('Pelanggan Tetap')->assertDontSee('Pelanggan Baru')->assertDontSee('Lama Hilang');
        $dormant = $this->get(route('owner.customers', ['filter' => 'dormant']))->assertOk()
            ->assertSee('Lama Hilang')->assertDontSee('Pelanggan Baru')->assertDontSee('Pelanggan Tetap')
            ->assertSee('Buka WhatsApp')->assertSee('Halo Kak Lama');
        $this->assertSame('https://wa.me/6281234567890', $dormant->viewData('customers')->items()[0]->whatsapp_url);
    }

    public function test_a_new_customer_with_three_bookings_is_a_regular_and_a_company_is_greeted_by_its_full_name(): void
    {
        foreach (['2026-11-10', '2026-11-11', '2026-11-12'] as $date) {
            $this->booking(['tanggalbooking' => $date, 'created_at' => now()->subDay()]);
        }
        $this->booking(['namapelanggan' => 'PT Maju Jaya', 'email' => 'pt@example.com', 'nomorhp' => '081298765432', 'status' => 'completed',
            'tanggalbooking' => '2026-06-01', 'created_at' => '2026-06-01 08:00:00']);
        $page = $this->actingAs($this->tenant->user);

        $this->assertSame([null], $page->get(route('owner.customers', ['filter' => 'regular']))->viewData('customers')->pluck('segment')->all());
        $this->get(route('owner.customers', ['filter' => 'dormant']))->assertOk()->assertSee('Halo PT Maju Jaya');
    }

    public function test_last_visit_shows_the_latest_session_that_took_place(): void
    {
        $this->booking(['tanggalbooking' => '2026-11-05', 'status' => 'completed']);
        $this->booking(['tanggalbooking' => '2026-11-15', 'status' => 'cancelled']);
        $this->booking(['tanggalbooking' => '2026-11-25', 'status' => 'paid']);

        $response = $this->actingAs($this->owner)->get(route('owner.customers'));

        $response->assertOk();
        $customer = $response->viewData('customers')->items()[0];
        $this->assertSame('5 Nov', $customer->last_booking);
        $this->assertSame('25 Nov · 10.00', $customer->upcoming_booking);
    }

    public function test_the_stamp_card_counts_visits_and_bookings_still_to_come(): void
    {
        foreach (range(1, 9) as $day) {
            $this->booking(['tanggalbooking' => sprintf('2026-11-%02d', $day), 'status' => 'completed']);
        }
        $now = now();
        $this->booking(['tanggalbooking' => $now->toDateString(), 'jam' => $now->copy()->subHour()->format('H:i:s'), 'status' => 'paid']);
        $this->booking(['tanggalbooking' => $now->copy()->addDay()->toDateString(), 'jam' => '10:00:00', 'status' => 'paid']);
        $this->booking(['tanggalbooking' => $now->copy()->addDays(2)->toDateString(), 'jam' => '10:00:00', 'status' => 'pending']);
        $this->booking(['tanggalbooking' => $now->copy()->addDays(3)->toDateString(), 'jam' => '10:00:00', 'status' => 'cancelled']);

        $response = $this->actingAs($this->owner)->get(route('owner.customers'))->assertOk()->assertSee('9 kali datang, 2 booking berikutnya');
        $customer = $response->viewData('customers')->items()[0];

        // A session that began an hour ago is neither a visit yet nor the next one.
        $this->assertSame(['Besok, 10.00', false, 2], [$customer->next_visit['when'], $customer->next_visit['today'], $customer->next_visit['count']]);
        $this->assertSame(['came' => 9, 'ahead' => 2, 'came_shown' => 6, 'ahead_shown' => 2, 'more' => 3], $customer->stamps);
    }

    public function test_dormant_segment_skips_customers_who_booked_again_or_never_came(): void
    {
        $this->booking(['namapelanggan' => 'Sudah Pesan Lagi', 'email' => 'lagi@example.com', 'tanggalbooking' => '2026-08-01', 'status' => 'completed']);
        $this->booking(['namapelanggan' => 'Sudah Pesan Lagi', 'email' => 'lagi@example.com', 'tanggalbooking' => '2026-11-25', 'status' => 'paid']);
        $this->booking(['namapelanggan' => 'Lama Hilang', 'email' => 'hilang@example.com', 'tanggalbooking' => '2026-08-01', 'status' => 'completed']);
        $this->booking(['namapelanggan' => 'Tidak Jadi', 'email' => 'batal@example.com', 'tanggalbooking' => '2026-08-01', 'status' => 'cancelled']);

        $response = $this->actingAs($this->owner)->get(route('owner.customers', ['filter' => 'dormant']));

        $response->assertOk()
            ->assertSee('Lama Hilang')
            ->assertDontSee('Sudah Pesan Lagi')
            ->assertDontSee('Tidak Jadi');
        $this->assertSame(1, $response->viewData('counts')['dormant']);
    }

    public function test_ac_plg_02_totals_use_the_paid_amounts(): void
    {
        $paid = $this->booking();
        $this->pay($paid, 85000);
        $failed = $this->booking(['status' => 'pending']);
        $this->pay($failed, 100000, 'gagal');
        $cancelled = $this->booking(['status' => 'cancelled']);
        $this->pay($cancelled, 120000);

        $response = $this->actingAs($this->owner)->get(route('owner.customers'))->assertOk()->assertSee('Rp85.000');
        $this->assertSame(85000.0, (float) collect($response->viewData('customers')->items())->first()->total_spent);

        $this->getJson(route('owner.customers.panel', ['identifier' => 'rani@example.com']))
            ->assertOk()
            ->assertJsonFragment(['label' => 'Total dibayar', 'value' => 'Rp85.000'])
            ->assertJsonFragment(['label' => 'Dibatalkan', 'value' => '1']);
    }

    public function test_ac_plg_03_a_kasir_sees_no_spending_totals(): void
    {
        $this->pay($this->booking(), 85000);
        $kasir = $this->kasir();

        $this->actingAs($kasir)->get(route('owner.customers'))
            ->assertOk()
            ->assertSee('Rani Putri')
            ->assertDontSee('Total dibayar')
            ->assertDontSee('85.000');

        $panel = $this->getJson(route('owner.customers.panel', ['identifier' => 'rani@example.com']))->assertOk();
        $this->assertStringNotContainsString('85.000', (string) $panel->getContent());
        $this->assertStringNotContainsString('Total dibayar', (string) $panel->getContent());
        $this->assertSame([], $panel->json('payments'));
    }

    public function test_spending_sort_orders_paid_customers_and_is_unavailable_to_cashiers(): void
    {
        $this->pay($this->booking(['tanggalbooking' => '2026-11-04']), 100000);
        $this->pay($this->booking(['email' => 'dewi@example.com', 'tanggalbooking' => '2026-11-14']), 50000);
        $url = route('owner.customers', ['sort' => 'spent']);

        $owner = $this->actingAs($this->owner)->get($url)->assertOk();
        $this->assertSame('rani@example.com', $owner->viewData('customers')->items()[0]->identifier);

        $cashier = $this->actingAs($this->kasir())->get($url)->assertOk()->assertDontSee('Pembayaran tertinggi');
        $this->assertSame('dewi@example.com', $cashier->viewData('customers')->items()[0]->identifier);
    }

    public function test_highlights_name_the_most_frequent_and_the_next_visitor_of_this_business(): void
    {
        $this->pay($this->booking(['tanggalbooking' => '2026-11-04', 'status' => 'completed']), 85000);
        $this->booking(['tanggalbooking' => '2026-11-05', 'status' => 'completed']);
        $this->booking(['namapelanggan' => 'Sudah Lewat', 'email' => 'lewat@example.com', 'tanggalbooking' => '2026-11-20', 'jam' => '08:00:00']);
        $this->booking(['namapelanggan' => 'Dewi Sore', 'email' => 'dewi@example.com', 'tanggalbooking' => '2026-11-20', 'jam' => '18:00:00']);
        $this->booking(['namapelanggan' => 'Batal Pagi', 'email' => 'batal@example.com', 'tanggalbooking' => '2026-11-20', 'jam' => '10:00:00', 'status' => 'cancelled']);
        $other = Tenant::factory()->create();
        foreach (['09:30:00', '10:00:00', '11:00:00'] as $time) {
            $this->booking(['namapelanggan' => 'Orang Lain', 'email' => 'asing@example.com', 'tanggalbooking' => '2026-11-20', 'jam' => $time], $other);
        }

        $highlights = $this->actingAs($this->owner)->get(route('owner.customers'))->assertOk()->assertDontSee('Orang Lain')->viewData('highlights');
        $this->assertSame(['Rani Putri', 2, 'Rp85.000'], [$highlights['most']['name'], $highlights['most']['bookings'], $highlights['most']['spent']]);
        $this->assertSame(['Dewi Sore', 'Hari ini, 18.00', $this->service->namalayanan], [$highlights['next']['name'], $highlights['next']['when'], $highlights['next']['service']]);

        $this->assertNull($this->get(route('owner.customers', ['search' => 'Rani']))->viewData('highlights'));
        $this->assertNull($this->actingAs($this->kasir())->get(route('owner.customers'))->assertDontSee('85.000')->viewData('highlights')['most']['spent']);
    }

    public function test_a_row_shows_the_usual_service_and_the_same_visits_as_the_panel(): void
    {
        foreach (['2026-06-02', '2026-06-02', '2026-10-31', '2026-11-01', '2026-05-31'] as $date) {
            $this->booking(['tanggalbooking' => $date, 'status' => 'completed']);
        }
        $this->booking(['tanggalbooking' => '2026-11-02', 'status' => 'no_show', 'idlayanan' => Service::factory()->create(['idtenant' => $this->tenant->id])->id]);

        $response = $this->actingAs($this->owner)->get(route('owner.customers'))->assertOk();
        $customer = $response->viewData('customers')->items()[0];
        $this->assertSame(['Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov'], $response->viewData('visitMonths'));
        $this->assertSame([2, 0, 0, 0, 1, 1], $customer->visits);
        $this->assertSame($this->service->namalayanan, $customer->usual_service);
        $this->assertSame($customer->visits, array_column($this->getJson($customer->panel_url)->json('visits'), 'count'));
    }

    public function test_the_list_needs_the_same_number_of_queries_for_one_and_for_many_customers(): void
    {
        $this->actingAs($this->owner);
        $count = function (): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get(route('owner.customers'))->assertOk();

            return count(DB::getQueryLog());
        };
        $this->booking(['tanggalbooking' => '2026-11-25']);
        $this->get(route('owner.customers'));
        $one = $count();
        foreach (range(1, 12) as $number) {
            $this->booking(['email' => "orang{$number}@example.com", 'tanggalbooking' => '2026-11-'.(10 + $number)]);
        }

        $this->assertSame($one, $count());
    }

    public function test_the_panel_gives_contact_links_figures_history_and_the_walk_in_prefill(): void
    {
        $this->pay($this->booking(['booking_code' => 'BKQ-RANI1']), 85000);
        $this->booking(['status' => 'cancelled', 'booking_code' => 'BKQ-RANI2']);

        $this->actingAs($this->owner)->getJson(route('owner.customers.panel', ['identifier' => 'rani@example.com']))
            ->assertOk()
            ->assertJsonPath('name', 'Rani Putri')
            ->assertJsonPath('phone', '081234567890')
            ->assertJsonPath('whatsapp_url', 'https://wa.me/6281234567890')
            ->assertJsonPath('email_url', 'mailto:rani@example.com')
            ->assertJsonPath('note_url', route('owner.customers.note'))
            ->assertJsonFragment(['label' => 'Booking', 'value' => '2'])
            ->assertJsonFragment(['label' => 'Tidak datang', 'value' => '0'])
            ->assertJsonFragment(['code' => 'BKQ-RANI2', 'status' => ['label' => 'Dibatalkan', 'tone' => 'neutral']])
            ->assertJsonPath('payments.0.amount', 'Rp85.000')
            // AC-PLG-04
            ->assertJsonPath('walkin', ['namapelanggan' => 'Rani Putri', 'nomorhp' => '081234567890', 'email' => 'rani@example.com']);
    }

    public function test_ac_plg_04_the_walk_in_form_accepts_the_customer_prefill(): void
    {
        $this->booking();

        $this->actingAs($this->owner)->get(route('owner.customers'))
            ->assertOk()
            ->assertSee(str_replace('/', '\/', route('owner.bookings.create')), false);

        $this->get(route('owner.bookings.create', ['namapelanggan' => 'Rani Putri', 'nomorhp' => '081234567890', 'email' => 'rani@example.com']))
            ->assertOk()
            ->assertSee('value="Rani Putri"', false)
            ->assertSee('value="081234567890"', false)
            ->assertSee('value="rani@example.com"', false);
    }

    public function test_the_panel_never_shows_another_business_customer(): void
    {
        $other = Tenant::factory()->create();
        $this->booking(['email' => 'asing@example.com'], $other);

        $this->actingAs($this->owner)->getJson(route('owner.customers.panel', ['identifier' => 'asing@example.com']))->assertNotFound();
        $this->getJson(route('owner.customers.panel'))->assertStatus(400);
    }

    public function test_search_and_identifiers_are_escaped(): void
    {
        $this->booking(['namapelanggan' => "O'Neil \"<b>\"", 'email' => "o'neil@example.com"]);

        $html = (string) $this->actingAs($this->owner)
            ->get(route('owner.customers', ['search' => '"><script>alert(1)</script>']))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);

        $html = (string) $this->get(route('owner.customers'))->assertOk()->getContent();
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringNotContainsString("openCustomer('", $html);
        $this->assertStringContainsString('open-customer-panel', $html);
    }

    public function test_a_note_longer_than_2000_characters_is_refused(): void
    {
        $this->booking();

        $this->actingAs($this->owner)->postJson(route('owner.customers.note'), ['customer_identifier' => 'rani@example.com', 'notes' => str_repeat('a', 2001)])
            ->assertUnprocessable();
        $this->assertSame(0, Customer::withoutGlobalScopes()->whereNotNull('notes')->count());
    }

    public function test_shell_search_opens_the_customer_panel(): void
    {
        $this->booking();

        $this->actingAs($this->owner)->getJson(route('owner.search', ['q' => 'Rani']))
            ->assertOk()
            ->assertJsonPath('customers.0.panel_url', route('owner.customers.panel', ['identifier' => 'rani@example.com']));
    }
}
