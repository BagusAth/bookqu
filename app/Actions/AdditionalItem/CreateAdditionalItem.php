<?php

declare(strict_types=1);

namespace App\Actions\AdditionalItem;

use App\Models\AdditionalItem;
use App\Models\Tenant;

class CreateAdditionalItem
{
    /**
     * Create an add-on of the tenant. No stock means unlimited; an absent `is_active` means active,
     * an empty one means inactive.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(Tenant $tenant, array $data): AdditionalItem
    {
        $item = AdditionalItem::create([
            'idtenant' => $tenant->id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'stock' => $data['stock'] ?? null,
            'is_unlimited' => ! isset($data['stock']),
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
        ]);

        if (! empty($data['service_ids'])) {
            $item->services()->sync($data['service_ids']);
        }

        return $item;
    }
}
