<?php

declare(strict_types=1);

namespace Tests\Feature\Booking;

use App\Actions\Booking\RescheduleBooking;
use App\Domain\Subscription\PlanCapability;
use App\Jobs\SendManagementAccess;
use App\Mail\BookingRescheduledMail;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\BookingStatusChangedOwnerNotification;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\GivesPlan;
use Tests\Concerns\UsesCustomerAccess;
use Tests\TestCase;

/** A booking of several slots moves as a whole (INV-BOOK-06, BQ-194). The clock is Monday 2026-11-02 08:00 WIB. */
class RescheduleGroupTest extends TestCase
{
    use GivesPlan, RefreshDatabase, UsesCustomerAccess;

    private const DATE = '2026-11-05';

    private const OTHER_DATE = '2026-11-06';

    private User $owner;

    private Tenant $tenant;

    private Service $service;

    /** @var array<string, Schedule> keyed by "date hour" */
    private array $slots = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-02 08:00:00', 'Asia/Jakarta'));
        Notification::fake();
        Queue::fake([SendManagementAccess::class]);

        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id, 'reschedule_before_hours' => 24]);
        $this->givePlan($this->tenant, PlanCapability::BASIC_PLUS);
        app(TenantContext::class)->setTenantId((int) $this->tenant->id);
        $this->service = Service::factory()->create(['idtenant' => $this->tenant->id, 'is_active' => true, 'harga' => 100000, 'durasi' => 60, 'kapasitas' => 1]);
        foreach ([self::DATE, self::OTHER_DATE] as $date) {
            foreach ([18, 19, 20, 21] as $hour) {
                $this->slots["$date $hour"] = $this->slot($this->service, $date, $hour);
            }
        }
    }

    private function slot(Service $service, string $date, int $hour): Schedule
    {
        return Schedule::factory()->create([
            'idtenant' => $service->idtenant, 'idlayanan' => $service->id, 'tanggal' => $date, 'status' => 'tersedia',
            'jam_mulai' => sprintf('%02d:00:00', $hour), 'jam_selesai' => sprintf('%02d:59:00', $hour),
        ]);
    }

    private function id(string $date, int $hour): int
    {
        return (int) $this->slots["$date $hour"]->id;
    }

    /**
     * @param  list<int>  $hours
     * @return list<Booking>
     */
    private function group(array $hours = [19, 20], ?Staff $staff = null, string $date = self::DATE): array
    {
        $lines = array_map(fn (int $hour): array => ['schedule_id' => $this->id($date, $hour), 'amount' => $hour * 5000], $hours);
        $payment = Payment::factory()->create([
            'idtenant' => $this->tenant->id, 'tipe' => 'booking', 'status' => 'sukses', 'jumlah' => 200000, 'email_pembayar' => 'rani@example.com',
            'price_breakdown' => ['version' => 1, 'lines' => $lines, 'base_subtotal' => count($hours) * 100000, 'add_ons' => [], 'promo' => null, 'total' => 200000],
        ]);

        return array_map(fn (int $hour): Booking => Booking::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $this->id($date, $hour), 'idpayment' => $payment->id,
            'idstaff' => $staff?->id, 'tanggalbooking' => $date, 'jam' => sprintf('%02d:00', $hour), 'status' => 'paid',
            'email' => 'rani@example.com', 'booking_code' => 'BKQ-GROUP-'.$payment->id.'-'.$hour,
        ]), $hours);
    }

    /** @param list<Booking> $group */
    private function assertAt(array $group, string $date, int ...$hours): void
    {
        foreach ($group as $index => $booking) {
            $fresh = Booking::withoutGlobalScopes()->findOrFail($booking->id);
            $this->assertSame($this->id($date, $hours[$index]), (int) $fresh->idschedule);
            $this->assertSame($date, $fresh->tanggalbooking->toDateString());
            $this->assertSame(sprintf('%02d:00', $hours[$index]), substr($fresh->jam, 0, 5));
            $this->assertDatabaseHas('booking_seats', ['idbooking' => $fresh->id, 'idschedule' => $fresh->idschedule]);
        }
    }

    public function test_owner_moves_both_hours_to_another_date_and_frees_the_old_slots(): void
    {
        $group = $this->group();

        // The panel of the second hour moves the same group.
        $response = $this->actingAs($this->owner)->postJson(route('owner.bookings.reschedule', $group[1]->id), ['tanggal' => self::OTHER_DATE, 'schedule_id' => $this->id(self::OTHER_DATE, 18)])
            ->assertOk();

        app(TenantContext::class)->setTenantId((int) $this->tenant->id);
        $this->assertStringContainsString('18.00 – 20.00 WIB', $response->json('message'));
        $this->assertAt($group, self::OTHER_DATE, 18, 19);
        $this->assertDatabaseMissing('booking_seats', ['idschedule' => $this->id(self::DATE, 19)]);
        $this->assertSame(2, BookingLog::where('event', 'rescheduled')->count());
        $payment = Payment::findOrFail($group[0]->idpayment);
        $this->assertEquals(200000, $payment->jumlah);
        $this->assertStringContainsString('95.000', $group[0]->fresh()->price_label);
        $this->assertStringContainsString('100.000', $group[1]->fresh()->price_label);
        Notification::assertSentToTimes($this->owner, BookingStatusChangedOwnerNotification::class, 1);
        Queue::assertPushed(SendManagementAccess::class, 1);
        $this->assertTrue(app(RescheduleBooking::class)->execute($this->group([18, 19])[0], $this->id(self::DATE, 19), 'owner')['success']);
    }

    public function test_a_move_that_overlaps_the_old_hours_works_in_both_directions_and_keeps_the_staff(): void
    {
        $staff = Staff::factory()->create(['idtenant' => $this->tenant->id]);
        $staff->services()->sync([$this->service->id]);

        foreach ([null, $staff] as $person) {
            $person === null ? $staff->update(['is_active' => false]) : $staff->update(['is_active' => true]);
            if ($person === null) {
                $staff->services()->detach();
            } else {
                $staff->services()->sync([$this->service->id]);
            }
            $date = $person === null ? self::DATE : self::OTHER_DATE;
            $group = $this->group([19, 20], $person, $date);
            foreach ([[20, 21], [19, 20], [18, 19]] as $hours) {
                $result = app(RescheduleBooking::class)->execute($group[0]->fresh(), $this->id($date, $hours[0]), 'owner');
                $this->assertTrue($result['success'], $result['error'] ?? '');
                $this->assertAt($group, $date, ...$hours);
                $this->assertSame($person?->id, $group[1]->fresh()->idstaff);
            }
            $this->assertStringContainsString('95.000', $group[0]->fresh()->price_label);
        }
    }

    public function test_a_busy_staff_member_refuses_the_whole_move(): void
    {
        $staff = Staff::factory()->create(['idtenant' => $this->tenant->id]);
        $other = Service::factory()->create(['idtenant' => $this->tenant->id, 'is_active' => true]);
        $staff->services()->sync([$this->service->id, $other->id]);
        $group = $this->group([19, 20], $staff);
        $busy = $this->slot($other, self::OTHER_DATE, 19);
        Booking::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $other->id, 'idschedule' => $busy->id, 'idstaff' => $staff->id, 'tanggalbooking' => self::OTHER_DATE, 'jam' => '19:00', 'status' => 'paid']);

        $result = app(RescheduleBooking::class)->execute($group[0], $this->id(self::OTHER_DATE, 18), 'owner');

        $this->assertSame('STAFF_BUSY', $result['error_code']);
        $this->assertAt($group, self::DATE, 19, 20);
    }

    public function test_a_start_without_enough_free_adjacent_hours_is_not_offered_and_changes_nothing(): void
    {
        $group = $this->group();
        $this->group([20], null, self::OTHER_DATE);

        $slots = collect($this->actingAs($this->owner)->getJson(route('owner.bookings.available-slots', ['booking' => $group[0]->id, 'tanggal' => self::OTHER_DATE]))->assertOk()->json('slots'));
        $this->assertSame(['18.00 – 20.00'], $slots->where('is_available', true)->pluck('formatted_time')->values()->all());
        $this->assertNull($slots->firstWhere('id', $this->id(self::OTHER_DATE, 21)));
        $this->assertSame(200000, $slots->first()['price']);
        $this->assertSame(0, $slots->first()['price_difference']);

        foreach ([19 => 'SLOT_TAKEN', 21 => 'RUN_TOO_SHORT'] as $hour => $code) {
            $this->postJson(route('owner.bookings.reschedule', $group[0]->id), ['tanggal' => self::OTHER_DATE, 'schedule_id' => $this->id(self::OTHER_DATE, $hour)])
                ->assertUnprocessable()->assertJsonPath('code', $code);
        }
        $this->assertAt($group, self::DATE, 19, 20);
        $this->assertSame(0, BookingLog::where('event', 'rescheduled')->count());
    }

    public function test_own_hours_count_as_free_and_only_the_current_start_is_marked(): void
    {
        $group = $this->group();

        $slots = collect($this->actingAs($this->owner)->getJson(route('owner.bookings.available-slots', ['booking' => $group[1]->id, 'tanggal' => self::DATE]))->json('slots'));

        $this->assertSame([true, true, true], $slots->pluck('is_available')->all());
        $this->assertSame([$this->id(self::DATE, 19)], $slots->where('is_current', true)->pluck('id')->values()->all());
        $panel = $this->getJson(route('owner.bookings.panel', $group[0]->id))->assertOk();
        $this->assertSame(2, collect($panel->json('actions'))->pluck('reschedule')->filter()->first()['session_count']);
        $this->assertNull($panel->json('action_hint'));
    }

    public function test_a_unit_used_by_another_service_refuses_the_whole_move(): void
    {
        $other = Service::factory()->create(['idtenant' => $this->tenant->id, 'is_active' => true]);
        $unit = Unit::create(['idtenant' => $this->tenant->id, 'name' => 'Lapangan A', 'type' => 'Lapangan', 'is_active' => true]);
        $unit->services()->sync([$this->service->id, $other->id]);
        $busy = $this->slot($other, self::OTHER_DATE, 19);
        Booking::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $other->id, 'idschedule' => $busy->id, 'tanggalbooking' => self::OTHER_DATE, 'jam' => '19:00', 'status' => 'paid']);
        $group = $this->group();

        $this->assertSame('SLOT_TAKEN', app(RescheduleBooking::class)->execute($group[0], $this->id(self::OTHER_DATE, 18), 'owner')['error_code']);
        $this->assertAt($group, self::DATE, 19, 20);
        $this->assertTrue(app(RescheduleBooking::class)->execute($group[0]->fresh(), $this->id(self::OTHER_DATE, 20), 'owner')['success']);
    }

    public function test_customer_moves_the_whole_group(): void
    {
        $group = $this->group();
        $payment = Payment::findOrFail($group[0]->idpayment);
        $code = $group[0]->booking_code;

        $this->grantCustomerAccess($payment)->get(route('booking.manage.payment', $payment->order_id))->assertOk()->assertSee('Ubah jadwal')->assertSee('Semua sesi pindah bersama');
        $this->grantCustomerAccess($payment)->get(route('booking.manage.reschedule.show', $code))->assertOk()->assertSee('19.00 – 21.00')->assertSee('Semua 2 sesi pindah bersama');
        $slots = $this->grantCustomerAccess($payment)->getJson(route('booking.manage.reschedule.slots', ['booking_code' => $code, 'tanggal' => self::DATE]))->assertOk()->json('slots');
        $this->assertSame(['18.00 – 20.00', '20.00 – 22.00'], array_column($slots, 'display_time'));

        $this->grantCustomerAccess($payment)->post(route('booking.manage.reschedule.store', $code), ['tanggal' => self::DATE, 'schedule_id' => $this->id(self::DATE, 20)])
            ->assertRedirect(route('booking.manage.payment', $payment->order_id))->assertSessionHas('success');
        $this->assertAt($group, self::DATE, 20, 21);

        app(TenantContext::class)->setTenantId((int) $this->tenant->id);
        $mail = new BookingRescheduledMail($group[0]->fresh(), 'https://bookqu.test/access', Booking::where('idpayment', $payment->id)->get());
        $mail->assertSeeInHtml('19.00 – 21.00 WIB');
        $mail->assertSeeInHtml('20.00 – 21.00 WIB');
        $mail->assertSeeInHtml('21.00 – 22.00 WIB');
        $mail->assertSeeInHtml('200.000');
    }

    public function test_customer_is_refused_when_the_total_is_higher_or_the_first_hour_passed_the_deadline(): void
    {
        $group = $this->group();
        $payment = Payment::findOrFail($group[0]->idpayment);
        $this->slots[self::OTHER_DATE.' 19']->update(['harga_override' => 150000]);
        $post = fn (int $hour) => $this->grantCustomerAccess($payment)->post(route('booking.manage.reschedule.store', $group[1]->booking_code), ['tanggal' => self::OTHER_DATE, 'schedule_id' => $this->id(self::OTHER_DATE, $hour)]);

        $post(18)->assertSessionHasErrors(['reschedule' => 'Harga slot lebih tinggi. Hubungi pemilik.']);

        // Less than 24 hours before 19.00, more than 24 hours before 20.00.
        $this->travelTo(Carbon::parse('2026-11-04 19:30:00', 'Asia/Jakarta'));
        $post(20)->assertSessionHasErrors('reschedule');
        $this->assertAt($group, self::DATE, 19, 20);
    }

    public function test_another_business_cannot_move_the_group(): void
    {
        $group = $this->group();
        $stranger = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->givePlan(Tenant::factory()->create(['iduser' => $stranger->id]), PlanCapability::BASIC_PLUS);
        app(TenantContext::class)->clear();

        $this->actingAs($stranger)->postJson(route('owner.bookings.reschedule', $group[0]->id), ['schedule_id' => $this->id(self::OTHER_DATE, 18)])->assertNotFound();
        $this->assertAt($group, self::DATE, 19, 20);
    }
}
