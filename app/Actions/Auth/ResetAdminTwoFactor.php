<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use App\Notifications\AdminTwoFactorChangedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Removes an admin's authenticator when the device and the recovery codes are lost (BQ-177,
 * D-031 point 4). Signs the admin out everywhere; the password alone signs in until they turn it on again (BQ-193).
 */
final class ResetAdminTwoFactor
{
    public function execute(User $user): void
    {
        if (! $user->isAdmin()) {
            throw new InvalidArgumentException('Only a platform admin has two-factor authentication.');
        }

        DB::transaction(function () use ($user): void {
            $user->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'two_factor_last_step' => null,
            ]);
            $user->setRememberToken(Str::random(60));
            $user->save();

            if (config('session.driver') === 'database') {
                DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }
        });

        $user->notify(new AdminTwoFactorChangedNotification(AdminTwoFactorChangedNotification::RESET));
    }
}
