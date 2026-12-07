<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Domain\Auth\Totp;
use App\Models\User;
use LogicException;

/**
 * Gives an admin without a confirmed authenticator a secret to scan (BQ-177). The secret is
 * stored encrypted but unconfirmed, and kept across page reloads so a scanned QR code stays valid.
 */
final class PrepareAdminTwoFactorSetup
{
    public function execute(User $user): string
    {
        if (! $user->isAdmin() || $user->hasTwoFactorEnabled()) {
            throw new LogicException('Two-factor setup is only for an admin without a confirmed authenticator.');
        }

        if (blank($user->two_factor_secret)) {
            $user->forceFill([
                'two_factor_secret' => Totp::generateSecret(),
                'two_factor_recovery_codes' => null,
                'two_factor_last_step' => null,
            ])->save();
        }

        return (string) $user->two_factor_secret;
    }
}
