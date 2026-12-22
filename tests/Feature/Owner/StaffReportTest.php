<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Domain\Subscription\PlanCapability;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

/** Laporan → Staf (BQ-181 part 6, D-032 point 6). The period is November 2026. */
class StaffReportTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    private User $owner;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-20 08:00:00', 'Asia/Jakarta'));
        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id]);
        $this->givePlan($this->tenant, PlanCapability::PREMIUM);
        $this->actingAs($this->owner);
    }

    /** @param list<string> $times */
    private function booking(Service $service, ?Staff $staff, string $date, array $times, int $amount, string $status = 'completed'): Payment
    {
        $payment = Payment::factory()->create(['idtenant' => $service->idtenant, 'tipe' => 'booking', 'status' => 'sukses', 'jumlah' => $amount]);
        foreach ($times as $time) {
            Booking::factory()->create([
                'idtenant' => $service->idtenant, 'idlayanan' => $service->id, 'idschedule' => $this->slot($service, $date, $time)->id,
                'idpayment' => $payment->id, 'idstaff' => $staff?->id, 'tanggalbooking' => $date, 'jam' => $time.':00', 'status' => $status,
            ]);
        }

        return $payment;
    }

    private function slot(Service $service, string $date, string $time): Schedule
    {
        return Schedule::factory()->create([
            'idtenant' => $service->idtenant, 'idlayanan' => $service->id, 'tanggal' => $date,
            'jam_mulai' => $time.':00', 'jam_selesai' => substr($time, 0, 3).'59:00', 'status' => 'tersedia',
        ]);
    }

    private function changePlan(string $key): void
    {
        Subscription::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->update(['idplan' => $this->plan($key)->id]);
    }

    private function seedNovember(): void
    {
        $service = Service::factory()->create(['idtenant' => $this->tenant->id, 'is_active' => true, 'kapasitas' => 2]);
        $budi = Staff::factory()->create(['idtenant' => $this->tenant->id, 'name' => 'Budi', 'position' => 0]);
        // Sari works on Mondays only, so the open slot on Tuesday the 3rd is not her working time.
        $sari = Staff::factory()->create(['idtenant' => $this->tenant->id, 'name' => 'Sari', 'position' => 1, 'working_hours' => ['1' => ['start' => '08:00', 'end' => '12:00']]]);
        $budi->services()->sync([$service->id]);
        $sari->services()->sync([$service->id]);

        // Two hours of one checkout are one booking of 100.000, half of it refunded.
        $payment = $this->booking($service, $budi, '2026-11-02', ['09:00', '10:00'], 100000);
        Refund::create(['booking_id' => $payment->bookings()->withoutGlobalScopes()->value('id'), 'payment_id' => $payment->id, 'jumlah' => 50000, 'status' => 'pending']);
        $this->booking($service, $sari, '2026-11-02', ['11:00'], 70000, 'paid');
        $this->booking($service, null, '2026-11-03', ['09:00'], 30000);
        $this->booking($service, $budi, '2026-10-05', ['09:00'], 90000);
        Payment::withoutGlobalScopes()->where('jumlah', 90000)->update(['created_at' => '2026-10-05 09:00:00']);

        $other = Service::factory()->create(['idtenant' => Tenant::factory()->create()->id]);
        $this->booking($other, Staff::factory()->create(['idtenant' => $other->idtenant, 'name' => 'Orang lain']), '2026-11-02', ['09:00'], 990000);
    }

    public function test_each_person_shows_completed_bookings_net_revenue_and_occupancy(): void
    {
        $this->seedNovember();

        $response = $this->get(route('owner.analytics', ['tab' => 'staf']))->assertOk()->assertDontSee('Orang lain')
            ->assertSee('Budi menyelesaikan booking terbanyak pada periode ini.');

        // Four hours were open: 09, 10 and 11 on Monday and 09 on Tuesday.
        $this->assertSame([
            ['name' => 'Budi', 'completed' => 1, 'revenue' => 50000.0, 'usedMinutes' => 120, 'offeredMinutes' => 240, 'rate' => 50.0],
            ['name' => 'Sari', 'completed' => 0, 'revenue' => 70000.0, 'usedMinutes' => 60, 'offeredMinutes' => 180, 'rate' => 33.3],
            ['name' => 'Tanpa staf', 'completed' => 1, 'revenue' => 30000.0, 'usedMinutes' => 0, 'offeredMinutes' => 0, 'rate' => null],
        ], $response->viewData('report')['staff']);
        $this->assertSame(150000.0, $response->viewData('report')['summary']['revenue']);
    }

    public function test_the_export_writes_the_same_figures(): void
    {
        $this->seedNovember();

        $csv = $this->get(route('owner.analytics.export', ['tab' => 'staf']))->assertOk()->streamedContent();

        $this->assertStringContainsString('Budi,1,50000,120,240,50', $csv);
        $this->assertStringContainsString('Sari,0,70000,60,180,33.3', $csv);
        $this->assertStringNotContainsString('Orang lain', $csv);
    }

    public function test_below_premium_the_figures_and_the_export_are_refused(): void
    {
        $this->seedNovember();

        foreach ([PlanCapability::BASIC, PlanCapability::BASIC_PLUS, 'medium'] as $plan) {
            $this->changePlan($plan);
            $response = $this->get(route('owner.analytics', ['tab' => 'staf']))->assertOk()
                ->assertSee('Laporan per staf tersedia di paket Premium')->assertDontSee('Budi');
            $this->assertNull($response->viewData('report')['staff']);
            $this->assertNull($response->viewData('report')['summary']);
            $this->get(route('owner.analytics.export', ['tab' => 'staf']))->assertRedirect(route('owner.subscription'));
        }
    }
}
