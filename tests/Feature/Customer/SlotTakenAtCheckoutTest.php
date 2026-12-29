<?php

declare(strict_types=1);

namespace Tests\Feature\Customer;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** BQ-216 (D-047): a time that someone else took while the form was open leads to another time, not to a dead end. */
class SlotTakenAtCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_customer_hears_which_time_was_taken_and_nobody_is_booked_twice(): void
    {
        Mail::fake();
        Notification::fake();
        $this->travelTo(Carbon::parse('2026-12-29 09:00:00', 'Asia/Jakarta'));
        $tenant = Tenant::factory()->create(['slug' => 'studio-uji']);
        app(CreateTrialSubscription::class)->execute($tenant);
        $service = Service::factory()->create(['idtenant' => $tenant->id, 'harga' => 0, 'durasi' => 60, 'is_active' => true]);
        $slot = Schedule::factory()->create(['idtenant' => $tenant->id, 'idlayanan' => $service->id, 'tanggal' => '2027-01-08', 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00', 'status' => 'tersedia']);

        $this->post('/studio-uji/booking/select-program', ['service_id' => $service->id]);
        $this->post('/studio-uji/booking/select-schedule', ['tanggal' => '2027-01-08', 'jam' => ['10:00'], 'schedule_ids' => [$slot->id]])->assertSessionHasNoErrors();
        Booking::factory()->create([
            'idtenant' => $tenant->id, 'idlayanan' => $service->id, 'idschedule' => $slot->id,
            'tanggalbooking' => '2027-01-08', 'jam' => '10:00:00', 'status' => 'paid',
        ]);

        $refused = $this->post('/studio-uji/booking/checkout', ['namapelanggan' => 'Budi Santoso', 'nomorhp' => '081234567890', 'email' => 'budi@example.com']);

        $refused->assertRedirect()->assertSessionHasErrors('jam');
        $this->followRedirects($refused)->assertOk()->assertSeeText('Jam 10.00 baru saja diambil')->assertSeeText('Data Anda sudah tersimpan.');
        $this->assertSame(1, Booking::withoutGlobalScopes()->count());
    }
}
