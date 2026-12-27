<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Domain\Subscription\SubscriptionState;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Validation\ValidationException;

/**
 * The Premium trial of an early access sign-up whose account already existed (D-038 point 2). StartAccountPlan gives
 * the trial only at registration, so a Basic account, or one that used the former 7-day trial, starts it here, once.
 */
final class StartEarlyAccessTrial
{
    public function __construct(private CreateTrialSubscription $createTrial, private TenantContext $tenantContext) {}

    public function isOffered(Tenant $tenant): bool
    {
        $owner = $tenant->user;
        if ($owner === null || ! $owner->hasVerifiedEmail() || ! StartAccountPlan::hasEarlyAccess((string) $owner->email)) {
            return false;
        }

        return $this->tenantContext->run((int) $tenant->id, fn (): bool => ! SubscriptionState::isActive(Subscription::latest('id')->first())
            && ! CreateTrialSubscription::hadPremiumTrial());
    }

    public function execute(Tenant $tenant): Subscription
    {
        $subscription = $this->isOffered($tenant) ? $this->createTrial->execute($tenant, afterFormerTrial: true) : null;
        if ($subscription === null || ! $subscription->wasRecentlyCreated) {
            throw ValidationException::withMessages(['early_access' => 'Premium gratis ini tidak tersedia untuk akun Anda, atau sudah pernah dipakai.']);
        }

        return $subscription;
    }
}
