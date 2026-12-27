<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use App\Notifications\AdminTwoFactorChangedNotification;
use Illuminate\Validation\ValidationException;

/**
 * An admin turns their own two-step verification off with a fresh code or a recovery code
 * (BQ-193, D-031 amended). Afterwards the password alone signs them in.
 */
final class DisableAdminTwoFactor
{
    public function __construct(
        private VerifyAdminTwoFactor $verify
    ) {}

    /**
     * @throws ValidationException when the code is wrong
     */
    public function execute(User $user, string $code): void
    {
        $this->verify->execute($user, $code);

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();

        $user->notify(new AdminTwoFactorChangedNotification(AdminTwoFactorChangedNotification::DISABLED));
    }
}
