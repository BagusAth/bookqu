<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Actions\Schedule\ClaimSlots;
use App\Domain\Subscription\PlanCapability;
use App\Domain\Subscription\SubscriptionState;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

class CreateTrialSubscription
{
    public const DAYS = 30;

    /**
     * Give the business its one Premium trial (FR-SUB-003, FR-SUB-015). An account that already had a trial, or a
     * business with a running plan, gets nothing new; the current subscription, if any, is returned.
     * `$afterFormerTrial` ignores the 7-day trial that every account got before D-032, but never a Premium trial.
     */
    public function execute(Tenant $tenant, int $trialDays = self::DAYS, ?int $trialCodeId = null, bool $afterFormerTrial = false): ?Subscription
    {
        return app(TenantContext::class)->run((int) $tenant->id, fn (): ?Subscription => DB::transaction(function () use ($tenant, $trialDays, $trialCodeId, $afterFormerTrial): ?Subscription {
            ClaimSlots::lockTenant((int) $tenant->id);
            $owner = User::query()->lockForUpdate()->findOrFail($tenant->iduser);
            $existing = Subscription::latest('id')->first();
            $hadTrial = $afterFormerTrial ? self::hadPremiumTrial() : $owner->trial_used_at !== null;
            if ($hadTrial || SubscriptionState::isActive($existing)) {
                return $existing;
            }

            $owner->forceFill(['trial_used_at' => now()])->save();

            return Subscription::create([
                'idtenant' => $tenant->id,
                'idplan' => Plan::firstOrCreate(
                    ['namapaket' => PlanCapability::PREMIUM],
                    ['hargabulanan' => 349000, 'maxlayanan' => 0, 'maxbooking' => 0, 'isunlimited' => true],
                )->id,
                'status' => SubscriptionState::STATUS_TRIAL,
                'trial_berakhir' => now()->addDays($trialDays),
                'trial_code_id' => $trialCodeId,
            ]);
        }));
    }

    /** Whether the current tenant ever had a trial of Premium; the former trials were of Pro. */
    public static function hadPremiumTrial(): bool
    {
        return Subscription::whereNotNull('trial_berakhir')
            ->whereHas('plan', fn ($plan) => $plan->where('namapaket', PlanCapability::PREMIUM))->exists();
    }
}
