<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Actions\Schedule\ClaimSlots;
use App\Models\Staff;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

/** Moves one person to the front of the owner's order: the plan limit counts from there (D-032 point 13). */
final class PutStaffFirst
{
    public function execute(Tenant $tenant, Staff $staff): void
    {
        abort_if((int) $staff->idtenant !== (int) $tenant->id, 404);

        DB::transaction(function () use ($tenant, $staff): void {
            ClaimSlots::lockTenant((int) $tenant->id);
            $others = Staff::where('idtenant', $tenant->id)->whereKeyNot($staff->id)->orderBy('position')->orderBy('id')->get();
            foreach ([$staff, ...$others] as $position => $member) {
                $member->update(['position' => $position]);
            }
        });
    }
}
