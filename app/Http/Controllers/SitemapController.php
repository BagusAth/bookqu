<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * Generate dynamic XML sitemap for BookQu.
     */
    public function index(): Response
    {
        // Query active, publicly accessible tenants:
        // 1. Must have a valid, non-empty slug.
        // 2. Must belong to an existing user account.
        $tenants = Tenant::query()
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->whereHas('user')
            ->orderBy('updated_at', 'desc')
            ->get(['id', 'namabisnis', 'slug', 'updated_at']);

        $content = view('public.sitemap', [
            'tenants' => $tenants,
        ])->render();

        return response($content, 200)
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }
}
