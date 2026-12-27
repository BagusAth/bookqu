<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Carbon\Carbon;
use Database\Factories\TenantLandingPageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The landing page of a Premium business (D-035, D-036, FR-PUBLIC-007). `draft` is what the owner works on and
 * `published` what customers see on the home of the own domain while `published_at` is set; both hold the settings of
 * App\Domain\Landing\LandingDesign. `revision` grows with every saved draft, so a stale editor never overwrites it.
 * The columns `template`, `headline`, `sections` and `banner_asset_id` belong to the former page and are not read.
 *
 * @property int $id
 * @property int $idtenant
 * @property array<string, mixed>|null $draft
 * @property array<string, mixed>|null $published
 * @property int $revision
 * @property Carbon|null $published_at
 */
class TenantLandingPage extends Model
{
    /** @use HasFactory<TenantLandingPageFactory> */
    use BelongsToTenant, HasFactory;

    protected $attributes = ['revision' => 0];

    protected $fillable = [
        'idtenant',
        'draft',
        'published',
        'revision',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'draft' => 'array',
            'published' => 'array',
            'revision' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'idtenant');
    }
}
