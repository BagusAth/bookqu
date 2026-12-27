<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\PublicSite\PublicEvent;
use App\Domain\PublicSite\VisitSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * How often one event of the public pages happened on one day (Asia/Jakarta), per source.
 * Platform data without a tenant; never add anything about the visitor.
 *
 * @property int $id
 * @property Carbon $day
 * @property PublicEvent $event
 * @property VisitSource $source
 * @property int $total
 */
class PublicPageCount extends Model
{
    public $timestamps = false;

    protected $fillable = ['day', 'event', 'source', 'total'];

    protected function casts(): array
    {
        return [
            'day' => 'date',
            'event' => PublicEvent::class,
            'source' => VisitSource::class,
            'total' => 'integer',
        ];
    }
}
