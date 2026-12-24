<?php

declare(strict_types=1);

namespace App\Actions\Tenant;

use App\Models\Service;
use App\Models\Tenant;
use App\Support\ServiceArtwork;
use App\Support\StorefrontBranding;
use Illuminate\Support\Facades\Storage;

/** The picture and colours of the printed poster: the cover, else the picture of the first favourite service. */
class GetBookingPoster
{
    /** @return array{picture: string, color: string, onColor: string, tint: string, brandText: string} */
    public function execute(Tenant $tenant): array
    {
        $branding = StorefrontBranding::for($tenant);
        $service = $tenant->banner_path ? null : Service::where('idtenant', $tenant->id)->where('is_active', true)
            ->orderByDesc('is_popular')->orderBy('namalayanan')->first();

        return [
            'picture' => $tenant->banner_path ? Storage::url($tenant->banner_path) : ($service->picture_url ?? ServiceArtwork::urlFor(null)),
            'color' => $branding['color'],
            'onColor' => $branding['onPrimary'],
            'tint' => $branding['tint'],
            'brandText' => $branding['primaryText'],
        ];
    }
}
