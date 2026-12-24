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
    /** @var array<int, array{services: array<string, int>, units: array<string, int>, staff: array<string, int>, landing: list<int>}> */
    private array $used = [];

    /**
     * @throws ValidationException when the image is in use and the deletion is not confirmed
     */
    public function execute(Tenant $tenant, int $assetId, bool $confirmed): string
    {
        app(TenantContext::class)->setTenantId($tenant->id);

        $asset = DB::transaction(function () use ($tenant, $assetId, $confirmed): Asset {
            ClaimSlots::lockTenant((int) $tenant->id);
            $asset = Asset::where('idtenant', $tenant->id)->findOrFail($assetId);
            unset($this->used[(int) $tenant->id]);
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
        $used = $this->used[(int) $tenant->id] ??= $this->used($tenant);
        $path = (string) $asset->file_path;
        $usage = [];
        if ($tenant->logo_path === $asset->file_path) {
            $usage[] = 'logo';
        }
        if ($tenant->banner_path === $asset->file_path) {
            $usage[] = 'sampul';
        }
        if (isset($used['services'][$path])) {
            $usage[] = $used['services'][$path].' gambar layanan';
        }
        if (in_array((int) $asset->id, $used['landing'], true)) {
            $usage[] = 'gambar halaman depan';
        }
        if (isset($used['units'][$path])) {
            $usage[] = 'gambar unit';
        }
        if (isset($used['staff'][$path])) {
            $usage[] = 'foto staf';
        }

        return $usage;
    }

    /**
     * Every image in use, read once per tenant: the gallery asks for the usage of each of its images.
     *
     * @return array{services: array<string, int>, units: array<string, int>, staff: array<string, int>, landing: list<int>}
     */
    private function used(Tenant $tenant): array
    {
        $count = fn (string $model, string $column): array => array_count_values($model::query()->where('idtenant', $tenant->id)
            ->whereNotNull($column)->pluck($column)->map(fn (mixed $path): string => (string) $path)->all());
        $landing = TenantLandingPage::where('idtenant', $tenant->id)->first();

        return [
            'services' => $count(Service::class, 'image_url'),
            'units' => $count(Unit::class, 'image_path'),
            'staff' => $count(Staff::class, 'image_path'),
            'landing' => [
                ...LandingDesign::references($landing->draft ?? [])['images'],
                ...LandingDesign::references($landing->published ?? [])['images'],
            ],
        ];
    }

    /** The draft and the published page both lose the image; an open editor has to load the page again. */
    private function clearFromLandingPage(Tenant $tenant, Asset $asset): void
    {
        $landing = TenantLandingPage::where('idtenant', $tenant->id)->first();
        if ($landing === null || ! in_array((int) $asset->id, $this->used($tenant)['landing'], true)) {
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
}
