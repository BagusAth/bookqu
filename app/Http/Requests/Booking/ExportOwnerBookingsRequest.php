<?php

namespace App\Http\Requests\Booking;

use App\Domain\Subscription\EntitlementRules;
use App\Domain\Team\TenantPermission;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Traits\ResolvesOwnerTenant;

/**
 * The booking export carries amounts and contacts, so role and plan are decided before its filters
 * are looked at.
 */
class ExportOwnerBookingsRequest extends ListOwnerBookingsRequest
{
    use ResolvesOwnerTenant;

    private ?Tenant $tenant = null;

    public function authorize(): bool
    {
        $tenant = $this->tenant();
        abort_unless($this->memberMay('revenue.view'), 403);
        abort_unless(EntitlementRules::canAccessFeature($tenant->subscription, 'analytics.export')['allowed'], 403);

        return true;
    }

    public function tenant(): Tenant
    {
        return $this->tenant ??= $this->resolveTenant() ?? abort(404);
    }

    public function memberMay(string $ability): bool
    {
        $member = $this->attributes->get('tenant_member');

        return $member instanceof TenantMember && TenantPermission::allowsRole($member->role, $ability);
    }
}
