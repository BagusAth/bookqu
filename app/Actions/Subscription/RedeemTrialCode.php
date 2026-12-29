<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Domain\Subscription\EntitlementRules;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TrialCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Starts a Premium trial with a promo code from the team (FR-SUB-015). */
final class RedeemTrialCode
{
    public function __construct(private CreateTrialSubscription $createTrial) {}

    public function execute(Tenant $tenant, string $code): Subscription
    {
        // The account is judged before the code, so an account that cannot use one learns nothing about which codes exist.
        self::checkAccount($tenant);

        return DB::transaction(function () use ($tenant, $code): Subscription {
            // The code row is locked first, so two accounts cannot both take the last use.
            $trialCode = TrialCode::query()->where('code', mb_strtoupper(trim($code)))->lockForUpdate()->first();
            if ($trialCode === null || ! $trialCode->isUsable()) {
                throw ValidationException::withMessages(['kode' => 'Kode ini salah atau sudah tidak berlaku.']);
            }
            self::checkAccount($tenant);

            $subscription = $this->createTrial->execute($tenant, $trialCode->trial_days, $trialCode->id);
            if ($subscription === null || (int) $subscription->trial_code_id !== $trialCode->id) {
                throw ValidationException::withMessages(['kode' => 'Akun ini sudah pernah memakai uji coba.']);
            }
            $trialCode->increment('used_count');

            return $subscription;
        });
    }

    private static function checkAccount(Tenant $tenant): void
    {
        if (User::query()->whereKey($tenant->iduser)->whereNotNull('trial_used_at')->exists()) {
            throw ValidationException::withMessages(['kode' => 'Akun ini sudah pernah memakai uji coba.']);
        }
        if (EntitlementRules::hasPaidPlan($tenant->subscription()->with('plan')->first())) {
            throw ValidationException::withMessages(['kode' => 'Kode uji coba hanya bisa dipakai saat bisnis Anda di paket Basic.']);
        }
    }
}
