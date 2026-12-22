<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One setting of the platform itself (BQ-185). Platform data: no tenant column.
 */
class PlatformSetting extends Model
{
    public const EARLY_ACCESS_CLOSES_AT = 'early_access_closes_at';

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];
}
