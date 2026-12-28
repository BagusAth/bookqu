<?php

declare(strict_types=1);

namespace App\Domain\Payout;

/**
 * The smallest payout a business can request (FR-PAYOUT-002, D-041): the configured minimum, or the whole balance when
 * less than that is left, so a small remainder never locks the money or the deletion of the account.
 */
final class PayoutMinimum
{
    public static function for(float $balance): int
    {
        $minimum = (int) config('payouts.min_amount', 10000);
        $available = (int) floor($balance);

        return $available >= 1 ? min($minimum, $available) : $minimum;
    }
}
