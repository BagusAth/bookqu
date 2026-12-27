<?php

namespace App\Actions\Team;

use App\Domain\Subscription\EntitlementRules;
use App\Domain\Team\TenantPermission;
use App\Models\Subscription;
use App\Models\TenantMember;
use App\Models\User;
use App\Support\RequestMemo;
use App\Support\TenantContext;

final class ResolveTenantMembership
{
    public function __construct(private TenantContext $tenantContext) {}

    /** The one active membership of the user, read once per page (RequestMemo). */
    public function execute(User $user): ?TenantMember
    {
        return RequestMemo::remember('membership:'.$user->id, fn (): ?TenantMember => $this->resolve($user));
    }

    private function resolve(User $user): ?TenantMember
    {
        // scope-bypass: authentication resolves tenancy from the trusted signed-in user, before tenant context exists.
        $members = TenantMember::withoutGlobalScopes()->with('tenant')->where('iduser', $user->id)
            ->whereNotNull('accepted_at')->whereNull('revoked_at')->limit(2)->get();

        $member = $members->count() === 1 ? $members->first() : null;
        if ($member && TenantPermission::isOwnerRole((string) $member->role)
            && (int) $member->tenant?->iduser !== (int) $user->id) {
            return null;
        }

        return $member && $this->isIncludedInPlan($member) ? $member : null;
    }

    /**
     * FR-TEAM-001: an account outside the plan keeps its membership but is paused. When a role is above its limit,
     * the accounts that joined first stay active. Retired plans never pause anyone (D-032 point 15).
     */
    public function isIncludedInPlan(TenantMember $member): bool
    {
        if (TenantPermission::isOwnerRole((string) $member->role)) {
            return true;
        }

        return $this->tenantContext->run((int) $member->idtenant, function () use ($member): bool {
            $subscription = Subscription::currentFor((int) $member->idtenant);
            $limit = EntitlementRules::roleLimit($subscription, (string) $member->role);
            if ($limit === null || EntitlementRules::hasSharedTeamLimit($subscription)) {
                return true;
            }

            return TenantMember::query()->where('role', $member->role)
                ->whereNotNull('accepted_at')->whereNull('revoked_at')->where('id', '<', $member->id)->count() < $limit;
        });
    }

    public function hasMembership(User $user): bool
    {
        // scope-bypass: authentication checks only memberships belonging to this signed-in user.
        return TenantMember::withoutGlobalScopes()->where('iduser', $user->id)->exists();
    }

    public function hasActiveMembershipForUpdate(User $user): bool
    {
        // scope-bypass: invitation acceptance checks the verified user before creating a tenant membership.
        return TenantMember::withoutGlobalScopes()->where('iduser', $user->id)
            ->whereNotNull('accepted_at')->whereNull('revoked_at')->lockForUpdate()->first(['id']) !== null;
    }
}
