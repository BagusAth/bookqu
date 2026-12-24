<?php

declare(strict_types=1);

namespace App\Actions\Tenant;

use App\Domain\Tenant\CustomDomain;
use App\Models\Tenant;
use App\Support\CustomerBookingRoutes;
use Carbon\CarbonInterface;

/**
 * The pages of every business for the BookQu sitemap: on a connected own domain the booking page, and the landing page
 * while it is shown (D-035); otherwise the BookQu booking page. Every own domain serves the same robots.txt, which names
 * the BookQu sitemap, so that sitemap may list them.
 */
final class ListPublicPages
{
    public function __construct(private GetLandingPage $getLandingPage) {}

    /** @return list<array{url: string, updatedAt: ?CarbonInterface}> */
    public function execute(): array
    {
        $pages = [];
        $tenants = Tenant::query()->whereNotNull('slug')->where('slug', '!=', '')->whereHas('user')->orderByDesc('updated_at')
            ->get(['id', 'namabisnis', 'slug', 'custom_domain', 'custom_domain_status', 'updated_at']);
        foreach ($tenants as $tenant) {
            foreach ($this->urls($tenant) as $url) {
                $pages[] = ['url' => $url, 'updatedAt' => $tenant->updated_at];
            }
        }

        return $pages;
    }

    /** @return list<string> */
    private function urls(Tenant $tenant): array
    {
        $home = rtrim((string) CustomerBookingRoutes::storefront($tenant), '/');
        if ($tenant->custom_domain_status !== CustomDomain::STATUS_CONNECTED || blank($tenant->custom_domain)) {
            return [$home];
        }

        return $this->getLandingPage->isShown($tenant) ? [$home.'/', $home.'/booking'] : [$home.'/booking'];
    }
}
