<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Domain\Auth\RecoveryCodes;
use App\Domain\Auth\Totp;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Checks an admin's authenticator code, or a recovery code when allowed (BQ-177, D-031).
 * The user row is locked, so a code or recovery code is accepted once even when two
 * requests race. Five wrong codes per admin lock the check for a minute.
 */
final class VerifyAdminTwoFactor
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 60;

    public const INVALID = 'Kode tidak valid atau sudah dipakai. Masukkan kode terbaru dari aplikasi authenticator.';

    /**
     * Only the setup confirmation passes `$requireConfirmed = false`: everywhere else an
     * unconfirmed secret proves nothing.
     *
     * @throws ValidationException when the code is wrong, used or the admin is throttled
     */
    public function execute(User $user, string $code, bool $allowRecoveryCode = true, bool $requireConfirmed = true): void
    {
        $key = 'admin-two-factor:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'code' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        $code = trim($code);
        $accepted = DB::transaction(function () use ($user, $code, $allowRecoveryCode, $requireConfirmed): bool {
            $locked = User::query()->lockForUpdate()->find($user->id);
            if (! $locked instanceof User || ! $locked->isAdmin() || blank($locked->two_factor_secret)) {
                return false;
            }
            if ($requireConfirmed !== $locked->hasTwoFactorEnabled()) {
                return false;
            }

            $step = Totp::verify((string) $locked->two_factor_secret, $code, $locked->two_factor_last_step);
            if ($step !== null) {
                $locked->forceFill(['two_factor_last_step' => $step])->save();

                return true;
            }

            if ($allowRecoveryCode && $locked->hasTwoFactorEnabled()) {
                $remaining = RecoveryCodes::consume($locked->two_factor_recovery_codes ?? [], $code);
                if ($remaining !== null) {
                    $locked->forceFill(['two_factor_recovery_codes' => $remaining])->save();

                    return true;
                }
            }

            return false;
        });

        if (! $accepted) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            throw ValidationException::withMessages(['code' => self::INVALID]);
        }

        RateLimiter::clear($key);
        $user->refresh();
    }
}
