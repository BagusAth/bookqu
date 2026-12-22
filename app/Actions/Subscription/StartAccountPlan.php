<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Domain\EarlyAccess\EarlyAccessWindow;
use App\Models\EarlyAccessSignup;
use App\Models\Tenant;
use App\Models\User;

/** The plan of a new account: a Premium trial for early access sign-ups, Basic for everyone else (FR-SUB-015). */
final class StartAccountPlan
{
    public function __construct(private CreateTrialSubscription $createTrial) {}

    public function execute(Tenant $tenant): void
    {
        $email = mb_strtolower(trim((string) User::query()->whereKey($tenant->iduser)->value('email')));
        $signup = $email === '' ? null : EarlyAccessSignup::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($signup !== null && EarlyAccessWindow::givesTrial($signup)) {
            $this->createTrial->execute($tenant);
        }
    }
}
