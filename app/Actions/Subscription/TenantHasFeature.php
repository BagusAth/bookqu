<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Domain\Subscription\EntitlementRules;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\TenantContext;

/** Whether the current plan of a business includes a feature, for code that has no subscription at hand. */
final class TenantHasFeature
{
    public function __construct(private TenantContext $tenantContext) {}

    public function execute(Tenant $tenant, string $feature): bool
    {
        return $this->tenantContext->run((int) $tenant->id, fn (): bool => EntitlementRules::canAccessFeature(
            Subscription::with('plan')->latest('id')->first(), $feature)['allowed']);
    }
}
