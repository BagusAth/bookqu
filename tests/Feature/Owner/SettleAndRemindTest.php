<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Actions\Payment\PaymentLifecycle;
use App\Domain\Payment\PaymentTransition;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

/**
 * BQ-181 parts 7 and 8 on the booking panel (FR-SUB-017, FR-PAYOUT-001): "Lunas" at the business, "Kirim pengingat"
 * and the fee breakdown, per role.
 */
class SettleAndRemindTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-02 08:00:00', 'Asia/Jakarta'));
        Mail::fake();
        Notification::fake();
        Queue::fake();
        $this->tenant = Tenant::factory()->create([
            'iduser' => User::factory()->create(['role' => 'owner', 'email_verified_at' => now()])->id,
            'namabisnis' => 'Studio Senja', 'alamat' => 'Jl. Melati 5 & 7', 'saldo_platform' => 0,
        ]);
        $this->givePlan($this->tenant);
    }

    /** @return array<string, array{string, string, string}> */
    public static function settlements(): array
    {
        return ['pemilik, cash' => ['pemilik', 'cash', 'Tunai'], 'manajer, transfer' => ['manajer', 'transfer', 'Transfer bank'], 'kasir, cash' => ['kasir', 'cash', 'Tunai']];
    }

    #[DataProvider('settlements')]
    public function test_every_role_marks_a_booking_without_online_payment_as_paid(string $role, string $method, string $label): void
    {
        [$booking, $payment] = $this->booking(['provider' => null, 'metode' => 'manual']);
        $user = $this->as($role);

        $actions = collect($this->panel($booking)['actions'])->keyBy('label');
        $this->assertSame(['status' => 'paid', 'metode' => $method], $actions['Lunas, '.mb_strtolower($label)]['fields']);
        $this->assertSame($role !== 'kasir', str_contains($actions['Lunas, tunai']['confirm']['message'], 'Rp100.000'));

        $this->patch(route('owner.bookings.status', $booking->id), ['status' => 'paid', 'metode' => $method])->assertSessionHas('sukses');
        $this->patch(route('owner.bookings.status', $booking->id), ['status' => 'paid', 'metode' => $method]);

        $payment->refresh();
        $this->assertSame(['sukses', $method, 'manual', 0, null], [$payment->status, $payment->metode, $payment->provider, $payment->provider_fee, $payment->balance_credited_at]);
        $this->assertSame('paid', $booking->fresh()->status);
        $this->assertSame(0.0, (float) $this->tenant->fresh()->saldo_platform);
        $log = BookingLog::where('booking_id', $booking->id)->where('event', 'payment_success')->sole();
        $this->assertSame('Ditandai lunas, dibayar di tempat ('.$label.').', $log->description);
        $this->assertSame([$user->id, $role], [$log->metadata['actor_iduser'], $log->metadata['actor_role']]);

        // The business cancels later: BookQu never held this money, so it owes no refund.
        $this->as('pemilik');
        $this->patch(route('owner.bookings.status', $booking->id), ['status' => 'cancelled', 'reason' => 'Lokasi ditutup'])->assertSessionHas('sukses');
        $this->assertSame(0, Refund::count());
    }

    public function test_an_unknown_method_and_another_business_are_refused(): void
    {
        [$booking, $payment] = $this->booking(['provider' => null]);
        $this->as('pemilik');
        $this->patch(route('owner.bookings.status', $booking->id), ['status' => 'paid', 'metode' => 'qris'])->assertSessionHasErrors('metode');

        $other = Tenant::factory()->create(['iduser' => User::factory()->create(['role' => 'owner', 'email_verified_at' => now()])->id]);
        $this->actingAs($other->user)->patch(route('owner.bookings.status', $booking->id), ['status' => 'paid', 'metode' => 'cash'])->assertNotFound();
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_lunas_is_refused_while_and_after_an_online_payment_and_a_late_success_is_refunded(): void
    {
        [$booking, $payment] = $this->booking(['provider' => 'singapay', 'payment_url' => 'https://pay.example/1', 'expired_at' => now()->addMinutes(15)]);

        foreach (['kasir', 'pemilik'] as $role) {
            $this->as($role);
            // Waiting, inside the settlement margin, and after the hold while the sweep has not run yet.
            foreach ([0, 16, 18] as $minutes) {
                $this->travelTo(Carbon::parse('2026-11-02 08:00:00', 'Asia/Jakarta')->addMinutes($minutes));
                $this->assertEmpty(collect($this->panel($booking)['actions'])->filter(fn (array $action): bool => str_starts_with($action['label'], 'Lunas')));
                $this->patch(route('owner.bookings.status', $booking->id), ['status' => 'paid', 'metode' => 'cash'])->assertSessionHasErrors('error');
                $this->assertSame(['pending', 'pending'], [$payment->fresh()->status, $booking->fresh()->status]);
            }
        }

        app(PaymentLifecycle::class)->transition($payment, PaymentTransition::Expired);
        $this->patch(route('owner.bookings.status', $booking->id), ['status' => 'paid', 'metode' => 'cash'])->assertSessionHasErrors('error');
        $this->assertStringContainsString('Pakai tombol Catat booking', $this->panel($booking)['action_hint']);

        app(PaymentLifecycle::class)->transition($payment, PaymentTransition::ProviderSucceeded, 'qris');
        $this->assertSame('late_success', Refund::sole()->cause);
        $this->assertSame(0.0, (float) $this->tenant->fresh()->saldo_platform);
        $this->assertNull($this->panel($booking)['action_hint']);
    }

    public function test_the_reminder_opens_whatsapp_with_the_booking_and_no_link(): void
    {
        [$booking] = $this->booking(['provider' => 'midtrans', 'status' => 'sukses'], ['status' => 'paid', 'booking_code' => 'BKQ-ABC']);
        $this->as('kasir');

        $url = $this->panel($booking)['customer']['reminder_url'];

        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $this->assertSame(implode("\n", [
            'Halo Rani, kami dari Studio Senja mengingatkan booking Anda.',
            'Layanan: Foto Studio', 'Tanggal: Rabu, 4 November 2026', 'Jam: 10.00 – 11.00 WIB', 'Lokasi: Jl. Melati 5 & 7', 'Sampai jumpa.',
        ]), $query['text']);
        $this->assertStringNotContainsString('http', $query['text']);
    }

    public function test_the_reminder_is_offered_only_for_an_upcoming_booking_with_a_phone_number(): void
    {
        $this->as('pemilik');
        $online = ['provider' => 'singapay', 'payment_url' => 'https://pay.example/1'];
        [$waiting] = $this->booking($online + ['expired_at' => now()->addMinutes(15)]);
        $url = $this->panel($waiting)['customer']['reminder_url'];
        $this->assertStringContainsString(rawurlencode('masih menunggu pembayaran'), $url);

        foreach ([
            'no phone' => [['status' => 'sukses'], ['status' => 'paid', 'nomorhp' => '-']],
            'short phone' => [['status' => 'sukses'], ['status' => 'paid', 'nomorhp' => '0812']],
            'cancelled' => [['status' => 'gagal'], ['status' => 'cancelled']],
            'past' => [['status' => 'sukses'], ['status' => 'paid', 'tanggalbooking' => '2026-11-01']],
            'payment time is up' => [$online + ['expired_at' => now()->subMinutes(5)], []],
        ] as $case => [$payment, $attributes]) {
            [$booking] = $this->booking($payment, $attributes);
            $this->assertNull($this->panel($booking)['customer']['reminder_url'], $case);
        }
    }

    public function test_only_the_pemilik_sees_the_fee_breakdown(): void
    {
        [$booking, $payment] = $this->booking(['provider' => 'singapay', 'payment_url' => 'https://pay.example/1']);
        $this->tenant->subscriptions()->withoutGlobalScopes()->delete(); // Basic
        app(PaymentLifecycle::class)->transition($payment, PaymentTransition::ProviderSucceeded, 'qris');
        $this->givePlan($this->tenant);

        $this->as('pemilik');
        $panel = $this->panel($booking);
        $this->assertSame('Rp100.000', $panel['payment']['amount']);
        $this->assertSame([
            ['label' => 'Biaya SingaPay', 'amount' => '−Rp700'], ['label' => 'Biaya platform', 'amount' => '−Rp1.000'], ['label' => 'Masuk saldo', 'amount' => 'Rp98.300'],
        ], $panel['payment']['balance']);
        $this->assertStringContainsString('Biaya pembayaran online tidak kembali ke saldo.', collect($panel['actions'])->firstWhere('label', 'Batalkan booking')['confirm']['message']);

        $this->get(route('owner.payments', ['tab' => 'transaksi']))->assertOk()
            ->assertSee('Dibayar pelanggan')->assertSee('Biaya SingaPay')->assertSee('−Rp1.000')->assertSee('Rp98.300');
        $this->get(route('owner.payments', ['tab' => 'saldo']))->assertOk()
            ->assertSee('Rp98.300')->assertSeeInOrder(['Dibayar pelanggan', 'Rp100.000', 'dipotong biaya', 'Rp1.700']);
        $this->get(route('owner.payments'))->assertOk()->assertSee('Sudah dipotong biaya');
        $this->get(route('owner.payments', ['tab' => 'cara']))->assertOk()->assertSee('0,7% dari setiap pembayaran online')->assertSee('Tidak ada di paket Anda');
        $this->get(route('owner.dashboard'))->assertOk()->assertSee('Dibayar pelanggan, sebelum biaya')->assertSee('Rp100.000');

        foreach (['manajer', 'kasir'] as $role) {
            $this->as($role);
            $this->assertSame([], $this->panel($booking)['payment']['balance'], $role);
        }
    }

    public function test_the_platform_fee_of_basic_is_explained(): void
    {
        $this->tenant->subscriptions()->withoutGlobalScopes()->delete();
        $this->as('pemilik');

        $this->get(route('owner.payments', ['tab' => 'cara']))->assertOk()->assertSee('Rp1.000 per pembayaran online');
    }

    public function test_the_panel_links_to_the_customer_of_the_booking(): void
    {
        [$booking] = $this->booking(['status' => 'sukses'], ['status' => 'paid', 'email' => 'rani@example.com']);
        $this->as('pemilik');

        $url = $this->panel($booking)['customer']['panel_url'];

        $this->getJson($url)->assertOk()->assertJsonPath('name', 'Rani');
    }

    public function test_an_unpaid_booking_shows_what_is_due_until_its_time_is_over(): void
    {
        $this->as('pemilik');
        [$waiting] = $this->booking(['provider' => 'manual', 'metode' => 'cash', 'expired_at' => now()->addDay()]);
        $payment = $this->panel($waiting)['payment'];
        $this->assertSame(['Harus dibayar', 'Rp100.000'], [$payment['amount_label'], $payment['amount']]);

        [$lapsed] = $this->booking(['provider' => 'singapay', 'payment_url' => 'https://pay.example/1', 'expired_at' => now()->subHour()], ['namapelanggan' => 'Tidak Jadi']);
        $panel = $this->panel($lapsed);
        $this->assertSame('Waktu bayar habis', $panel['status']['label']);
        $this->assertSame(['Tidak dibayar', '—', null], [$panel['payment']['status']['label'], $panel['payment']['amount'], $panel['payment']['deadline']]);

        $this->get(route('owner.bookings', ['tab' => 'pending']))->assertOk()->assertSee('Harus dibayar')->assertDontSee('Tidak Jadi');
        $this->get(route('owner.bookings', ['tab' => 'cancelled']))->assertOk()->assertSee('Tidak Jadi')->assertSee('Waktu bayar habis');
    }

    public function test_an_open_cancellation_request_leaves_only_its_decision(): void
    {
        [$booking] = $this->booking(['provider' => 'singapay', 'status' => 'sukses'], ['status' => 'paid']);
        $this->as('kasir');
        $this->assertContains('Ajukan pembatalan', array_column($this->panel($booking)['actions'], 'label'));
        $this->post(route('owner.bookings.cancellation-requests.store', $booking->id), ['reason' => 'Diminta pelanggan'])->assertSessionHas('sukses');

        $panel = $this->panel($booking);
        $this->assertSame('Diminta pelanggan', $panel['cancellation']['reason']);
        $this->assertSame('Menunggu keputusan pemilik atau manajer.', $panel['action_hint']);
        $this->assertNull($panel['customer']['reminder_url']);
        $this->assertSame([], array_values(array_filter(array_column($panel['actions'], 'group'), fn (string $group): bool => $group !== 'link')));
        $this->assertNotContains('Ajukan pembatalan', array_column($panel['actions'], 'label'));

        $this->as('manajer');
        $actions = $this->panel($booking)['actions'];
        $this->assertSame(['Setujui pembatalan', 'Tolak permintaan'], array_column($actions, 'label'));
        $this->assertStringContainsString('refund penuh Rp100.000', $actions[0]['confirm']['message']);
        $this->get(route('owner.bookings'))->assertOk()->assertSee('refund penuh Rp100.000');

        $this->patch($actions[1]['url'], $actions[1]['fields'])->assertSessionHas('sukses');
        $this->assertNull($this->panel($booking)['cancellation']);
        $this->assertContains('Batalkan booking', array_column($this->panel($booking)['actions'], 'label'));
    }

    public function test_cancelling_again_from_an_old_tab_sends_nothing_and_says_so(): void
    {
        [$booking] = $this->booking(['provider' => 'manual', 'metode' => 'cash', 'status' => 'sukses'], ['status' => 'paid', 'email' => 'rani@example.com']);
        $this->as('pemilik');
        $cancel = fn () => $this->patch(route('owner.bookings.status', $booking->id), ['status' => 'cancelled', 'reason' => 'Studio tutup']);
        $cancel()->assertSessionHas('sukses');
        Mail::fake();
        $this->flushSession();

        $cancel()->assertSessionHasErrors(['error' => 'Booking ini sudah dibatalkan sebelumnya.'])->assertSessionMissing('sukses');

        Mail::assertNothingOutgoing();
        $this->assertContains('Dibatalkan: Studio tutup', array_column($this->panel($booking)['history'], 'text'));
    }

    private function as(string $role): User
    {
        if ($role === 'pemilik') {
            $this->actingAs($this->tenant->user);

            return $this->tenant->user;
        }
        $user = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        TenantMember::create(['idtenant' => $this->tenant->id, 'iduser' => $user->id, 'role' => $role, 'accepted_at' => now()]);
        $this->actingAs($user);

        return $user;
    }

    /** @return array<string, mixed> */
    private function panel(Booking $booking): array
    {
        return $this->getJson(route('owner.bookings.panel', $booking->id))->assertOk()->json();
    }

    /**
     * @param  array<string, mixed>  $payment
     * @param  array<string, mixed>  $booking
     * @return array{Booking, Payment}
     */
    private function booking(array $payment = [], array $booking = []): array
    {
        $service = Service::factory()->create(['idtenant' => $this->tenant->id, 'namalayanan' => 'Foto Studio']);
        $date = $booking['tanggalbooking'] ?? '2026-11-04';
        $schedule = Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $service->id, 'tanggal' => $date, 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00']);
        $paymentRow = Payment::factory()->create(['idtenant' => $this->tenant->id, 'jumlah' => 100000] + $payment);
        $bookingRow = Booking::factory()->create($booking + [
            'idtenant' => $this->tenant->id, 'idlayanan' => $service->id, 'idschedule' => $schedule->id, 'idpayment' => $paymentRow->id,
            'tanggalbooking' => $date, 'jam' => '10:00:00', 'status' => 'pending', 'namapelanggan' => 'Rani', 'nomorhp' => '0812-3456-7890',
        ]);

        return [$bookingRow, $paymentRow];
    }
}
