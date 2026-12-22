<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Domain\Auth\RecoveryCodes;
use App\Models\User;
use App\Notifications\AdminTwoFactorChangedNotification;
use Illuminate\Validation\ValidationException;

/**
 * Confirms the admin's authenticator with one code and issues the recovery codes (BQ-177).
 */
final class ConfirmAdminTwoFactor
{
    public function __construct(
        private VerifyAdminTwoFactor $verify
    ) {}

    /**
     * @return list<string> the plain recovery codes, shown once
     *
     * @throws ValidationException when the code is wrong
     */
    public function execute(User $user, string $code): array
    {
        $this->verify->execute($user, $code, allowRecoveryCode: false, requireConfirmed: false);

        $codes = RecoveryCodes::generate();
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => RecoveryCodes::hashAll($codes),
        ])->save();

        $user->notify(new AdminTwoFactorChangedNotification(AdminTwoFactorChangedNotification::ENABLED));

        return $codes;
    }
}
