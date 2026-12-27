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
        if (self::hasEarlyAccess((string) User::query()->whereKey($tenant->iduser)->value('email'))) {
            $this->createTrial->execute($tenant);
        }
    }

    /** Whether this address signed up for early access and the sign-up still gives a trial. */
    public static function hasEarlyAccess(string $email): bool
    {
        $email = mb_strtolower(trim($email));
        $signup = $email === '' ? null : EarlyAccessSignup::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        return $signup !== null && EarlyAccessWindow::givesTrial($signup);
    }
}
