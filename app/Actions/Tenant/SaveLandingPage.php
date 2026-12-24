<?php

declare(strict_types=1);

namespace App\Actions\Tenant;

use App\Domain\Landing\LandingDesign;
use App\Models\Asset;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantLandingPage;
use App\Models\Voucher;
use App\Support\LandingArtwork;
use Illuminate\Support\Facades\DB;

/**
 * Every change to the landing page of a business (D-036, FR-PUBLIC-007). Customers only ever see the published
 * design; saving touches the draft alone. A draft based on an older revision is refused, so two open editors never
 * overwrite each other unnoticed.
 */
class SaveLandingPage
{
    public const array ACTIONS = ['save', 'publish', 'unpublish', 'discard', 'reset'];

    /** The template a new page starts with, per kind of business. */
    private const array FIRST_TEMPLATE = ['court' => 'arena', 'vehicle' => 'arena', 'hair' => 'etalase', 'general' => 'etalase', 'class' => 'teduh', 'clinic' => 'teduh', 'studio' => 'bingkai'];

    /**
     * @param  array<string, mixed>|null  $design  the draft as the editor holds it, for `save`, `publish` and `unpublish`
     *
     * @throws LandingDraftOutdated when the draft was changed elsewhere since `$revision`
     */
    public function execute(Tenant $tenant, string $action, ?array $design = null, int $revision = 0): TenantLandingPage
    {
        return DB::transaction(function () use ($tenant, $action, $design, $revision): TenantLandingPage {
            // The tenant row serialises first saves too, when there is no landing row to lock yet.
            Tenant::query()->whereKey($tenant->id)->lockForUpdate()->first(['id']);
            $landing = TenantLandingPage::query()->firstOrNew(['idtenant' => $tenant->id]);
            if ($landing->revision !== $revision) {
                throw new LandingDraftOutdated;
            }

            $draft = match ($action) {
                'discard' => $landing->published ?? self::firstDesign($tenant),
                'reset' => self::firstDesign($tenant),
                default => $design ?? $landing->draft ?? self::firstDesign($tenant),
            };
            $landing->draft = $this->withOwnRecords($tenant, LandingDesign::normalize($draft));
            $landing->revision++;

            if ($action === 'publish') {
                $landing->published = $landing->draft;
                $landing->published_at = now();
            } elseif ($action === 'unpublish') {
                $landing->published_at = null;
            }
            $landing->save();

            return $landing;
        });
    }

    /** @return array<string, mixed> */
    public static function firstDesign(Tenant $tenant): array
    {
        return LandingDesign::default(self::FIRST_TEMPLATE[LandingArtwork::kind($tenant->jenisbisnis, $tenant->namabisnis)] ?? 'arena');
    }

    /**
     * Drops images, services and promos that are not (or no longer) of this business (INV-TEN-01), for example in a
     * published design that comes back after the owner removed a photo.
     *
     * @param  array<string, mixed>  $design
     * @return array<string, mixed>
     */
    private function withOwnRecords(Tenant $tenant, array $design): array
    {
        $found = LandingDesign::references($design);
        $own = fn (string $model, array $ids): array => $ids === [] ? [] : $model::query()
            ->where('idtenant', $tenant->id)->whereKey($ids)->pluck('id')->map(fn (mixed $id): int => (int) $id)->values()->all();

        return LandingDesign::keepReferences($design, [
            'images' => $own(Asset::class, $found['images']),
            'services' => $own(Service::class, $found['services']),
            'vouchers' => $own(Voucher::class, $found['vouchers']),
        ]);
    }
}
