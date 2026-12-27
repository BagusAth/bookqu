<?php

declare(strict_types=1);

namespace App\Domain\Subscription;

use App\Models\Plan;
use App\Models\Subscription;
use Carbon\Carbon;

final class SubscriptionState
{
    public const STATUS_TRIAL = 'trial';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Determine if a subscription has expired or is cancelled.
     * Evaluates explicit status as well as elapsed period dates.
     */
    public static function isExpired(?Subscription $subscription, ?Carbon $now = null): bool
    {
        if ($subscription === null) {
            return true;
        }

        $now = $now ?? Carbon::now();

        if (in_array($subscription->status, [self::STATUS_EXPIRED, self::STATUS_CANCELLED], true)) {
            return true;
        }

        if ($subscription->status === self::STATUS_TRIAL) {
            if ($subscription->trial_berakhir !== null && $subscription->trial_berakhir->lessThanOrEqualTo($now)) {
                return true;
            }
        }

        if ($subscription->status === self::STATUS_ACTIVE) {
            // The same end the owner sees: without a paid end date, the end of the trial counts.
            $end = self::periodEnd($subscription);
            if ($end !== null && $end->lessThanOrEqualTo($now)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine if a subscription is currently active (either valid trial or active paid period).
     */
    public static function isActive(?Subscription $subscription, ?Carbon $now = null): bool
    {
        if ($subscription === null) {
            return false;
        }

        if (self::isExpired($subscription, $now)) {
            return false;
        }

        return in_array($subscription->status, [self::STATUS_TRIAL, self::STATUS_ACTIVE], true);
    }

    /**
     * Determine remaining trial days.
     */
    public static function getRemainingTrialDays(?Subscription $subscription, ?Carbon $now = null): int
    {
        if ($subscription === null || $subscription->status !== self::STATUS_TRIAL || $subscription->trial_berakhir === null) {
            return 0;
        }

        $now = $now ?? Carbon::now();
        if ($subscription->trial_berakhir->lessThanOrEqualTo($now)) {
            return 0;
        }

        return (int) max(0, ceil($now->diffInDays($subscription->trial_berakhir, false)));
    }

    /**
     * Validate whether a status transition is permitted.
     */
    public static function canTransition(string $fromStatus, string $toStatus): bool
    {
        if ($fromStatus === $toStatus) {
            return true;
        }

        return match ($fromStatus) {
            self::STATUS_TRIAL => in_array($toStatus, [self::STATUS_ACTIVE, self::STATUS_EXPIRED, self::STATUS_CANCELLED], true),
            self::STATUS_ACTIVE => in_array($toStatus, [self::STATUS_EXPIRED, self::STATUS_CANCELLED, self::STATUS_ACTIVE], true),
            self::STATUS_EXPIRED => in_array($toStatus, [self::STATUS_ACTIVE], true), // re-activation / renewal
            self::STATUS_CANCELLED => in_array($toStatus, [self::STATUS_ACTIVE], true), // re-activation
            default => false,
        };
    }

    public static function periodEnd(Subscription $subscription): ?Carbon
    {
        return $subscription->langganan_berakhir ?? $subscription->trial_berakhir;
    }

    /** Calendar days until the plan ends, 0 on the last day; null when it has no end date. */
    public static function daysUntilEnd(Subscription $subscription): ?int
    {
        $end = self::periodEnd($subscription);

        return $end === null ? null : max(0, (int) now()->startOfDay()->diffInDays($end->copy()->startOfDay(), false));
    }

    /**
     * End of the period a paid plan gets when its payment settles at $paidAt (D-002): renewing the
     * same active plan extends from its current end date; a new or different plan starts at $paidAt.
     */
    public static function paidPeriodEnd(?Subscription $current, int $planId, Carbon $paidAt): Carbon
    {
        $start = $paidAt->copy();
        $end = $current === null ? null : self::periodEnd($current);
        if ($end !== null && $current->status === self::STATUS_ACTIVE && self::continuesPlan($current, $planId) && $end->greaterThan($paidAt)) {
            $start = $end->copy();
        }

        return $start->addMonthNoOverflow();
    }

    /** The same plan, or the plan that replaces a retired one, continues the paid period. */
    private static function continuesPlan(Subscription $current, int $planId): bool
    {
        if ((int) $current->idplan === $planId) {
            return true;
        }
        $successor = config('plans.'.$current->plan?->namapaket.'.moves_to');

        return $successor !== null && Plan::query()->whereKey($planId)->value('namapaket') === $successor;
    }
}
