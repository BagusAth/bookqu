<?php

declare(strict_types=1);

namespace App\Actions\AdditionalItem;

use App\Actions\Booking\BookingPricingReservations;
use App\Actions\Schedule\ClaimSlots;
use App\Models\AdditionalItem;
use App\Models\Tenant;
use App\Support\TenantActor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateAdditionalItem
{
    public function __construct(private BookingPricingReservations $reservations) {}

    /**
     * Update an add-on of the tenant and replace its services under the tenant lock.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException when the stock is below what active payments hold
     */
    public function execute(Tenant $tenant, int $itemId, array $data): AdditionalItem
    {
        $item = AdditionalItem::where('idtenant', $tenant->id)->findOrFail($itemId);

        DB::transaction(function () use ($tenant, $item, $data): void {
            ClaimSlots::lockTenant((int) $tenant->id);
            $held = $this->reservations->held('additional_item_id', $item->id);
            if ($held > 0 && (int) ($data['stock'] ?? 0) < $held) {
                throw ValidationException::withMessages(['stock' => 'Stok masih dipesan oleh pembayaran aktif.']);
            }
            $item->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'stock' => $data['stock'] ?? null,
                'is_unlimited' => ! isset($data['stock']),
                'is_active' => (bool) $data['is_active'],
            ]);

            $changes = $item->services()->sync($data['service_ids'] ?? []);
            if (array_filter($changes)) {
                app(TenantActor::class)->record($item, 'assignments_updated');
            }
        });

        return $item;
    }
}
