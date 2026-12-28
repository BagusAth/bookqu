<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

/** Laporan → Pelanggan: who books most and how far ahead (owner-portal.md §8.13). The period is November 2026. */
class CustomerReportTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-20 08:00:00', 'Asia/Jakarta'));
        $this->tenant = Tenant::factory()->create(['iduser' => User::factory()->create(['role' => 'owner', 'email_verified_at' => now()])->id]);
        $this->givePlan($this->tenant);
    }

    private function booking(Service $service, string $customer, string $session, string $madeAt, int $slots = 1): void
    {
        $payment = Payment::factory()->create(['idtenant' => $service->idtenant, 'tipe' => 'booking', 'status' => 'sukses', 'created_at' => $madeAt]);
        Booking::factory()->count($slots)->create([
            'idtenant' => $service->idtenant, 'idlayanan' => $service->id, 'idpayment' => $payment->id, 'status' => 'paid',
            'namapelanggan' => $customer, 'email' => strtolower($customer).'@example.test', 'tanggalbooking' => $session, 'created_at' => $madeAt,
        ]);
    }

    /** @return array<string, mixed> */
    private function customers(): array
    {
        return $this->actingAs($this->tenant->user)->get(route('owner.analytics', ['tab' => 'pelanggan']))->assertOk()->viewData('report')['customers'];
    }

    public function test_the_customers_who_booked_most_come_first_with_the_service_they_chose_most(): void
    {
        $photo = Service::factory()->create(['idtenant' => $this->tenant->id, 'namalayanan' => 'Foto']);
        $video = Service::factory()->create(['idtenant' => $this->tenant->id, 'namalayanan' => 'Video']);
        $this->booking($photo, 'Rani', '2026-11-21', '2026-11-10 08:00:00');
        $this->booking($video, 'Rani', '2026-11-22', '2026-11-11 08:00:00');
        $this->booking($video, 'Rani', '2026-11-23', '2026-11-12 08:00:00');
        // Four slots of one checkout are one booking.
        $this->booking($photo, 'Budi', '2026-11-21', '2026-11-10 08:00:00', 4);
        foreach (['Cici', 'Dodi', 'Evi', 'Fani', 'Gita'] as $name) {
            $this->booking($photo, $name, '2026-11-24', '2026-11-13 08:00:00');
        }
        $other = Service::factory()->create(['idtenant' => Tenant::factory()->create()->id]);
        $this->booking($other, 'Asing', '2026-11-21', '2026-11-10 08:00:00');

        $customers = $this->customers();

        $this->assertSame(7, $customers['active']);
        $this->assertSame(['Rani', 'Budi', 'Cici', 'Dodi', 'Evi', 'Fani'], array_column($customers['top'], 'name'));
        $this->assertSame([3, 1, 1, 1, 1, 1], array_column($customers['top'], 'bookings'));
        $this->assertSame('Video', $customers['top'][0]['service']);
    }

    public function test_bookings_are_grouped_by_the_days_between_booking_and_session(): void
    {
        $service = Service::factory()->create(['idtenant' => $this->tenant->id]);
        // Late in the evening for the next morning is one day ahead, not the same day.
        foreach ([['2026-11-10', '2026-11-10 07:00:00'], ['2026-11-11', '2026-11-10 23:30:00'], ['2026-11-12', '2026-11-10 08:00:00'], ['2026-11-13', '2026-11-10 08:00:00'],
            ['2026-11-17', '2026-11-10 08:00:00'], ['2026-11-18', '2026-11-10 08:00:00']] as [$session, $madeAt]) {
            $this->booking($service, 'Rani', $session, $madeAt, 2);
        }
        // Written down after the session took place: no answer to "how far ahead".
        $this->booking($service, 'Rani', '2026-11-05', '2026-11-10 08:00:00');

        $lead = $this->customers()['leadTimes'];

        $this->assertSame([1, 2, 2, 1], array_column($lead['buckets'], 'count'));
        $this->assertSame(6, $lead['total']);
        $this->assertSame(3.5, $lead['average']);
    }

    public function test_a_period_without_bookings_says_so_instead_of_drawing_empty_bars(): void
    {
        $service = Service::factory()->create(['idtenant' => $this->tenant->id]);
        $this->booking($service, 'Rani', '2026-10-05', '2026-10-01 08:00:00');

        $this->actingAs($this->tenant->user)->get(route('owner.analytics', ['tab' => 'pelanggan']))->assertOk()
            ->assertSee('Belum ada yang memesan bulan ini.')->assertDontSee('Paling sering memesan')->assertDontSee('hari sesinya');
    }
}
