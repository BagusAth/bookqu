<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Domain\Subscription\PlanCapability;
use App\Models\Asset;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

/** Layanan → Staf (BQ-181 part 5, D-032 points 5, 9, 13 and 15). */
class StaffPageTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    private User $owner;

    private Tenant $tenant;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id]);
        $this->service = Service::factory()->create(['idtenant' => $this->tenant->id, 'namalayanan' => 'Potong Rambut', 'is_active' => true, 'kapasitas' => 1]);
        $this->actingAs($this->owner);
    }

    /** @param array<string, mixed> $attributes */
    private function staff(string $name, array $attributes = []): Staff
    {
        $staff = Staff::factory()->create(['idtenant' => $this->tenant->id, 'name' => $name] + $attributes);
        $staff->services()->sync([$this->service->id]);

        return $staff;
    }

    /** @return array<string, mixed> */
    private function form(string $name = 'Budi'): array
    {
        return ['name' => $name, 'is_active' => '1', 'custom_hours' => '0', 'service_ids' => [$this->service->id]];
    }

    public function test_an_owner_adds_a_staff_member_with_services_photo_and_hours(): void
    {
        $photo = Asset::withoutGlobalScopes()->create(['idtenant' => $this->tenant->id, 'title' => 'Foto', 'file_path' => 'assets/budi.webp']);

        $this->post(route('owner.services.staff.store'), [
            'image_asset_id' => $photo->id, 'custom_hours' => '1',
            'hours' => [1 => ['on' => '1', 'start' => '09:00', 'end' => '15:00'], 2 => ['start' => '20:00', 'end' => '08:00']],
        ] + $this->form())->assertRedirect(route('owner.services', ['tab' => 'staf']))->assertSessionHasNoErrors();

        $staff = Staff::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->sole();
        $this->assertEquals([1 => ['start' => '09:00', 'end' => '15:00']], $staff->working_hours);
        $this->assertSame($photo->file_path, $staff->image_path);
        $this->assertDatabaseHas('service_staff', ['idservice' => $this->service->id, 'idstaff' => $staff->id]);
        $this->get(route('owner.services', ['tab' => 'staf']))->assertOk()
            ->assertSee('Budi')->assertSee('Sen 09.00–15.00')->assertSee('1 dari 1 staf aktif');
    }

    public function test_hours_need_a_working_day_and_different_start_and_end_times(): void
    {
        $this->post(route('owner.services.staff.store'), ['custom_hours' => '1'] + $this->form())->assertSessionHasErrors('hours');
        $this->post(route('owner.services.staff.store'), ['custom_hours' => '1', 'hours' => [1 => ['on' => '1', 'start' => '17:00', 'end' => '17:00']]] + $this->form())
            ->assertSessionHasErrors('hours.1.end');
        $this->assertSame(0, Staff::withoutGlobalScopes()->count());
    }

    public function test_active_staff_stop_at_the_plan_limit_when_adding_and_switching_on(): void
    {
        $this->post(route('owner.services.staff.store'), $this->form('Budi'))->assertSessionHasNoErrors();
        $this->post(route('owner.services.staff.store'), $this->form('Sari'))->assertSessionHasErrors('is_active');
        $this->post(route('owner.services.staff.store'), ['is_active' => '0'] + $this->form('Sari'))->assertSessionHasNoErrors();
        $sari = Staff::withoutGlobalScopes()->where('name', 'Sari')->sole();
        $this->put(route('owner.services.staff.update', $sari), $this->form('Sari'))->assertSessionHasErrors('is_active');

        foreach ([PlanCapability::BASIC_PLUS => 3, PlanCapability::PREMIUM => 10] as $plan => $limit) {
            Subscription::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->delete();
            $this->givePlan($this->tenant, $plan);
            for ($number = Staff::withoutGlobalScopes()->where('is_active', true)->count(); $number < $limit; $number++) {
                $this->post(route('owner.services.staff.store'), $this->form('Staf '.$number))->assertSessionHasNoErrors();
            }
            $this->post(route('owner.services.staff.store'), $this->form('Lebih'))->assertSessionHasErrors('is_active');
            $this->assertSame($limit, Staff::withoutGlobalScopes()->where('is_active', true)->count());
        }
    }

    public function test_staff_above_the_limit_are_kept_and_the_owner_chooses_who_is_used(): void
    {
        $budi = $this->staff('Budi', ['position' => 1]);
        $sari = $this->staff('Sari', ['position' => 2]);

        $this->get(route('owner.services', ['tab' => 'staf']))->assertOk()->assertSee('Di luar batas paket')
            ->assertViewHas('staff', fn (array $staff): bool => array_column($staff, 'bookable', 'name') === ['Budi' => true, 'Sari' => false]);
        // An edit that switches nobody on stays possible above the limit.
        $this->put(route('owner.services.staff.update', $budi), $this->form('Budi Santoso'))->assertSessionHasNoErrors();

        $this->patch(route('owner.services.staff.first', $sari))->assertSessionHasNoErrors();

        $this->get(route('owner.services', ['tab' => 'staf']))
            ->assertViewHas('staff', fn (array $staff): bool => array_column($staff, 'bookable', 'name') === ['Sari' => true, 'Budi Santoso' => false]);
        $this->assertSame(2, Staff::withoutGlobalScopes()->where('is_active', true)->count());
    }

    public function test_staff_with_a_booking_are_switched_off_instead_of_deleted(): void
    {
        $budi = $this->staff('Budi');
        $sari = $this->staff('Sari');
        Booking::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $this->service->id, 'idstaff' => $budi->id]);

        $this->delete(route('owner.services.staff.destroy', $budi))->assertSessionHasErrors('staff');
        $this->delete(route('owner.services.staff.destroy', $sari))->assertSessionHasNoErrors();

        $this->assertSame(['Budi'], Staff::withoutGlobalScopes()->pluck('name')->all());
    }

    public function test_the_page_names_services_nobody_can_serve_and_services_with_too_little_capacity(): void
    {
        $this->givePlan($this->tenant, PlanCapability::BASIC_PLUS);
        $budi = $this->staff('Budi');
        $sari = $this->staff('Sari');
        $this->get(route('owner.services', ['tab' => 'staf']))->assertSee('Stafnya belum terpakai semua: Potong Rambut');

        Staff::withoutGlobalScopes()->whereKey([$budi->id, $sari->id])->update(['is_active' => false]);
        $this->get(route('owner.services', ['tab' => 'staf']))->assertSee('Tidak bisa dibooking: Potong Rambut');
    }

    public function test_many_services_with_the_same_notice_are_counted_in_its_title_and_all_named_below(): void
    {
        $this->givePlan($this->tenant, PlanCapability::BASIC_PLUS);
        $services = Service::factory()->count(4)->sequence(fn ($sequence): array => ['namalayanan' => 'Paket '.($sequence->index + 1)])
            ->create(['idtenant' => $this->tenant->id, 'is_active' => true]);
        foreach (['Budi', 'Sari'] as $name) {
            $this->staff($name)->services()->sync($services->modelKeys());
        }

        $this->get(route('owner.services', ['tab' => 'staf']))
            ->assertSee('4 layanan belum memakai semua staf')->assertDontSee('Stafnya belum terpakai semua')
            ->assertSeeInOrder(['Lihat 4 layanan', 'Paket 1', 'Paket 4']);
    }

    public function test_other_businesses_and_kasir_cannot_manage_staff(): void
    {
        $foreign = Staff::factory()->create(['idtenant' => Tenant::factory()->create()->id, 'name' => 'Orang lain']);
        $foreignService = Service::factory()->create(['idtenant' => $foreign->idtenant]);

        $this->put(route('owner.services.staff.update', $foreign), $this->form())->assertNotFound();
        $this->patch(route('owner.services.staff.first', $foreign))->assertNotFound();
        $this->delete(route('owner.services.staff.destroy', $foreign))->assertNotFound();
        $this->post(route('owner.services.staff.store'), ['service_ids' => [$foreignService->id]] + $this->form())->assertSessionHasErrors('service_ids');
        $this->get(route('owner.services', ['tab' => 'staf']))->assertDontSee('Orang lain');

        $this->givePlan($this->tenant);
        $kasir = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        TenantMember::create(['idtenant' => $this->tenant->id, 'iduser' => $kasir->id, 'role' => 'kasir', 'accepted_at' => now()]);
        $this->actingAs($kasir)->post(route('owner.services.staff.store'), $this->form())->assertForbidden();
        $this->assertSame(0, Staff::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->count());
    }
}
