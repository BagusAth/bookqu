<?php

declare(strict_types=1);

namespace App\Actions\AdditionalItem;

use App\Actions\Booking\GetAddOnSales;
use App\Actions\Service\GetLayananTabCounts;
use App\Models\AdditionalItem;
use App\Models\Service;
use App\Models\Tenant;

/**
 * Prepares Layanan → Tambahan (owner-portal.md §8.6): the add-ons with their services and sales.
 */
class GetAdditionalItemsPage
{
    public function __construct(
        private GetAddOnSales $addOnSales,
        private GetLayananTabCounts $tabCounts,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(Tenant $tenant, mixed $search): array
    {
        $items = AdditionalItem::where('idtenant', $tenant->id)
            ->with('services')
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get();

        $services = Service::where('idtenant', $tenant->id)
            ->orderBy('namalayanan')
            ->get();

        $sales = $this->addOnSales->execute($tenant);

        return [
            'items' => $items,
            'services' => $services,
            'sales' => $sales['sold'],
            'monthSales' => $sales['month'],
            'search' => $search,
            'itemRoute' => 'owner.services.add-ons',
            'tabCounts' => $this->tabCounts->execute($tenant),
        ];
    }
}
