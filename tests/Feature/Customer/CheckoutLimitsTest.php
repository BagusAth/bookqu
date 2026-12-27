<?php

declare(strict_types=1);

namespace Tests\Feature\Customer;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Infrastructure\Payments\Midtrans\MidtransPaymentGateway;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\DateIs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/** FR-BOOKING-026: one visitor cannot hold the whole schedule of a business. */
class CheckoutLimitsTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();
        Http::preventStrayRequests();
        config(['payment.default' => 'midtrans']);
        $this->mock(MidtransPaymentGateway::class, function ($gateway): void {
            $gateway->shouldReceive('getDriverName')->andReturn('midtrans');
            $gateway->shouldReceive('createBookingPayment')->andReturnUsing(function (Payment $payment): array {
                $payment->update(['snap_token' => 'x']);

                return ['snap_token' => 'x'];
            });
        });
        $this->tenant = Tenant::factory()->create(['slug' => 'lapangan-uji', 'payment_mode' => 'platform']);
        app(CreateTrialSubscription::class)->execute($this->tenant)?->forceFill(['created_at' => now()->subMinute()])->save();
        $this->service = Service::factory()->create(['idtenant' => $this->tenant->id, 'harga' => 100000, 'durasi' => 30, 'is_active' => true]);
    }

    public function test_one_checkout_holds_at_most_24_sessions(): void
    {
        $this->checkout(1, 25, '081234567890')->assertSessionHasErrors(['jam' => 'Satu reservasi paling banyak 24 sesi. Kurangi pilihan sesinya.']);
        $this->assertSame(0, $this->held());

        $this->checkout(2, 24, '081234567890')->assertSessionHasNoErrors();
        $this->assertSame(24, $this->held());
    }

    public function test_one_phone_number_holds_at_most_three_unpaid_orders(): void
    {
        foreach (['081234567890', '+62 812-3456-7890', '6281234567890'] as $index => $phone) {
            $this->checkout($index + 1, 1, $phone)->assertSessionHasNoErrors();
        }

        $this->checkout(4, 1, '0812 3456 7890')->assertSessionHasErrors('nomorhp');
        $this->assertSame(3, $this->held());
        $this->checkout(4, 1, '081299999999')->assertSessionHasNoErrors();

        Payment::withoutGlobalScopes()->update(['status' => 'sukses']);
        Booking::withoutGlobalScopes()->update(['status' => 'paid']);
        $this->checkout(5, 1, '081234567890')->assertSessionHasNoErrors();
    }

    public function test_one_address_books_at_most_48_sessions_an_hour_even_when_they_are_free(): void
    {
        $this->service->update(['harga' => 0]);
        $this->checkout(1, 24, '081200000001')->assertSessionHasNoErrors();
        $this->checkout(2, 24, '081200000002')->assertSessionHasNoErrors();

        $this->checkout(3, 1, '081200000003')->assertSessionHasErrors('checkout');
        $this->assertSame(48, $this->held());

        $this->travel(61)->minutes();
        $this->checkout(3, 1, '081200000003')->assertSessionHasNoErrors();
    }

    /** @return TestResponse<Response> */
    private function checkout(int $day, int $sessions, string $phone): TestResponse
    {
        $this->flushSession();
        $date = now('Asia/Jakarta')->addDays($day)->toDateString();
        $slots = array_map(function (int $index) use ($date): Schedule {
            $start = sprintf('%02d:%02d:00', 8 + intdiv($index, 2), $index % 2 * 30);

            return Schedule::withoutGlobalScopes()->where('idlayanan', $this->service->id)->where(DateIs::on('tanggal', $date))->where('jam_mulai', $start)->first()
                ?? Schedule::create([
                    'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'tanggal' => $date, 'jam_mulai' => $start,
                    'jam_selesai' => sprintf('%02d:%02d:00', 8 + intdiv($index + 1, 2), ($index + 1) % 2 * 30), 'status' => 'tersedia',
                ]);
        }, range(0, $sessions - 1));

        $this->post('/lapangan-uji/booking/select-program', ['service_id' => $this->service->id]);
        $chosen = $this->post('/lapangan-uji/booking/select-schedule', [
            'tanggal' => $date,
            'jam' => array_map(fn (Schedule $slot): string => substr((string) $slot->jam_mulai, 0, 5), $slots),
            'schedule_ids' => array_map(fn (Schedule $slot): int => (int) $slot->id, $slots),
        ]);
        if (session()->has('errors')) {
            return $chosen;
        }

        return $this->post('/lapangan-uji/booking/checkout', ['namapelanggan' => 'Budi Santoso', 'nomorhp' => $phone, 'email' => 'budi@example.com']);
    }

    private function held(): int
    {
        return Booking::withoutGlobalScopes()->whereIn('status', ['pending', 'paid'])->count();
    }
}
