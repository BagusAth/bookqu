<?php

declare(strict_types=1);

namespace App\Domain\Subscription;

use App\Models\Plan;

/** Reads the plan list of config/plans.php (ADR-0025). Ask EntitlementRules what a business may do. */
final class PlanCapability
{
    public const BASIC = 'basic';

    public const BASIC_PLUS = 'basic-plus';

    public const PREMIUM = 'premium';

    public const FEATURE_ANALYTICS = 'analytics';

    public const FEATURE_LANDING_PAGE = 'landing-page';

    public static function exists(string $key): bool
    {
        return is_array(config('plans.'.$key));
    }

    public static function label(string $key): string
    {
        return (string) config('plans.'.strtolower(trim($key)).'.label', ucfirst($key));
    }

    public static function getPlanLevel(string $key): int
    {
        return (int) config('plans.'.strtolower(trim($key)).'.level', 0);
    }

    public static function has(string $key, string $feature): bool
    {
        // Feature names contain dots, so the list is read whole instead of through a config path.
        return (((array) config('plans.'.$key.'.capabilities', []))[$feature] ?? false) === true;
    }

    /** @return list<string> keys of the plans on offer, cheapest first */
    public static function sold(): array
    {
        return array_keys(array_filter((array) config('plans', []), fn (array $plan): bool => ($plan['sold'] ?? false) === true));
    }

    /** Whether owners can buy this plan; Basic is free and a retired plan is no longer sold. */
    public static function isPurchasable(string $key): bool
    {
        return $key !== self::BASIC && in_array($key, self::sold(), true);
    }

    public static function lowestSoldWith(string $feature): ?string
    {
        foreach (self::sold() as $key) {
            if (self::has($key, $feature)) {
                return $key;
            }
        }

        return null;
    }

    /** A plan limit, 0 for unlimited. Service and booking limits of the retired plans stay in their `plans` row. */
    public static function limit(string $key, string $name, ?Plan $plan = null): int
    {
        $limits = (array) config('plans.'.$key.'.limits', []);
        if (array_key_exists($name, $limits)) {
            return (int) $limits[$name];
        }
        if ($plan === null || $plan->isunlimited) {
            return 0;
        }

        return max(0, (int) ($name === 'services' ? $plan->maxlayanan : $plan->maxbooking));
    }
}
