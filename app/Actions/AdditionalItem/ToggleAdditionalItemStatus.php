<?php

declare(strict_types=1);

namespace App\Actions\AdditionalItem;

use App\Actions\Schedule\ClaimSlots;
use App\Models\AdditionalItem;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class ToggleAdditionalItemStatus
{
    /**
     * Activate or deactivate an add-on of the tenant under the tenant lock.
     */
    public function execute(Tenant $tenant, int $itemId): AdditionalItem
    {
        $item = AdditionalItem::where('idtenant', $tenant->id)->findOrFail($itemId);

        DB::transaction(function () use ($tenant, $item): void {
            ClaimSlots::lockTenant((int) $tenant->id);
            $item->refresh();
            $item->update(['is_active' => ! $item->is_active]);
        });

        return $item;
    }
}
