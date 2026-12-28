<?php

declare(strict_types=1);

namespace App\Actions\AdditionalItem;

use App\Actions\Booking\GetAddOnSales;
use App\Actions\Service\GetServiceTabCounts;
use App\Domain\Booking\AddOnStock;
use App\Models\AdditionalItem;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;

/**
 * Prepares Layanan → Tambahan (owner-portal.md §8.6): the add-ons with their services and sales.
 */
class GetAdditionalItemsPage
{
    public function __construct(
        private GetAddOnSales $addOnSales,
        private GetServiceTabCounts $tabCounts,
    ) {}

    public const PER_PAGE = 24;

    /**
     * @return array<string, mixed>
     */
    public function execute(Tenant $tenant, string $search, string $stock = ''): array
    {
        $search = trim($search);
        $stock = in_array($stock, [AddOnStock::RUNNING_LOW, AddOnStock::OUT_OF_STOCK], true) ? $stock : '';
        $found = fn (string $level = ''): Builder => AddOnStock::filter(AdditionalItem::where('idtenant', $tenant->id), $level)
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $text) => $text
                ->where('name', 'like', LikePattern::contains($search))->orWhere('description', 'like', LikePattern::contains($search))));

        $counts = ['' => $found()->count(), AddOnStock::RUNNING_LOW => $found(AddOnStock::RUNNING_LOW)->count(), AddOnStock::OUT_OF_STOCK => $found(AddOnStock::OUT_OF_STOCK)->count()];

        // What needs the owner first: sold out, then the fewest left; what never runs out comes last.
        $items = $found($stock)->with('services:services.id,namalayanan,image_url')
            ->orderBy('is_unlimited')->orderByRaw('COALESCE(stock, 0)')->orderBy('name')->orderBy('id')
            ->paginate(self::PER_PAGE, total: $counts[$stock])->withQueryString();
        $items->getCollection()->each(fn (AdditionalItem $item) => $item->setAttribute('stock_level', AddOnStock::level($item->is_unlimited, $item->stock)));

        $sales = $this->addOnSales->execute($tenant);

        return [
            'items' => $items,
            'counts' => $counts,
            'stock' => $stock,
            'services' => Service::where('idtenant', $tenant->id)->orderBy('namalayanan')->get(),
            'sales' => $sales['sold'],
            'monthSales' => $sales['month'],
            'search' => $search,
            'itemRoute' => 'owner.services.add-ons',
            'tabCounts' => $this->tabCounts->execute($tenant),
        ];
    }
}
