<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Actions\Schedule\ClaimSlots;
use App\Models\Staff;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Deletes a staff member without bookings; with bookings they can only be switched off, so the history keeps the name. */
final class DeleteStaff
{
    /** @throws ValidationException */
    public function execute(Tenant $tenant, Staff $staff): void
    {
        abort_if((int) $staff->idtenant !== (int) $tenant->id, 404);

        DB::transaction(function () use ($tenant, $staff): void {
            ClaimSlots::lockTenant((int) $tenant->id);
            if ($staff->bookings()->exists()) {
                throw ValidationException::withMessages(['staff' => $staff->name.' sudah punya booking dan tidak bisa dihapus. Nonaktifkan saja supaya tidak bisa dipilih lagi.']);
            }
            $serviceIds = $staff->services()->pluck('services.id')->all();
            $staff->services()->detach();
            $staff->delete();
            app(ResetUnstaffedCapacity::class)->execute($tenant, $serviceIds);
        });
    }
}
