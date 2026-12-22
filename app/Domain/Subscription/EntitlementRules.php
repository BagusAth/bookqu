<?php

declare(strict_types=1);

namespace App\Domain\Subscription;

use App\Domain\Modules\ModuleRelease;
use App\Models\Plan;
use App\Models\Subscription;

/**
 * The only home of plan features and limits (INV-SUB-01, ADR-0025). Every business has a plan: a trial gives
 * Premium, a running paid plan gives itself, and everything else is Basic, also without a subscription row.
 */
final class EntitlementRules
{
    public static function planKey(?Subscription $subscription): string
    {
        if ($subscription === null || ! SubscriptionState::isActive($subscription)) {
            return PlanCapability::BASIC;
        }
        if ($subscription->status === SubscriptionState::STATUS_TRIAL) {
            return PlanCapability::PREMIUM;
        }
        $key = strtolower(trim((string) $subscription->plan?->namapaket));

        return PlanCapability::exists($key) ? $key : PlanCapability::BASIC;
    }

    public static function planLabel(?Subscription $subscription): string
    {
        return PlanCapability::label(self::planKey($subscription));
    }

    /**
     * Determine if a tenant's plan allows access to a specific feature.
     *
     * @return array{allowed: bool, reason: string, message: string}
     */
    public static function canAccessFeature(?Subscription $subscription, string $feature): array
    {
        $feature = strtolower(trim($feature));
        if (PlanCapability::has(self::planKey($subscription), $feature)) {
            return [
                'allowed' => true,
                'reason' => $subscription?->status === SubscriptionState::STATUS_TRIAL ? 'trial_active' : 'entitled',
                'message' => '',
            ];
        }

        $required = PlanCapability::lowestSoldWith($feature);

        return [
            'allowed' => false,
            'reason' => 'insufficient_plan',
            'message' => $required === null
                ? 'Fitur ini tidak tersedia untuk paket Anda.'
                : 'Fitur ini tersedia mulai paket '.PlanCapability::label($required).'.',
        ];
    }

    /**
     * Check if a tenant can create another service given current services count.
     *
     * @return array{allowed: bool, maxServices: int, isUnlimited: bool, message: ?string}
     */
    public static function canCreateService(?Subscription $subscription, int $currentServicesCount): array
    {
        $max = self::limit($subscription, 'services');
        $allowed = $max === 0 || $currentServicesCount < $max;

        return [
            'allowed' => $allowed,
            'maxServices' => $max,
            'isUnlimited' => $max === 0,
            'message' => $allowed ? null : 'Batas maksimum layanan ('.$max.') telah tercapai. Silakan upgrade paket Anda.',
        ];
    }

    /**
     * Check if a tenant can accept new online bookings without exceeding the monthly quota.
     *
     * @return array{allowed: bool, maxBooking: int, remaining: int, isUnlimited: bool, message: ?string}
     */
    public static function canCreateBooking(?Subscription $subscription, int $onlineBookingsThisMonth, int $requestedSlots = 1): array
    {
        $max = self::limit($subscription, 'bookings');
        if ($max === 0) {
            return ['allowed' => true, 'maxBooking' => 0, 'remaining' => 999999, 'isUnlimited' => true, 'message' => null];
        }

        $remaining = max(0, $max - $onlineBookingsThisMonth);
        $allowed = $onlineBookingsThisMonth + $requestedSlots <= $max;

        return [
            'allowed' => $allowed,
            'maxBooking' => $max,
            'remaining' => $remaining,
            'isUnlimited' => false,
            'message' => match (true) {
                $allowed => null,
                $remaining === 0 => 'Booking online bulan ini sudah penuh. Hubungi bisnis ini lewat WhatsApp untuk memesan.',
                default => 'Bisnis ini hanya bisa menerima '.$remaining.' booking online lagi bulan ini. Kurangi jumlah sesi atau hubungi bisnis lewat WhatsApp.',
            },
        ];
    }

    public static function isUnlimitedBooking(?Subscription $subscription): bool
    {
        return self::limit($subscription, 'bookings') === 0;
    }

    /** Active bookable staff the plan allows. */
    public static function staffLimit(?Subscription $subscription): int
    {
        return self::limit($subscription, 'staff');
    }

    /**
     * How many of the active staff customers can book now. Subscribers of a retired plan keep everyone they
     * have; the limit then counts only for new staff (D-032 point 15).
     */
    public static function bookableStaff(?Subscription $subscription, int $active): int
    {
        return in_array(self::planKey($subscription), PlanCapability::sold(), true) ? min($active, self::staffLimit($subscription)) : $active;
    }

    /**
     * Whether one more staff member can be switched on. People above the limit stay, nobody is added to them.
     *
     * @return array{allowed: bool, max: int, message: ?string}
     */
    public static function canActivateStaff(?Subscription $subscription, int $active): array
    {
        $max = self::staffLimit($subscription);

        return [
            'allowed' => $active < $max,
            'max' => $max,
            'message' => $active < $max ? null : 'Paket Anda memuat '.$max.' staf aktif. Nonaktifkan staf lain atau naikkan paket.',
        ];
    }

    /** Platform fee in rupiah per online booking payment (D-032 point 8). */
    public static function platformFee(?Subscription $subscription): int
    {
        return (int) config('plans.'.self::planKey($subscription).'.platform_fee', 0);
    }

    /** Accounts of one role besides the Pemilik; null means unlimited. */
    public static function roleLimit(?Subscription $subscription, string $role): ?int
    {
        $team = (array) config('plans.'.self::planKey($subscription).'.team', []);

        return array_key_exists($role, $team) ? $team[$role] : 0;
    }

    /** Retired plans limit all roles together instead of per role. */
    public static function hasSharedTeamLimit(?Subscription $subscription): bool
    {
        return config('plans.'.self::planKey($subscription).'.team_total') !== null;
    }

    /** All team accounts besides the Pemilik; null means unlimited. */
    public static function teamLimit(?Subscription $subscription): ?int
    {
        $plan = (array) config('plans.'.self::planKey($subscription), []);
        if (isset($plan['team_total'])) {
            return (int) $plan['team_total'];
        }
        $limits = array_values((array) ($plan['team'] ?? []));

        return in_array(null, $limits, true) ? null : (int) array_sum($limits);
    }

    /** Whether a running trial or paid plan stands behind the entitlement, not the free Basic plan. */
    public static function hasPaidPlan(?Subscription $subscription): bool
    {
        return self::planKey($subscription) !== PlanCapability::BASIC;
    }

    public static function activePaidPlanName(?Subscription $subscription): ?string
    {
        return self::hasPaidPlan($subscription) && $subscription?->status === SubscriptionState::STATUS_ACTIVE
            ? self::planKey($subscription) : null;
    }

    /** @return array<string, string> */
    public static function advertisedFeatures(string $key): array
    {
        $labels = config('plans.'.$key.'.features', []);
        $modules = config('plans.'.$key.'.feature_modules', []);

        return array_filter($labels, fn ($feature) => ! isset($modules[$feature])
            || ModuleRelease::state($modules[$feature]) === 'released', ARRAY_FILTER_USE_KEY);
    }

    private static function limit(?Subscription $subscription, string $name): int
    {
        return PlanCapability::limit(self::planKey($subscription), $name, $subscription?->plan instanceof Plan ? $subscription->plan : null);
    }
}
