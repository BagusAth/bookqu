<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Support\Facades\Storage;

/**
 * The picture WhatsApp and other apps show beside a shared link. They read no SVG, so a business without a photo gets
 * a ready-made JPG that fits its kind (public/images/bagikan, one per scene of ServiceArtwork).
 */
final class ShareImage
{
    /** The full address: this photo, else the cover of the business, else the ready-made picture. */
    public static function for(Tenant $tenant, ?string $photo = null): string
    {
        $photo ??= $tenant->banner_path ? Storage::url($tenant->banner_path) : null;

        return $photo !== null ? url($photo) : asset('images/bagikan/'.ServiceArtwork::sceneFor($tenant->jenisbisnis, $tenant->namabisnis).'.jpg');
    }
}
