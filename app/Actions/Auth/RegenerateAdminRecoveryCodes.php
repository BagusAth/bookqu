<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Domain\Auth\RecoveryCodes;
use App\Models\User;
use App\Notifications\AdminTwoFactorChangedNotification;
use Illuminate\Validation\ValidationException;

/**
 * Replaces an admin's recovery codes after a fresh authenticator code (BQ-177, D-031 point 5).
 */
final class RegenerateAdminRecoveryCodes
{
    public function __construct(
        private VerifyAdminTwoFactor $verify
    ) {}

    /**
     * @return list<string> the new plain recovery codes, shown once
     *
     * @throws ValidationException when the code is wrong
     */
    public function execute(User $user, string $code): array
    {
        $this->verify->execute($user, $code, allowRecoveryCode: false);

        $codes = RecoveryCodes::generate();
        $user->forceFill(['two_factor_recovery_codes' => RecoveryCodes::hashAll($codes)])->save();

        $user->notify(new AdminTwoFactorChangedNotification(AdminTwoFactorChangedNotification::RECOVERY_CODES_REGENERATED));

        return $codes;
    }
}
