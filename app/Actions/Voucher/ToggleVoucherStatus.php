<?php

declare(strict_types=1);

namespace App\Actions\Voucher;

use App\Actions\Schedule\ClaimSlots;
use App\Models\Tenant;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;

class ToggleVoucherStatus
{
    /**
     * Activate or deactivate a promo of the tenant under the tenant lock.
     */
    public function execute(Tenant $tenant, int $voucherId): Voucher
    {
        $voucher = Voucher::where('idtenant', $tenant->id)->findOrFail($voucherId);

        DB::transaction(function () use ($tenant, $voucher): void {
            ClaimSlots::lockTenant((int) $tenant->id);
            $voucher->refresh();
            $voucher->update(['is_active' => ! $voucher->is_active]);
        });

        return $voucher;
    }
}
