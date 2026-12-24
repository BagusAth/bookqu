<?php

declare(strict_types=1);

namespace App\Actions\Media;

use App\Models\Asset;
use App\Models\Tenant;
use App\Support\ImageShrinker;
use App\Support\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Puts an image into the business's media gallery (FR-ASSET-005, AC-HBK-05). Files are stored under
 * the business's own folder on the public disk; every image field of the owner portal picks from or
 * uploads into this gallery. A large photo is made smaller first, so customers on a phone never load the original.
 */
class StoreMediaAsset
{
    public const CATEGORIES = ['logo' => 'Logo', 'cover' => 'Sampul', 'service' => 'Layanan', 'gallery' => 'Galeri', 'other' => 'Lainnya'];

    public const MAX_KILOBYTES = 10240;

    public function execute(Tenant $tenant, UploadedFile $file, ?string $title = null, ?string $category = null): Asset
    {
        app(TenantContext::class)->setTenantId($tenant->id);

        $category = array_key_exists((string) $category, self::CATEGORIES) ? (string) $category : 'other';
        $title = trim((string) $title) !== '' ? trim((string) $title) : pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $folder = "tenants/{$tenant->id}/assets";
        $small = ImageShrinker::shrink((string) $file->getRealPath());
        if ($small !== null) {
            $path = $folder.'/'.Str::random(40).'.'.$small['extension'];
            Storage::disk('public')->put($path, $small['contents']);
        } else {
            $path = $file->store($folder, 'public');
        }
        $dimensions = $small !== null ? [$small['width'], $small['height']] : @getimagesize($file->getRealPath());

        return Asset::create([
            'idtenant' => $tenant->id,
            'title' => mb_substr($title, 0, 150),
            'category' => $category,
            'file_path' => $path,
            'mime_type' => $small['mime'] ?? $file->getMimeType(),
            'file_size' => $small !== null ? strlen($small['contents']) : $file->getSize(),
            'dimensions' => is_array($dimensions) ? $dimensions[0].'x'.$dimensions[1] : null,
        ]);
    }
}
