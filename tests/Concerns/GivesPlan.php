<?php

namespace Tests\Concerns;

use App\Domain\Subscription\PlanCapability;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;

/** A business without a subscription is on Basic (ADR-0025); tests of paid features give it a plan. */
trait GivesPlan
{
    protected function givePlan(Tenant $tenant, string $key = PlanCapability::PREMIUM): Subscription
    {
        return Subscription::withoutGlobalScopes()->create([
            'idtenant' => $tenant->id, 'idplan' => $this->plan($key)->id, 'status' => 'active',
            'langganan_mulai' => now(), 'langganan_berakhir' => now()->addYear(),
        ]);
    }

    protected function plan(string $key): Plan
    {
        return Plan::firstOrCreate(['namapaket' => $key], ['hargabulanan' => 100000, 'maxlayanan' => 0, 'maxbooking' => 0, 'isunlimited' => true]);
    }
}
