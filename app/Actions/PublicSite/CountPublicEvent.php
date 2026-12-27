<?php

declare(strict_types=1);

namespace App\Actions\PublicSite;

use App\Domain\PublicSite\PublicEvent;
use App\Domain\PublicSite\VisitSource;
use App\Models\PublicPageCount;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Adds one to today's total of an event and source. One statement, so simultaneous visits are all counted.
 */
final class CountPublicEvent
{
    public function execute(PublicEvent $event, VisitSource $source): void
    {
        PublicPageCount::query()->upsert(
            [[
                'day' => CarbonImmutable::now('Asia/Jakarta')->toDateString(),
                'event' => $event->value,
                'source' => $source->value,
                'total' => 1,
            ]],
            ['day', 'event', 'source'],
            ['total' => DB::raw('public_page_counts.total + 1')],
        );
    }
}
