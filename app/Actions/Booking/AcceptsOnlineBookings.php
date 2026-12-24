<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Domain\Subscription\EntitlementRules;
use App\Domain\Subscription\SubscriptionUsage;
use App\Models\Subscription;
use App\Models\Tenant;

/**
 * Whether customers can book online now (FR-PUBLIC-008): the plan is active and its booking limit is not reached.
 */
final class AcceptsOnlineBookings
{
    public function execute(Tenant $tenant): bool
    {
        $subscription = Subscription::with('plan')->where('idtenant', $tenant->id)->latest('id')->first();

        return EntitlementRules::isUnlimitedBooking($subscription)
            || EntitlementRules::canCreateBooking($subscription, SubscriptionUsage::countOnlineBookings((int) $tenant->id, withHolds: true))['allowed'];
    }
}
