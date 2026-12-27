<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\PublicSite\CountPublicEvent;
use App\Http\Requests\PublicSite\CountPublicEventRequest;
use Illuminate\Http\Response;

/**
 * Counts visits to BookQu's own public pages, as totals per day.
 */
final class PublicCountController extends Controller
{
    public function store(CountPublicEventRequest $request, CountPublicEvent $countEvent): Response
    {
        $countEvent->execute($request->event(), $request->source());

        return response()->noContent();
    }
}
