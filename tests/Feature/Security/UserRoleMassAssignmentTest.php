<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * `role` decides admin access, so it is never mass assignable (audit SEC-4, 7 Dec 2026).
 */
class UserRoleMassAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_is_ignored_by_mass_assignment(): void
    {
        $user = User::factory()->create(['role' => 'owner']);

        $user->fill(['role' => 'admin', 'namalengkap' => 'Nama Baru']);

        $this->assertSame('owner', $user->role);
        $this->assertSame('Nama Baru', $user->namalengkap);
        $this->assertNull((new User(['role' => 'admin']))->role);
    }

    public function test_registration_with_a_role_field_still_creates_an_owner(): void
    {
        $this->post('/register', [
            'name' => 'Penyusup',
            'email' => 'penyusup@example.com',
            'nomorhp' => '08123456789',
            'nama_bisnis' => 'Bisnis Penyusup',
            'jenis_bisnis' => 'Lainnya',
            'alamat' => 'Jl. Contoh No. 1',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => 'on',
            'role' => 'admin',
        ]);

        $user = User::where('email', 'penyusup@example.com')->firstOrFail();
        $this->assertSame('owner', $user->role);
        $this->assertFalse($user->isAdmin());
    }
}
