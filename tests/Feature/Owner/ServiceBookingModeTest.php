<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Actions\Booking\ListWalkInSlots;
use App\Actions\Booking\QuoteBooking;
use App\Domain\Booking\BookingMode;
use App\Domain\Booking\BookingRules;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

/** The owner chooses per service whether a slot is rented by one party or shared per person (BQ-194). */
class ServiceBookingModeTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    private User $owner;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id]);
        $this->actingAs($this->owner);
    }

    /** @return array<string, mixed> */
    private function form(array $input = []): array
    {
        return $input + ['namalayanan' => 'Lapangan A', 'harga' => 100000, 'durasi' => 60, 'is_active' => '1'];
    }

    private function slot(Service $service): Schedule
    {
        return Schedule::factory()->create(['idtenant' => $service->idtenant, 'idlayanan' => $service->id, 'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'status' => 'tersedia', 'harga_override' => null]);
    }

    private function openCheckout(Service $service, Schedule $slot): string
    {
        $this->withSession(['booking' => ['tenant_id' => $this->tenant->id, 'service_id' => $service->id,
            'tanggal' => $slot->tanggal->toDateString(), 'jam' => ['10:00'], 'schedule_ids' => [$slot->id]]]);

        return '/'.$this->tenant->slug.'/booking';
    }

    public function test_a_private_service_stores_one_seat_and_keeps_the_people_limit_as_information(): void
    {
        $this->post(route('owner.services.store'), $this->form(['booking_mode' => 'private', 'kapasitas' => 12, 'max_people' => 12]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('services', ['idtenant' => $this->tenant->id, 'booking_mode' => 'private', 'kapasitas' => 1, 'max_people' => 12]);
        $this->get(route('owner.services'))->assertOk()->assertSee('maksimal 12 orang');
        $this->get('/'.$this->tenant->slug)->assertOk()->assertSee('maksimal 12 orang');
    }

    public function test_a_shared_service_keeps_its_quota_and_has_no_people_limit(): void
    {
        $this->post(route('owner.services.store'), $this->form(['booking_mode' => 'shared', 'kapasitas' => 12, 'max_people' => 5]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('services', ['idtenant' => $this->tenant->id, 'booking_mode' => 'shared', 'kapasitas' => 12, 'max_people' => null]);
    }

    public function test_a_request_without_a_mode_is_read_by_its_capacity_and_an_unknown_mode_is_refused(): void
    {
        $this->post(route('owner.services.store'), $this->form(['namalayanan' => 'Satu', 'kapasitas' => 1]))->assertSessionHasNoErrors();
        $this->post(route('owner.services.store'), $this->form(['namalayanan' => 'Kelas', 'kapasitas' => 8]))->assertSessionHasNoErrors();
        $this->post(route('owner.services.store'), $this->form(['namalayanan' => 'Salah', 'booking_mode' => 'lain']))->assertSessionHasErrors('booking_mode');

        $this->assertDatabaseHas('services', ['namalayanan' => 'Satu', 'booking_mode' => 'private']);
        $this->assertDatabaseHas('services', ['namalayanan' => 'Kelas', 'booking_mode' => 'shared', 'kapasitas' => 8]);
        $this->assertDatabaseMissing('services', ['namalayanan' => 'Salah']);
    }

    public function test_one_booking_closes_a_private_slot_for_a_second_party(): void
    {
        $service = Service::factory()->rental(10)->create(['idtenant' => $this->tenant->id, 'harga' => 0]);
        $slot = $this->slot($service);
        $input = ['idschedule' => $slot->id, 'namapelanggan' => 'Tim Satu', 'nomorhp' => '081234567890', 'metode' => 'cash'];

        $this->post(route('owner.bookings.walkin'), $input)->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->post(route('owner.bookings.walkin'), ['namapelanggan' => 'Tim Dua'] + $input);

        $this->assertSame(['Tim Satu'], Booking::withoutGlobalScopes()->where('idschedule', $slot->id)->pluck('namapelanggan')->all());
        $this->assertFalse(BookingRules::hasRoomFor($slot->id));
    }

    public function test_a_private_booking_is_priced_per_slot_and_refuses_several_participants(): void
    {
        $service = Service::factory()->rental(10)->create(['idtenant' => $this->tenant->id, 'harga' => 100000]);
        $slot = $this->slot($service);
        $base = $this->openCheckout($service, $slot);

        $this->get($base.'/checkout')->assertOk()->assertDontSee('name="peserta"', false);
        $this->postJson($base.'/validate-voucher', ['peserta' => 1])->assertOk()->assertJsonPath('quote.total', 100000);
        $this->postJson($base.'/validate-voucher', ['peserta' => 4])->assertUnprocessable()->assertJsonValidationErrors('peserta');
        $this->assertSame(1, app(ListWalkInSlots::class)->picker($this->tenant, $slot->tanggal->toDateString())['services'][0]['capacity']);
    }

    public function test_a_shared_service_is_priced_per_person_up_to_its_quota(): void
    {
        $service = Service::factory()->shared(4)->create(['idtenant' => $this->tenant->id, 'harga' => 100000]);
        $slot = $this->slot($service);
        $base = $this->openCheckout($service, $slot);

        $this->get($base.'/checkout')->assertOk()->assertSee('name="peserta"', false);
        $this->postJson($base.'/validate-voucher', ['peserta' => 3])->assertOk()->assertJsonPath('quote.total', 300000);
        $this->assertTrue(BookingRules::hasRoomFor($slot->id, 4));
        $this->assertFalse(BookingRules::hasRoomFor($slot->id, 5));
    }

    public function test_an_older_service_works_as_shared_until_the_owner_chooses(): void
    {
        $service = Service::factory()->create(['idtenant' => $this->tenant->id, 'namalayanan' => 'Lapangan Lama', 'harga' => 100000, 'kapasitas' => 6, 'booking_mode' => null]);
        $quote = app(QuoteBooking::class)->execute($this->tenant, $service, now()->addDay()->toDateString(), [$this->slot($service)], 3);
        $this->assertEquals(300000, $quote['total']);

        $url = route('owner.services.update', $service->id);
        $this->get(route('owner.services'))->assertOk()->assertSee('Pilih cara dijual: Lapangan Lama');
        $this->put($url, $this->form(['booking_mode' => '', 'kapasitas' => 6]))->assertSessionHasErrors('booking_mode');
        $this->put($url, $this->form(['namalayanan' => 'Lapangan Lama', 'kapasitas' => 6]))->assertSessionHasNoErrors();
        $this->assertNull($service->fresh()->booking_mode);

        $this->put($url, $this->form(['namalayanan' => 'Lapangan Lama', 'booking_mode' => 'private', 'max_people' => 6]))->assertSessionHasNoErrors();
        $this->assertSame([BookingMode::Private, 1, 6], [$service->fresh()->booking_mode, $service->fresh()->kapasitas, $service->fresh()->max_people]);
        $this->get(route('owner.services'))->assertDontSee('Pilih cara dijual: ');
    }

    public function test_the_reminder_names_three_services_and_counts_the_rest(): void
    {
        foreach (['A Foto & Video', 'B Kelas', 'C Lapangan', 'D Podcast', 'E Rapat'] as $name) {
            Service::factory()->create(['idtenant' => $this->tenant->id, 'namalayanan' => $name, 'kapasitas' => 6, 'booking_mode' => null]);
        }

        $this->get(route('owner.services'))->assertOk()->assertSee('Pilih cara dijual: A Foto & Video, B Kelas, C Lapangan, dan 2 lainnya');
    }

    public function test_an_edit_without_mode_or_capacity_keeps_what_the_owner_chose(): void
    {
        $service = Service::factory()->shared(8)->create(['idtenant' => $this->tenant->id]);

        $this->put(route('owner.services.update', $service->id), $this->form())->assertSessionHasNoErrors();

        $this->assertSame([BookingMode::Shared, 8], [$service->fresh()->booking_mode, $service->fresh()->kapasitas]);
    }

    public function test_a_private_service_with_staff_takes_parallel_bookings_until_the_last_staff_leaves(): void
    {
        $service = Service::factory()->rental()->create(['idtenant' => $this->tenant->id, 'harga' => 100000]);
        [$budi, $sari] = Staff::factory()->count(2)->create(['idtenant' => $this->tenant->id])->all();
        $budi->services()->sync([$service->id]);
        $sari->services()->sync([$service->id]);

        $this->put(route('owner.services.update', $service->id), $this->form(['booking_mode' => 'private', 'kapasitas' => 2]))->assertSessionHasNoErrors();
        $this->assertSame(2, $service->fresh()->kapasitas);
        try {
            app(QuoteBooking::class)->execute($this->tenant, $service->fresh(), now()->addDay()->toDateString(), [$this->slot($service)], 2);
            $this->fail('One booking of a private service should be one party.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('peserta', $e->errors());
        }

        $this->put(route('owner.services.staff.update', $budi->id), ['name' => 'Budi', 'is_active' => '1', 'custom_hours' => '0', 'service_ids' => []])->assertSessionHasNoErrors();
        $this->assertSame(2, $service->fresh()->kapasitas);
        $this->delete(route('owner.services.staff.destroy', $sari->id))->assertSessionHasNoErrors();
        $this->assertSame(1, $service->fresh()->kapasitas);
    }

    public function test_removing_the_last_staff_leaves_the_quota_of_a_shared_service_alone(): void
    {
        $service = Service::factory()->shared(5)->create(['idtenant' => $this->tenant->id]);
        $staff = Staff::factory()->create(['idtenant' => $this->tenant->id]);
        $staff->services()->sync([$service->id]);

        $this->delete(route('owner.services.staff.destroy', $staff->id))->assertSessionHasNoErrors();

        $this->assertSame(5, $service->fresh()->kapasitas);
    }

    public function test_an_owner_cannot_change_or_see_the_mode_of_another_business(): void
    {
        $foreign = Service::factory()->create(['idtenant' => Tenant::factory()->create()->id, 'namalayanan' => 'Milik Orang Lain', 'kapasitas' => 6]);

        $this->put(route('owner.services.update', $foreign->id), $this->form(['booking_mode' => 'private']))->assertNotFound();
        $this->get(route('owner.services'))->assertOk()->assertDontSee('Milik Orang Lain');

        $this->assertDatabaseHas('services', ['id' => $foreign->id, 'booking_mode' => null, 'kapasitas' => 6]);
    }
}
