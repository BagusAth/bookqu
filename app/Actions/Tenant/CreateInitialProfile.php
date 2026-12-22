<?php

declare(strict_types=1);

namespace App\Actions\Tenant;

use App\Actions\Subscription\StartAccountPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\ReservedTenantSlugs;
use App\Support\TenantContext;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateInitialProfile
{
    public function __construct(
        protected StartAccountPlan $startPlan
    ) {}

    /**
     * Store initial business profile and give the business its starting plan.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function execute(User $user, array $data, ?Tenant $existingTenant = null): Tenant
    {
        // A team member belongs to one business; only its owner completes the profile (FR-TEAM-003).
        abort_if($existingTenant !== null && (int) $existingTenant->iduser !== (int) $user->id, 403);

        $namabisnis = trim((string) $data['namabisnis']);
        $slug = Str::slug($namabisnis);

        if ($slug === '') {
            throw ValidationException::withMessages(['namabisnis' => 'Nama bisnis tidak valid untuk dijadikan URL.']);
        }
        if (ReservedTenantSlugs::contains($slug)) {
            throw ValidationException::withMessages(['namabisnis' => 'Nama bisnis ini tidak bisa dipakai sebagai URL.']);
        }

        $slugQuery = Tenant::where('slug', $slug);
        if ($existingTenant) {
            $slugQuery->where('id', '!=', $existingTenant->id);
        }

        if ($slugQuery->exists()) {
            throw ValidationException::withMessages(['namabisnis' => 'Slug sudah dipakai. Coba variasi nama bisnis lain.']);
        }

        $isNewTenant = ! Tenant::where('iduser', $user->id)->exists();

        $tenant = Tenant::updateOrCreate(
            ['iduser' => $user->id],
            [
                'namabisnis' => $namabisnis,
                'slug' => $slug,
                'jenisbisnis' => $data['jenisbisnis'],
                'alamat' => $data['alamat'],
                'nomorhp' => $data['nomorhp'],
            ]
        );

        if ($isNewTenant) {
            $this->startPlan->execute($tenant);
        }

        app(TenantContext::class)->setTenantId($tenant->id);

        app(GetStorefrontTenant::class)->forget((int) $tenant->id);

        return $tenant;
    }
}
