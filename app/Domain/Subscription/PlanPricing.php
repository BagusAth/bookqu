<?php

declare(strict_types=1);

namespace App\Domain\Subscription;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Carbon\Carbon;

/** The monthly price a business pays, including the price promised to Medium subscribers (D-032 point 15). */
final class PlanPricing
{
    public const FORMER_MEDIUM_PRICE = 299000;

    public const PROMISE_MONTHS = 12;

    public static function monthly(Tenant $tenant, Plan $plan, ?Subscription $current, ?Carbon $at = null): float
    {
        $list = (float) $plan->hargabulanan;
        if ($plan->namapaket !== PlanCapability::PREMIUM) {
            return $list;
        }
        $promised = $tenant->premium_price_until !== null && $tenant->premium_price_until->greaterThan($at ?? now())
            ? (float) $tenant->premium_price
            : (self::earnsPromise($tenant, $current) ? (float) self::FORMER_MEDIUM_PRICE : null);

        return $promised === null ? $list : min($list, $promised);
    }

    /** Fixes the promised price for 12 months, at the move or at the first renewal, whichever comes first. */
    public static function keepPromise(Tenant $tenant, ?Subscription $current): void
    {
        if (self::earnsPromise($tenant, $current)) {
            $tenant->forceFill(['premium_price' => self::FORMER_MEDIUM_PRICE, 'premium_price_until' => now()->addMonthsNoOverflow(self::PROMISE_MONTHS)])->save();
        }
    }

    /** A Medium subscriber who has not been moved yet gets the promised price from the move or the next renewal. */
    public static function earnsPromise(Tenant $tenant, ?Subscription $current): bool
    {
        return $tenant->premium_price_until === null && $current?->status !== SubscriptionState::STATUS_TRIAL
            && config('plans.'.$current?->plan?->namapaket.'.premium_price_promise', false) === true;
    }
}
