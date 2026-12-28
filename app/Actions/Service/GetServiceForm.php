<?php

declare(strict_types=1);

namespace App\Actions\Service;

use App\Domain\Booking\BookingMode;
use App\Domain\Modules\ModuleRelease;
use App\Domain\Subscription\EntitlementRules;
use App\Models\AdditionalItem;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\Unit;
use App\Support\Rupiah;
use App\Support\ServiceArtwork;
use Illuminate\Support\Facades\Route;

/**
 * Prepares the page that adds or changes one service (owner-portal.md §8.6): the current values and the
 * categories, units, extras and gallery images to choose from.
 */
class GetServiceForm
{
    /**
     * @return array<string, mixed> `unitOptions` (name, note) and `addOnOptions` (name, price) are keyed by id, and null when the plan does not have them
     */
    public function execute(Tenant $tenant, ?Service $service = null): array
    {
        $subscription = Subscription::currentFor((int) $tenant->id);
        $has = fn (string $module): bool => ModuleRelease::state($module) === 'released'
            && EntitlementRules::canAccessFeature($subscription, $module)['allowed'];
        $gallery = Asset::where('idtenant', $tenant->id)->latest()->latest('id')->get();
        $addOns = $has('add-ons');

        return [
            'service' => $service,
            'values' => $this->values($service, $gallery->firstWhere('file_path', (string) $service?->image_url), $addOns),
            'usage' => EntitlementRules::canCreateService($subscription, Service::where('idtenant', $tenant->id)->count()),
            'categoryOptions' => Category::where('idtenant', $tenant->id)->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all(),
            'unitOptions' => $has('units') ? Unit::where('idtenant', $tenant->id)->orderBy('name')->get(['id', 'name', 'type', 'kapasitas'])
                ->mapWithKeys(fn (Unit $unit): array => [(int) $unit->id => ['name' => $unit->name, 'note' => $unit->type.', '.$unit->kapasitas.' orang']])->all() : null,
            'addOnOptions' => $addOns ? AdditionalItem::where('idtenant', $tenant->id)->orderBy('name')->get(['id', 'name', 'price'])
                ->mapWithKeys(fn (AdditionalItem $item): array => [(int) $item->id => ['name' => $item->name, 'price' => Rupiah::format($item->price)]])->all() : null,
            'pickerImages' => $gallery->map(fn (Asset $asset): array => ['id' => (int) $asset->id, 'url' => $asset->url, 'alt' => (string) $asset->title])->values()->all(),
            'galleryUrl' => Route::has('owner.booking-page') && ModuleRelease::state('booking-page') !== 'hidden' ? route('owner.booking-page', ['section' => 'galeri']) : null,
            'defaultPicture' => ServiceArtwork::urlFor($service?->namalayanan),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function values(?Service $service, ?Asset $image, bool $addOns): array
    {
        return [
            'namalayanan' => (string) $service?->namalayanan,
            'idcategory' => (string) $service?->idcategory,
            'harga' => $service === null ? '' : (string) (float) $service->harga,
            'satuan_harga' => (string) ($service?->satuan_harga ?: 'sesi'),
            'durasi' => (int) ($service->durasi ?? 60),
            'satuan_durasi' => (string) ($service?->satuan_durasi ?: 'menit'),
            'kapasitas' => (int) ($service->kapasitas ?? 1),
            // Empty when an older service still waits for the owner's choice.
            'booking_mode' => BookingMode::needsChoice($service?->booking_mode, $service?->kapasitas) ? '' : ($service->booking_mode ?? BookingMode::Private)->value,
            'max_people' => (string) $service?->max_people,
            'hasStaff' => (bool) $service?->staff()->exists(),
            'deskripsi' => (string) $service?->deskripsi,
            'unit_ids' => $service?->units()->pluck('units.id')->map(strval(...))->all() ?? [],
            'additional_item_ids' => $addOns && $service !== null ? $service->additionalItems()->pluck('additional_items.id')->map(strval(...))->all() : [],
            'image_asset_id' => (string) $image?->id,
            'imageUrl' => $service?->cover_image_url,
            'is_active' => (bool) ($service->is_active ?? true),
            'auto_open_slots' => (bool) ($service->auto_open_slots ?? false),
            'is_popular' => (bool) ($service->is_popular ?? false),
        ];
    }
}
