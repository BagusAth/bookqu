<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Domain\Subscription\SubscriptionUsage;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class WalkInMultiSlotTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2026-11-05';

    private Tenant $tenant;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-01 08:00:00', 'Asia/Jakarta'));
        $this->tenant = Tenant::factory()->create();
        $this->tenant->user->update(['role' => 'owner', 'email_verified_at' => now()]);
        $this->service = Service::factory()->create(['idtenant' => $this->tenant->id, 'harga' => 100000, 'kapasitas' => 1]);
        $this->actingAs($this->tenant->user);
    }

    public function test_two_contiguous_hours_become_two_bookings_with_one_summed_payment(): void
    {
        $first = $this->slot('19:00', '20:00');
        $second = $this->slot('20:00', '21:00');

        $response = $this->record(['schedule_ids' => [$second->id, $first->id]])->assertCreated();

        $payment = Payment::withoutGlobalScopes()->sole();
        $this->assertEquals(200000, $payment->jumlah);
        $this->assertSame('sukses', $payment->status);
        $bookings = Booking::withoutGlobalScopes()->orderBy('jam')->get();
        $this->assertSame([$first->id, $second->id], $bookings->pluck('idschedule')->all());
        $this->assertSame([$payment->id, $payment->id], $bookings->pluck('idpayment')->all());
        $this->assertSame(['paid', 'paid'], $bookings->pluck('status')->all());
        $response->assertJsonPath('code', $bookings[0]->booking_code);
    }

    public function test_hours_with_a_gap_are_refused(): void
    {
        $this->record(['schedule_ids' => [$this->slot('19:00', '20:00')->id, $this->slot('21:00', '22:00')->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('schedule_ids');

        $this->assertNothingRecorded();
    }

    public function test_a_slot_of_another_business_is_refused(): void
    {
        $this->record(['schedule_ids' => [$this->slot('19:00', '20:00')->id, Schedule::factory()->create()->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('schedule_ids.1');

        $this->assertNothingRecorded();
    }

    public function test_the_list_must_hold_one_to_twenty_four_different_slots(): void
    {
        $slot = $this->slot('19:00', '20:00');

        $this->record(['schedule_ids' => [$slot->id, $slot->id]])->assertUnprocessable()->assertJsonValidationErrors('schedule_ids.1');
        $this->record(['schedule_ids' => range(1, 25)])->assertUnprocessable()->assertJsonValidationErrors('schedule_ids');
        $this->record(['schedule_ids' => []])->assertUnprocessable()->assertJsonValidationErrors('idschedule');
        $this->assertNothingRecorded();
    }

    public function test_one_occupied_hour_refuses_the_whole_selection(): void
    {
        $free = $this->slot('19:00', '20:00');
        $taken = $this->slot('20:00', '21:00');
        $this->slot('21:00', '22:00');
        Booking::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idschedule' => $taken->id,
            'tanggalbooking' => self::DATE, 'jam' => '20:00', 'status' => 'paid',
        ]);

        $this->record(['schedule_ids' => [$free->id, $taken->id]])->assertConflict()->assertJsonPath('alternatives', []);

        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_the_single_slot_field_still_records_one_booking(): void
    {
        $slot = $this->slot('19:00', '20:00');

        $this->record(['idschedule' => $slot->id])->assertCreated();

        $this->assertSame($slot->id, Booking::withoutGlobalScopes()->sole()->idschedule);
        $this->assertEquals(100000, Payment::withoutGlobalScopes()->sole()->jumlah);
    }

    public function test_several_hours_use_no_online_booking_quota(): void
    {
        config(['plans.basic.limits.bookings' => 1]);

        $this->record(['schedule_ids' => [$this->slot('19:00', '20:00')->id, $this->slot('20:00', '21:00')->id]])->assertCreated();

        $this->assertSame(0, SubscriptionUsage::countOnlineBookings((int) $this->tenant->id));
    }

    public function test_a_kasir_may_record_several_hours(): void
    {
        app(CreateTrialSubscription::class)->execute($this->tenant);
        $cashier = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        TenantMember::create(['idtenant' => $this->tenant->id, 'iduser' => $cashier->id, 'role' => 'kasir', 'accepted_at' => now()]);

        $this->actingAs($cashier)->record(['schedule_ids' => [$this->slot('19:00', '20:00')->id, $this->slot('20:00', '21:00')->id]])
            ->assertCreated();

        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_the_picker_gives_the_end_of_each_hour_and_the_form_offers_the_weekly_repeat(): void
    {
        $this->slot('19:00', '19:59');

        $this->getJson(route('owner.bookings.walkin-slots', ['date' => self::DATE, 'picker' => 1]))->assertOk()
            ->assertJsonPath('slots.0.start', '19:00')->assertJsonPath('slots.0.end', '20:00');
        $this->get(route('owner.bookings.create'))->assertOk()
            ->assertSee('name="schedule_ids[]"', false)->assertSee('Ulangi setiap minggu')->assertSee('Periksa jadwal');
    }

    private function slot(string $start, string $end): Schedule
    {
        return Schedule::factory()->create([
            'idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id,
            'tanggal' => self::DATE, 'jam_mulai' => $start, 'jam_selesai' => $end, 'status' => 'tersedia',
        ]);
    }

    /** @param array<string, mixed> $choice */
    private function record(array $choice): TestResponse
    {
        return $this->postJson(route('owner.bookings.walkin'), $choice + ['namapelanggan' => 'Rani', 'nomorhp' => '081234567890']);
    }

    private function assertNothingRecorded(): void
    {
        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('payments', 0);
    }
}
