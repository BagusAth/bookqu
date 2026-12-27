<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Domain\Subscription\EntitlementRules;
use App\Models\Subscription;
use App\Models\Tenant;

/** Whether the current plan of a business includes a feature, for code that has no subscription at hand. */
final class TenantHasFeature
{
    public function execute(Tenant $tenant, string $feature): bool
    {
        return EntitlementRules::canAccessFeature(Subscription::currentFor((int) $tenant->id), $feature)['allowed'];
    }
}
