<?php

namespace App\Actions\Subscription;

use App\Actions\Team\ResolveTenantMembership;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Subscription\PlanCapability;
use App\Domain\Subscription\SubscriptionState;
use App\Domain\Team\TenantPermission;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Support\TenantContext;

final class GetPublicPlanCards
{
    /** @return array<string, mixed> */
    public function execute(?User $user): array
    {

        $plans = Plan::all()->keyBy(fn ($plan) => strtolower(trim((string) $plan->namapaket)));

        $member = $user && $user->isOwner() ? app(ResolveTenantMembership::class)->execute($user) : null;
        $currentTenant = $member?->tenant;
        $currentSubscription = null;
        if ($currentTenant) {
            $context = app(TenantContext::class);
            $previous = $context->getTenantId();
            try {
                $context->setTenantId((int) $currentTenant->id);
                $currentSubscription = Subscription::currentFor((int) $currentTenant->id);
            } finally {
                $context->setTenantId($previous);
            }
        }
        $currentKey = $currentTenant ? EntitlementRules::planKey($currentSubscription) : null;

        $isTrial = $currentKey === PlanCapability::PREMIUM && $currentSubscription?->status === SubscriptionState::STATUS_TRIAL;

        $resolvePlanAction = function (string $planKey, string $defaultLabel) use ($user, $plans, $currentKey, $member, $isTrial) {
            $targetPlan = $plans->get($planKey);

            // 1. Guest (unauthenticated)
            if (! $user) {
                return [
                    'url' => route('register', ['plan' => $planKey]),
                    'label' => $defaultLabel,
                    'is_active_plan' => false,
                    'show_login' => true,
                ];
            }

            // 2. Admin
            if ($user->isAdmin()) {
                return [
                    'url' => route('admin.dashboard'),
                    'label' => 'Buka dashboard admin',
                    'is_active_plan' => false,
                    'show_login' => false,
                ];
            }

            // 3. Owner belum verifikasi email
            if ($user->isOwner() && ! $user->hasVerifiedEmail()) {
                return [
                    'url' => route('verification.notice'),
                    'label' => 'Verifikasi email Anda',
                    'is_active_plan' => false,
                    'show_login' => false,
                ];
            }

            if ($member !== null && ! TenantPermission::allowsRole((string) $member->role, 'subscription.manage')) {
                return ['url' => route('owner.dashboard'), 'label' => 'Kembali ke bisnis', 'is_active_plan' => false, 'show_login' => false];
            }

            // 4. Owner dengan paket ini sedang aktif
            if ($currentKey === $planKey && ! $isTrial) {
                return [
                    'url' => route('owner.subscription'),
                    'label' => 'Paket aktif Anda',
                    'is_active_plan' => true,
                    'show_login' => false,
                ];
            }

            // 5. Owner on trial / upgrade / memilih paket lain
            if ($user->isOwner()) {
                $checkoutUrl = $targetPlan ? route('owner.checkout', $targetPlan->id) : route('owner.subscription');
                $label = $isTrial && $currentKey === $planKey ? 'Lanjutkan dengan '.PlanCapability::label($planKey) : ($currentKey !== null && PlanCapability::getPlanLevel($planKey) > PlanCapability::getPlanLevel($currentKey)
                    ? 'Upgrade ke '.PlanCapability::label($planKey)
                    : 'Pilih '.PlanCapability::label($planKey));

                return [
                    'url' => $checkoutUrl,
                    'label' => $label,
                    'is_active_plan' => false,
                    'show_login' => false,
                ];
            }

            // 6. Logged in customer / other role
            return [
                'url' => route('register', ['plan' => $planKey]),
                'label' => $defaultLabel,
                'is_active_plan' => false,
                'show_login' => false,
            ];
        };

        // A plan contains everything of the plans before it, so the advertised features add up.
        $contents = [];
        $cards = array_map(function (string $key) use (&$contents, $plans, $resolvePlanAction): array {
            $contents += EntitlementRules::advertisedFeatures($key);

            return [
                'key' => $key,
                'label' => PlanCapability::label($key),
                'price' => $key === PlanCapability::BASIC ? 0 : (int) ($plans->get($key)->hargabulanan ?? 0),
                'platform_fee' => (int) config('plans.'.$key.'.platform_fee', 0),
                // 0 means unlimited.
                'bookings' => (int) config('plans.'.$key.'.limits.bookings', 0),
                'staff' => (int) config('plans.'.$key.'.limits.staff', 0),
                'services' => (int) config('plans.'.$key.'.limits.services', 0),
                'reports' => isset($contents['analytics'], $contents['promos']),
                'own_website' => isset($contents['landing-page'], $contents['custom-domain']),
                'recommended' => (bool) config('plans.'.$key.'.recommended', false),
                'action' => $resolvePlanAction($key, $key === PlanCapability::BASIC ? 'Buat akun gratis' : 'Pilih '.PlanCapability::label($key)),
            ];
        }, PlanCapability::sold());

        return ['planCards' => $cards];
    }
}
