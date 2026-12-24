<?php

declare(strict_types=1);

namespace App\Actions\Media;

use App\Actions\Schedule\ClaimSlots;
use App\Actions\Tenant\GetStorefrontTenant;
use App\Domain\Landing\LandingDesign;
use App\Models\Asset;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Tenant;
use App\Models\TenantLandingPage;
use App\Models\Unit;
use App\Support\ServiceCache;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Deletes an image from the business's gallery (FR-ASSET-005). An image in use (logo, cover or a
 * service image or the landing page) is deleted only after the owner confirms; its references are then cleared.
 */
class DeleteMediaAsset
{
    /** @var array<int, ?TenantLandingPage> */
    private array $landingPages = [];

    /**
     * @throws ValidationException when the image is in use and the deletion is not confirmed
     */
    public function execute(Tenant $tenant, int $assetId, bool $confirmed): string
    {
        app(TenantContext::class)->setTenantId($tenant->id);

        $asset = DB::transaction(function () use ($tenant, $assetId, $confirmed): Asset {
            ClaimSlots::lockTenant((int) $tenant->id);
            $asset = Asset::where('idtenant', $tenant->id)->findOrFail($assetId);
            $usage = $this->usage($tenant, $asset);
            if ($usage !== [] && ! $confirmed) {
                throw ValidationException::withMessages([
                    'asset' => 'Gambar "'.$asset->title.'" masih dipakai sebagai '.implode(', ', $usage).'. Konfirmasi untuk menghapus dan melepasnya.',
                ]);
            }
            $tenant->forceFill([
                'logo_path' => $tenant->logo_path === $asset->file_path ? null : $tenant->logo_path,
                'banner_path' => $tenant->banner_path === $asset->file_path ? null : $tenant->banner_path,
            ])->save();
            Service::where('idtenant', $tenant->id)->where('image_url', $asset->file_path)->update(['image_url' => null]);
            $this->clearFromLandingPage($tenant, $asset);
            Unit::where('idtenant', $tenant->id)->where('image_path', $asset->file_path)->update(['image_path' => null]);
            Staff::where('idtenant', $tenant->id)->where('image_path', $asset->file_path)->update(['image_path' => null]);
            $asset->delete();

            return $asset;
        });

        Storage::disk('public')->delete($asset->file_path);
        app(GetStorefrontTenant::class)->forget((int) $tenant->id);
        ServiceCache::forget((int) $tenant->id);

        return (string) $asset->title;
    }

    /**
     * Where the image is used, in words for the confirmation.
     *
     * @return list<string>
     */
    public function usage(Tenant $tenant, Asset $asset): array
    {
        $usage = [];
        if ($tenant->logo_path === $asset->file_path) {
            $usage[] = 'logo';
        }
        if ($tenant->banner_path === $asset->file_path) {
            $usage[] = 'sampul';
        }
        $services = Service::where('idtenant', $tenant->id)->where('image_url', $asset->file_path)->count();
        if ($services > 0) {
            $usage[] = $services.' gambar layanan';
        }
        if ($this->onLandingPage($tenant, $asset)) {
            $usage[] = 'gambar halaman depan';
        }

        if (Unit::where('idtenant', $tenant->id)->where('image_path', $asset->file_path)->exists()) {
            $usage[] = 'gambar unit';
        }

        if (Staff::where('idtenant', $tenant->id)->where('image_path', $asset->file_path)->exists()) {
            $usage[] = 'foto staf';
        }

        return $usage;
    }

    private function onLandingPage(Tenant $tenant, Asset $asset): bool
    {
        $landing = $this->landingPage($tenant);

        return in_array((int) $asset->id, [
            ...LandingDesign::references($landing->draft ?? [])['images'],
            ...LandingDesign::references($landing->published ?? [])['images'],
        ], true);
    }

    /** The draft and the published page both lose the image; an open editor has to load the page again. */
    private function clearFromLandingPage(Tenant $tenant, Asset $asset): void
    {
        $landing = $this->landingPage($tenant);
        if ($landing === null || ! $this->onLandingPage($tenant, $asset)) {
            return;
        }

        foreach (['draft', 'published'] as $version) {
            $design = $landing->{$version};
            if (is_array($design)) {
                $allowed = LandingDesign::references($design);
                $allowed['images'] = array_values(array_diff($allowed['images'], [(int) $asset->id]));
                $landing->{$version} = LandingDesign::keepReferences($design, $allowed);
            }
        }
        $landing->revision++;
        $landing->save();
    }

    /** Read once per tenant: the gallery asks for the usage of every image. */
    private function landingPage(Tenant $tenant): ?TenantLandingPage
    {
        return $this->landingPages[(int) $tenant->id] ??= TenantLandingPage::where('idtenant', $tenant->id)->first();
    }
}
