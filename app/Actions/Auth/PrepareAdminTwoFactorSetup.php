<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Domain\Auth\Totp;
use App\Models\User;
use LogicException;

/**
 * Gives an admin without a confirmed authenticator a new secret to scan (BQ-177, BQ-193). The
 * secret is stored encrypted but unconfirmed. Every start makes a new one, so a secret shown in
 * an earlier, abandoned setup can never become the active one.
 */
final class PrepareAdminTwoFactorSetup
{
    public function execute(User $user): string
    {
        if (! $user->isAdmin() || $user->hasTwoFactorEnabled()) {
            throw new LogicException('Two-factor setup is only for an admin without a confirmed authenticator.');
        }

        $secret = Totp::generateSecret();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => null,
            'two_factor_last_step' => null,
        ])->save();

        return $secret;
    }
}
