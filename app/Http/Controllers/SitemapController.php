<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tenant\ListPublicPages;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * Generate dynamic XML sitemap for BookQu.
     */
    public function index(ListPublicPages $listPublicPages): Response
    {
        $content = view('public.sitemap', ['pages' => $listPublicPages->execute()])->render();

        return response($content, 200)
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }
}
