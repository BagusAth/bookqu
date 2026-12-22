<?php

declare(strict_types=1);

namespace Tests\Feature\Booking;

use App\Actions\Booking\CreateBooking;
use App\Actions\Booking\CreateWalkInBooking;
use App\Actions\Booking\RescheduleBooking;
use App\Actions\Schedule\GetAvailableSchedules;
use App\Actions\Staff\GetStaffChoices;
use App\Domain\Booking\StaffRoster;
use App\Domain\Subscription\PlanCapability;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

/**
 * Bookable staff (BQ-181 part 5, D-032 points 5, 9, 13 and 15). The clock is Monday 2026-11-02 08:00 WIB and
 * every slot is on Tuesday.
 */
class BookableStaffTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    private const DATE = '2026-11-03';

    private User $owner;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-02 08:00:00', 'Asia/Jakarta'));
        Mail::fake();
        Notification::fake();

        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id]);
        $this->givePlan($this->tenant, PlanCapability::BASIC_PLUS);
        app(TenantContext::class)->setTenantId((int) $this->tenant->id);
    }

    private function service(int $capacity = 1): Service
    {
        return Service::factory()->create(['idtenant' => $this->tenant->id, 'is_active' => true, 'harga' => 0, 'durasi' => 60, 'kapasitas' => $capacity]);
    }

    private function slot(Service $service, string $start = '10:00', int $minutes = 60): Schedule
    {
        return Schedule::factory()->create([
            'idtenant' => $service->idtenant, 'idlayanan' => $service->id, 'tanggal' => self::DATE,
            'jam_mulai' => $start.':00', 'jam_selesai' => Carbon::parse($start)->addMinutes($minutes - 1)->format('H:i:s'),
            'status' => 'tersedia',
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function staff(string $name, array $attributes = [], Service ...$services): Staff
    {
        $staff = Staff::factory()->create(['idtenant' => $this->tenant->id, 'name' => $name] + $attributes);
        $staff->services()->sync(array_map(fn (Service $service): int => (int) $service->id, $services));

        return $staff;
    }

    /** @return array<string, mixed> */
    private function book(Service $service, Schedule $slot, ?Staff $staff = null): array
    {
        app(TenantContext::class)->setTenantId((int) $this->tenant->id);

        $result = app(CreateBooking::class)->execute($this->tenant->fresh(), $service, self::DATE,
            [substr((string) $slot->jam_mulai, 0, 5)], [$slot->id],
            ['namapelanggan' => 'Rani', 'nomorhp' => '081234567890', 'email' => 'rani@example.com', 'catatan' => null],
            staffId: $staff?->id);
        // Order ids of free bookings carry three random digits per second; keep two bookings of one test apart.
        if (isset($result['payment'])) {
            $result['payment']->update(['order_id' => 'FREE-TEST-'.$result['payment']->id]);
        }

        return $result;
    }

    private function booking(Schedule $slot, ?Staff $staff, string $status = 'paid'): Booking
    {
        $payment = Payment::factory()->create(['idtenant' => $slot->idtenant, 'tipe' => 'booking', 'status' => $status === 'pending' ? 'pending' : 'sukses', 'jumlah' => 100000]);

        return Booking::factory()->create([
            'idtenant' => $slot->idtenant, 'idlayanan' => $slot->idlayanan, 'idschedule' => $slot->id, 'idpayment' => $payment->id,
            'idstaff' => $staff?->id, 'tanggalbooking' => $slot->tanggal, 'jam' => $slot->jam_mulai, 'status' => $status,
        ]);
    }

    /** @return list<string> */
    private function openTimes(Service $service, ?Staff $staff = null): array
    {
        $slots = app(GetAvailableSchedules::class)->getTimeSlots($this->tenant->fresh(), $service, self::DATE, $staff?->id);

        return array_values(array_map(fn (array $slot): string => substr($slot['time'], 0, 5), array_filter($slots, fn (array $slot): bool => $slot['is_available'])));
    }

    private function changePlan(string $key): void
    {
        Subscription::where('idtenant', $this->tenant->id)->update(['idplan' => $this->plan($key)->id]);
    }

    public function test_a_business_without_staff_books_as_before(): void
    {
        $service = $this->service(2);
        $slot = $this->slot($service);

        $this->assertArrayNotHasKey('error', $this->book($service, $slot));
        $this->assertArrayNotHasKey('error', $this->book($service, $slot));

        $this->assertSame([null, null], Booking::pluck('idstaff')->all());
    }

    public function test_a_booking_made_before_the_staff_keeps_the_only_person_who_can_serve_it(): void
    {
        [$cut, $wash] = [$this->service(2), $this->service()];
        [$cutSlot, $washSlot, $later] = [$this->slot($cut), $this->slot($wash), $this->slot($wash, '11:00')];
        $old = $this->booking($cutSlot, null);
        $budi = $this->staff('Budi', [], $cut, $wash);

        $this->assertSame([], $this->openTimes($cut));
        $this->assertSame(['11:00'], $this->openTimes($wash));
        $this->assertSame(['11:00'], $this->openTimes($wash, $budi));
        $this->assertArrayHasKey('error', $this->book($wash, $washSlot, $budi));
        $this->assertArrayNotHasKey('error', $this->book($wash, $later));

        $old->update(['status' => 'cancelled']);
        $this->assertSame(['10:00'], $this->openTimes($wash));
    }

    public function test_a_booking_without_staff_holds_a_person_only_while_nobody_else_can_serve_it(): void
    {
        [$cut, $wash] = [$this->service(), $this->service()];
        $this->booking($this->slot($cut), null);
        $this->slot($wash);
        $budi = $this->staff('Budi', [], $cut, $wash);
        $this->assertSame([], $this->openTimes($wash, $budi));

        // Ayu can serve the old booking, so Budi is free for the other service.
        $ayu = $this->staff('Ayu', [], $cut);
        $this->assertSame(['10:00'], $this->openTimes($wash, $budi));

        // Outside her working hours Ayu cannot, and Budi is needed again.
        $ayu->update(['working_hours' => [2 => ['start' => '13:00', 'end' => '17:00']]]);
        $this->assertSame([], $this->openTimes($wash, $budi));
    }

    public function test_a_booking_without_staff_can_still_be_rescheduled(): void
    {
        $cut = $this->service();
        $old = $this->booking($this->slot($cut), null);
        $this->slot($cut, '10:30');
        $budi = $this->staff('Budi', [], $cut);

        $this->assertSame([$budi->id], StaffRoster::forBooking($old, self::DATE, self::DATE)->freeFor(self::DATE, '10:30', '11:29'));
        $this->assertSame([], StaffRoster::forService((int) $this->tenant->id, (int) $cut->id, self::DATE, self::DATE)->freeFor(self::DATE, '10:30', '11:29'));
    }

    public function test_a_chosen_staff_member_serves_one_booking_at_a_time_across_services(): void
    {
        [$cut, $wash] = [$this->service(), $this->service()];
        $budi = $this->staff('Budi', [], $cut, $wash);
        $cutSlot = $this->slot($cut, '10:00');
        $overlap = $this->slot($wash, '10:30');
        $later = $this->slot($wash, '11:30');

        $this->assertArrayNotHasKey('error', $this->book($cut, $cutSlot, $budi));
        $this->assertSame(['11:30'], $this->openTimes($wash, $budi));

        $this->assertArrayHasKey('error', $this->book($wash, $overlap, $budi));
        $this->assertSame(1, Booking::count());

        $this->assertArrayNotHasKey('error', $this->book($wash, $later, $budi));
        $this->assertSame([$budi->id, $budi->id], Booking::pluck('idstaff')->all());
    }

    public function test_the_database_refuses_one_person_twice_on_a_slot_until_the_first_is_cancelled(): void
    {
        $service = $this->service(2);
        $budi = $this->staff('Budi', [], $service);
        $slot = $this->slot($service);
        $first = $this->booking($slot, $budi);

        try {
            $this->booking($slot, $budi);
            $this->fail('A second booking of one person on a slot was stored.');
        } catch (UniqueConstraintViolationException) {
            $this->assertSame(1, Booking::where('idstaff', $budi->id)->count());
        }

        $first->update(['status' => 'cancelled']);
        $this->assertTrue($this->booking($slot, $budi)->exists);
    }

    public function test_the_database_guard_covers_every_status_that_holds_a_person(): void
    {
        $service = $this->service(2);
        $budi = $this->staff('Budi', [], $service);
        foreach (['pending', 'paid', 'completed', 'no_show', 'cancelled'] as $hour => $status) {
            $slot = $this->slot($service, sprintf('%02d:00', 10 + $hour));
            $this->booking($slot, $budi, $status);

            $this->assertSame($status === 'cancelled' ? null : $budi->id, Booking::where('idschedule', $slot->id)->value('active_idstaff'));
        }
    }

    public function test_anyone_assigns_the_free_person_with_the_fewest_bookings_that_day(): void
    {
        $service = $this->service(2);
        $budi = $this->staff('Budi', ['position' => 0], $service);
        $sari = $this->staff('Sari', ['position' => 1], $service);
        $morning = $this->slot($service, '09:00');
        $slot = $this->slot($service, '10:00');
        $this->booking($morning, $budi);

        $this->assertArrayNotHasKey('error', $this->book($service, $slot));
        $this->assertArrayNotHasKey('error', $this->book($service, $slot));

        $this->assertSame([$sari->id, $budi->id], Booking::where('idschedule', $slot->id)->orderBy('id')->pluck('idstaff')->all());
        $this->assertNotContains('10:00', $this->openTimes($service));
    }

    public function test_everyone_busy_closes_the_slot_even_with_seats_left(): void
    {
        $service = $this->service(3);
        $this->staff('Budi', [], $service);
        $slot = $this->slot($service);

        $this->assertArrayNotHasKey('error', $this->book($service, $slot));
        $this->assertSame([], $this->openTimes($service));
        $this->assertArrayHasKey('error', $this->book($service, $slot));
    }

    public function test_times_follow_the_working_hours_of_the_chosen_person(): void
    {
        $service = $this->service(2);
        $budi = $this->staff('Budi', ['working_hours' => ['2' => ['start' => '09:00', 'end' => '12:00']]], $service);
        $sari = $this->staff('Sari', ['position' => 1, 'working_hours' => ['3' => ['start' => '09:00', 'end' => '17:00']]], $service);
        foreach (['09:00', '11:00', '11:30', '14:00'] as $time) {
            $this->slot($service, $time);
        }

        $this->assertSame(['09:00', '11:00'], $this->openTimes($service, $budi));
        $this->assertSame([], $this->openTimes($service, $sari));
        $this->assertSame(['09:00', '11:00'], $this->openTimes($service));
        $afternoon = Schedule::where('jam_mulai', '14:00:00')->firstOrFail();
        $this->assertArrayHasKey('error', $this->book($service, $afternoon, $budi));
    }

    public function test_a_service_whose_staff_are_all_off_is_not_bookable(): void
    {
        $service = $this->service();
        $this->staff('Budi', ['is_active' => false], $service);
        $slot = $this->slot($service);

        $this->assertSame([], $this->openTimes($service));
        $this->assertArrayHasKey('error', $this->book($service, $slot));
    }

    public function test_a_downgrade_keeps_the_first_staff_member_and_an_upgrade_brings_everyone_back(): void
    {
        $service = $this->service(3);
        $budi = $this->staff('Budi', ['position' => 0], $service);
        $sari = $this->staff('Sari', ['position' => 1], $service);
        $slot = $this->slot($service);
        $kept = $this->booking($slot, $sari);
        $names = fn (): array => array_map(fn (Staff $staff): string => $staff->name, StaffRoster::bookable((int) $this->tenant->id));

        $this->changePlan(PlanCapability::BASIC);
        $this->assertSame(['Budi'], $names());
        $this->assertSame('paid', $kept->fresh()->status);
        $this->assertSame($sari->id, $kept->fresh()->idstaff);
        $this->assertTrue($sari->fresh()->is_active);
        // Without choose-staff nobody is offered, and the server gives the booking to the person in use.
        $this->assertSame([], app(GetStaffChoices::class)->execute($this->tenant, $service));
        $this->assertArrayHasKey('error', $this->book($service, $slot, $budi));
        $this->assertArrayNotHasKey('error', $this->book($service, $slot));
        $this->assertSame($budi->id, Booking::latest('id')->value('idstaff'));

        $this->changePlan(PlanCapability::PREMIUM);
        $this->assertSame(['Budi', 'Sari'], $names());
    }

    public function test_a_retired_plan_keeps_all_its_staff_bookable(): void
    {
        $service = $this->service();
        foreach (range(1, 6) as $number) {
            $this->staff('Staf '.$number, ['position' => $number], $service);
        }
        $this->changePlan('small');

        $this->assertCount(6, StaffRoster::bookable((int) $this->tenant->id));
    }

    public function test_a_person_of_another_business_or_service_is_refused(): void
    {
        $service = $this->service(2);
        $this->staff('Budi', [], $service);
        $otherService = $this->staff('Sari', ['position' => 1], $this->service());
        $foreign = Staff::factory()->create(['idtenant' => Tenant::factory()->create()->id]);
        $slot = $this->slot($service);

        foreach ([$otherService, $foreign] as $staff) {
            $this->assertNull(app(GetStaffChoices::class)->accept($this->tenant, $service, $staff->id));
            $this->assertArrayHasKey('error', $this->book($service, $slot, $staff));
        }
        $this->assertSame(0, Booking::count());
    }

    public function test_a_reschedule_keeps_the_person_and_is_refused_when_they_are_busy(): void
    {
        $service = $this->service(2);
        $budi = $this->staff('Budi', [], $service);
        $sari = $this->staff('Sari', ['position' => 1], $service);
        $booking = $this->booking($this->slot($service, '10:00'), $budi);
        $busy = $this->slot($service, '13:00');
        $free = $this->slot($service, '15:00');
        $this->booking($busy, $budi);

        $refused = app(RescheduleBooking::class)->execute($booking, $busy->id, 'owner');
        $this->assertFalse($refused['success']);
        $this->assertSame('STAFF_BUSY', $refused['error_code']);
        $this->assertStringContainsString('Budi', $refused['error']);

        $this->assertTrue(app(RescheduleBooking::class)->execute($booking->fresh(), $free->id, 'owner')['success']);
        $this->assertSame($budi->id, $booking->fresh()->idstaff);
        $this->assertNotSame($sari->id, $booking->fresh()->idstaff);
    }

    public function test_an_expired_hold_frees_the_person_and_stays_closed(): void
    {
        [$cut, $wash] = [$this->service(), $this->service()];
        $budi = $this->staff('Budi', [], $cut, $wash);
        $hold = $this->booking($this->slot($cut, '10:00'), $budi, 'pending');
        $hold->payment->update(['expired_at' => now()->subHours(2)]);
        Booking::whereKey($hold->id)->update(['created_at' => now()->subHours(3)]);

        $this->assertArrayNotHasKey('error', $this->book($wash, $this->slot($wash, '10:30'), $budi));
        $this->assertSame('cancelled', $hold->fresh()->status);
    }

    public function test_a_walk_in_takes_the_chosen_person_or_anyone_free(): void
    {
        $service = $this->service(2);
        $budi = $this->staff('Budi', [], $service);
        $sari = $this->staff('Sari', ['position' => 1], $service);
        $slot = $this->slot($service);
        $data = ['idschedule' => $slot->id, 'namapelanggan' => 'Rani', 'nomorhp' => '0812', 'metode' => 'cash', 'peserta' => 1];

        app(CreateWalkInBooking::class)->execute($this->tenant, $data + ['idstaff' => $sari->id]);
        app(CreateWalkInBooking::class)->execute($this->tenant, $data);

        $this->assertSame([$sari->id, $budi->id], Booking::orderBy('id')->pluck('idstaff')->all());
    }
}
