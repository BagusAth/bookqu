<?php

declare(strict_types=1);

namespace Tests\Feature\Customer;

use App\Domain\Subscription\PlanCapability;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\GivesPlan;
use Tests\Concerns\UsesCustomerAccess;
use Tests\TestCase;

/** Choosing a staff member on the storefront and seeing the name afterwards (BQ-181 part 5, D-032 points 5 and 9). */
class ChooseStaffTest extends TestCase
{
    use GivesPlan, RefreshDatabase, UsesCustomerAccess;

    private const DATE = '2026-11-03';

    private User $owner;

    private Tenant $tenant;

    private Service $service;

    private Staff $budi;

    private Staff $sari;

    /** @var array<string, Schedule> */
    private array $slots = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-02 08:00:00', 'Asia/Jakarta'));
        Mail::fake();
        Notification::fake();

        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id, 'slug' => 'barber-budi']);
        $this->givePlan($this->tenant, PlanCapability::BASIC_PLUS);
        $this->service = Service::factory()->create(['idtenant' => $this->tenant->id, 'namalayanan' => 'Potong Rambut', 'is_active' => true, 'harga' => 0, 'durasi' => 60, 'kapasitas' => 2]);
        foreach (['10:00', '13:00'] as $time) {
            $this->slots[$time] = Schedule::factory()->create([
                'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'tanggal' => self::DATE,
                'jam_mulai' => $time.':00', 'jam_selesai' => substr($time, 0, 3).'59:00', 'status' => 'tersedia',
            ]);
        }
        $this->budi = $this->staff('Budi', 0);
        $this->sari = $this->staff('Sari', 1);
    }

    private function staff(string $name, int $position): Staff
    {
        $staff = Staff::factory()->create(['idtenant' => $this->tenant->id, 'name' => $name, 'position' => $position]);
        $staff->services()->sync([$this->service->id]);

        return $staff;
    }

    private function paid(string $time, Staff $staff): Booking
    {
        $payment = Payment::factory()->create(['idtenant' => $this->tenant->id, 'tipe' => 'booking', 'status' => 'sukses', 'jumlah' => 50000]);
        $booking = Booking::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $this->slots[$time]->id, 'idpayment' => $payment->id,
            'idstaff' => $staff->id, 'tanggalbooking' => self::DATE, 'jam' => $time.':00', 'status' => 'paid', 'booking_code' => 'BKQ-'.$time[1].'STAF',
        ]);
        $payment->update(['idbooking' => $booking->id]);

        return $booking;
    }

    private function chooseService(): void
    {
        $this->post('/barber-budi/booking/select-program', ['service_id' => $this->service->id])->assertRedirect('/barber-budi/booking/schedule');
    }

    /** @return array<string, mixed> */
    private function selection(string $time, int|string $staffId): array
    {
        return ['tanggal' => self::DATE, 'jam' => [$time], 'schedule_ids' => [$this->slots[$time]->id], 'staff_id' => $staffId];
    }

    public function test_a_customer_chooses_a_person_and_books_them(): void
    {
        $this->paid('10:00', $this->budi);
        $this->chooseService();

        $this->get('/barber-budi/booking/schedule?tanggal='.self::DATE)->assertOk()->assertSeeInOrder(['Siapa saja', 'Budi', 'Sari']);
        $this->getJson('/barber-budi/booking/schedule/slots?tanggal='.self::DATE.'&staff='.$this->budi->id)->assertOk()
            ->assertJsonPath('morning.0.is_available', false)->assertJsonPath('afternoon.0.is_available', true);
        $this->getJson('/barber-budi/booking/schedule/slots?tanggal='.self::DATE)->assertOk()->assertJsonPath('morning.0.is_available', true);

        $this->post('/barber-budi/booking/select-schedule', $this->selection('13:00', $this->budi->id))->assertRedirect('/barber-budi/booking/checkout');
        $this->get('/barber-budi/booking/checkout')->assertOk()->assertSee('Budi');
        $this->post('/barber-budi/booking/checkout', ['namapelanggan' => 'Rani', 'email' => 'rani@example.com', 'nomorhp' => '081234567890'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bookings', ['idschedule' => $this->slots['13:00']->id, 'idstaff' => $this->budi->id, 'status' => 'paid']);
    }

    public function test_a_busy_person_cannot_be_submitted_and_anyone_clears_an_earlier_choice(): void
    {
        $this->paid('10:00', $this->budi);
        $this->chooseService();

        $this->post('/barber-budi/booking/select-schedule', $this->selection('10:00', $this->budi->id))->assertSessionHasErrors();
        $this->post('/barber-budi/booking/select-schedule', $this->selection('10:00', ''))->assertRedirect('/barber-budi/booking/checkout');
        $this->post('/barber-budi/booking/checkout', ['namapelanggan' => 'Rani', 'email' => 'rani@example.com', 'nomorhp' => '081234567890'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bookings', ['namapelanggan' => 'Rani', 'idschedule' => $this->slots['10:00']->id, 'idstaff' => $this->sari->id]);
    }

    public function test_without_choose_staff_nobody_is_offered_and_a_submitted_person_is_refused(): void
    {
        Subscription::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->delete();
        $this->chooseService();

        $this->get('/barber-budi/booking/schedule?tanggal='.self::DATE)->assertOk()->assertDontSee('Siapa saja')->assertDontSee('Sari');
        $this->post('/barber-budi/booking/select-schedule', $this->selection('13:00', $this->budi->id))->assertSessionHasErrors('staff_id');
        $foreign = Staff::factory()->create(['idtenant' => Tenant::factory()->create()->id]);
        $this->post('/barber-budi/booking/select-schedule', $this->selection('13:00', $foreign->id))->assertSessionHasErrors('staff_id');
    }

    public function test_the_name_is_shown_to_the_customer_and_the_team(): void
    {
        $booking = $this->paid('10:00', $this->budi);

        $this->grantCustomerAccess($booking);
        $this->get(route('booking.manage', $booking->booking_code))->assertOk()->assertSee('Staf: Budi');
        $this->get(route('booking.manage.invoice', $booking->booking_code))->assertOk()->assertSee('Staf: Budi');

        $this->actingAs($this->owner);
        $this->getJson(route('owner.bookings.panel', $booking->id))->assertOk()->assertJsonPath('staff', 'Budi');
        $this->get(route('owner.bookings', ['tab' => 'upcoming']))->assertOk()->assertSee('Budi');
        $this->get(route('owner.calendar', ['date' => self::DATE]))->assertOk()->assertSee('Budi');
        $this->get(route('owner.calendar', ['date' => self::DATE, 'view' => 'week']))->assertOk()->assertSee('Budi');
    }

    public function test_the_team_records_a_walk_in_for_a_free_person_only(): void
    {
        $this->paid('10:00', $this->budi);
        $this->actingAs($this->owner);
        $slots = $this->getJson(route('owner.bookings.walkin-slots', ['date' => self::DATE, 'picker' => 1]))->assertOk()->json('slots');
        $this->assertSame([['Sari'], ['Budi', 'Sari']], array_map(fn (array $slot): array => array_column($slot['staff'], 'name'), $slots));

        $form = ['idschedule' => $this->slots['10:00']->id, 'namapelanggan' => 'Rani', 'nomorhp' => '081234567890', 'metode' => 'cash', 'peserta' => 1];
        $this->postJson(route('owner.bookings.walkin'), ['idstaff' => $this->budi->id] + $form)->assertConflict();
        $foreign = Staff::factory()->create(['idtenant' => Tenant::factory()->create()->id]);
        $this->postJson(route('owner.bookings.walkin'), ['idstaff' => $foreign->id] + $form)->assertJsonValidationErrors('idstaff');
        $this->postJson(route('owner.bookings.walkin'), ['idstaff' => $this->sari->id] + $form)->assertCreated();

        $this->assertDatabaseHas('bookings', ['namapelanggan' => 'Rani', 'idstaff' => $this->sari->id]);
        // Both people are taken at ten, so the calendar no longer offers the slot.
        $this->get(route('owner.calendar', ['date' => self::DATE]))->assertOk()
            ->assertViewHas('days', fn (array $days): bool => array_column($days[self::DATE]['slots'], 'walkIn') === [false, true]);
    }
}
