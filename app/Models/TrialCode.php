<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A promo code that gives a Premium trial (FR-SUB-015). Platform data, not tenant-owned.
 *
 * @property int $id
 * @property string $code
 * @property int $trial_days
 * @property int $max_uses
 * @property int $used_count
 * @property Carbon $expires_at
 * @property Carbon|null $disabled_at
 */
class TrialCode extends Model
{
    protected $fillable = ['code', 'trial_days', 'max_uses', 'expires_at', 'disabled_at', 'created_by'];

    protected function casts(): array
    {
        return ['trial_days' => 'integer', 'max_uses' => 'integer', 'used_count' => 'integer', 'expires_at' => 'datetime', 'disabled_at' => 'datetime'];
    }

    public function isUsable(): bool
    {
        return $this->disabled_at === null && $this->expires_at->isFuture() && $this->used_count < $this->max_uses;
    }
}
