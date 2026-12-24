<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Rules\PhoneNumber;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** BQ-191: every form that saves a phone number applies PhoneNumber and says what is wrong. */
class PhoneNumberFormsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-02 08:00:00', 'Asia/Jakarta'));
        $this->owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now(), 'nomorhp' => '0812', 'password' => Hash::make('secret123')]);
        $this->tenant = Tenant::factory()->create(['iduser' => $this->owner->id, 'nomorhp' => '0812']);
    }

    public function test_registration_refuses_a_short_number_and_stores_a_valid_one_in_the_local_form(): void
    {
        $form = [
            'name' => 'Pemilik Baru', 'email' => 'baru@example.com', 'nama_bisnis' => 'Studio Baru', 'jenis_bisnis' => 'Studio foto',
            'alamat' => 'Jl. Contoh 1', 'password' => 'Rahasia-2026', 'password_confirmation' => 'Rahasia-2026', 'terms' => '1',
        ];

        $this->post(route('register'), $form + ['nomorhp' => '0812-345'])->assertSessionHasErrors(['nomorhp' => PhoneNumber::MESSAGE]);
        $this->assertDatabaseMissing('users', ['email' => 'baru@example.com']);

        $this->post(route('register'), $form + ['nomorhp' => '+62 812-3456-7890'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'baru@example.com', 'nomorhp' => '081234567890']);
    }

    public function test_a_walk_in_with_an_invalid_number_is_refused_and_books_nothing(): void
    {
        $service = Service::factory()->create(['idtenant' => $this->tenant->id, 'is_active' => true]);
        $slot = Schedule::factory()->create(['idtenant' => $this->tenant->id, 'idlayanan' => $service->id, 'tanggal' => '2026-11-04', 'jam_mulai' => '10:00:00', 'jam_selesai' => '10:59:00', 'status' => 'tersedia']);
        $form = ['idschedule' => $slot->id, 'namapelanggan' => 'Rani', 'metode' => 'cash'];

        $this->actingAs($this->owner)->postJson(route('owner.bookings.walkin'), $form + ['nomorhp' => 'tidak ada'])
            ->assertJsonValidationErrors(['nomorhp' => PhoneNumber::MESSAGE]);
        $this->assertSame(0, Booking::withoutGlobalScopes()->count());

        $this->postJson(route('owner.bookings.walkin'), $form + ['nomorhp' => '0812 3456 7890'])->assertCreated();
        $this->assertDatabaseHas('bookings', ['idtenant' => $this->tenant->id, 'nomorhp' => '0812 3456 7890']);
    }

    public function test_business_profile_and_account_refuse_an_invalid_number(): void
    {
        $this->actingAs($this->owner)->post(route('owner.settings.profile'), [
            'namabisnis' => 'Studio', 'jenisbisnis' => 'Studio foto', 'alamat' => 'Jl. Contoh 1', 'nomorhp' => '0812 abc',
        ])->assertSessionHasErrors(['nomorhp' => PhoneNumber::MESSAGE]);

        $this->post(route('owner.settings.account'), [
            'namalengkap' => 'Nama baru', 'email' => $this->owner->email, 'nomorhp' => '12345', 'current_password' => 'secret123',
        ])->assertSessionHasErrors(['nomorhp' => PhoneNumber::MESSAGE]);

        $this->assertSame('0812', $this->owner->fresh()->nomorhp);
        $this->assertSame('0812', $this->tenant->fresh()->nomorhp);
    }

    public function test_the_first_business_profile_refuses_an_invalid_number(): void
    {
        $newOwner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);

        $this->actingAs($newOwner)->post(route('owner.profile.complete'), [
            'namabisnis' => 'Studio Dua', 'jenisbisnis' => 'Studio foto', 'alamat' => 'Jl. Contoh 1', 'nomorhp' => '0812',
        ])->assertSessionHasErrors(['nomorhp' => PhoneNumber::MESSAGE]);

        $this->assertDatabaseMissing('tenants', ['namabisnis' => 'Studio Dua']);
    }

    public function test_pages_still_open_with_an_old_number_that_no_longer_passes(): void
    {
        Booking::factory()->create(['idtenant' => $this->tenant->id, 'nomorhp' => '0812', 'namapelanggan' => 'Pelanggan Lama']);

        $this->actingAs($this->owner);
        $this->get(route('owner.settings', ['tab' => 'account']))->assertOk()->assertSee('value="0812"', false);
        $this->get(route('owner.settings'))->assertOk();
        $this->get(route('owner.bookings', ['tab' => 'all']))->assertOk()->assertSee('Pelanggan Lama');
        $this->get(route('owner.bookings.create', ['namapelanggan' => 'Pelanggan Lama', 'nomorhp' => '0812']))->assertOk();
    }
}
