<?php

declare(strict_types=1);

namespace App\Actions\AdditionalItem;

use App\Actions\Booking\BookingPricingReservations;
use App\Actions\Schedule\ClaimSlots;
use App\Models\AdditionalItem;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteAdditionalItem
{
    public function __construct(private BookingPricingReservations $reservations) {}

    /**
     * Delete an add-on of the tenant that no active payment holds.
     *
     * @return string Name of the deleted add-on
     *
     * @throws ValidationException when an active payment holds the add-on
     */
    public function execute(Tenant $tenant, int $itemId): string
    {
        $item = AdditionalItem::where('idtenant', $tenant->id)->findOrFail($itemId);
        $name = $item->name;

        DB::transaction(function () use ($tenant, $item): void {
            ClaimSlots::lockTenant((int) $tenant->id);
            if ($this->reservations->held('additional_item_id', $item->id) > 0) {
                throw ValidationException::withMessages(['stock' => 'Tambahan masih dipesan oleh pembayaran aktif.']);
            }
            $item->delete();
        });

        return $name;
    }
}
