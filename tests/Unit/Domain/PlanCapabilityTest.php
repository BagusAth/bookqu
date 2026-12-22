<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Subscription\PlanCapability;
use App\Models\Plan;
use Tests\TestCase;

class PlanCapabilityTest extends TestCase
{
    public function test_sold_plans_are_ordered_and_only_paid_ones_can_be_bought(): void
    {
        $this->assertSame(['basic', 'basic-plus', 'premium'], PlanCapability::sold());
        $this->assertFalse(PlanCapability::isPurchasable('basic'));
        $this->assertTrue(PlanCapability::isPurchasable('basic-plus'));
        foreach (['small', 'medium', 'pro', 'unknown'] as $key) {
            $this->assertFalse(PlanCapability::isPurchasable($key), $key);
        }
    }

    public function test_a_higher_plan_contains_every_capability_of_the_plan_below(): void
    {
        // D-032 point 15: a retired plan loses nothing when its subscribers are moved.
        foreach ([['basic', 'basic-plus'], ['basic-plus', 'premium'], ['small', 'basic-plus'], ['medium', 'premium'], ['pro', 'premium']] as [$lower, $higher]) {
            foreach (array_keys(array_filter(config('plans.'.$lower.'.capabilities'))) as $feature) {
                $this->assertTrue(PlanCapability::has($higher, $feature), $higher.' misses '.$feature);
            }
        }
        $this->assertFalse(PlanCapability::has('basic', 'analytics'));
        $this->assertSame('premium', PlanCapability::lowestSoldWith('landing-page'));
    }

    public function test_retired_plans_keep_the_limits_of_their_row(): void
    {
        $small = new Plan(['namapaket' => 'small', 'maxlayanan' => 5, 'maxbooking' => 300, 'isunlimited' => false]);
        $this->assertSame(5, PlanCapability::limit('small', 'services', $small));
        $this->assertSame(300, PlanCapability::limit('small', 'bookings', $small));
        $this->assertSame(50, PlanCapability::limit('basic', 'bookings'));
        $this->assertSame(0, PlanCapability::limit('premium', 'bookings'));
    }
}
