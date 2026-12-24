<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Session state of an admin's two-step sign-in (BQ-177, D-031). After the password the admin
 * is only *pending*: the session holds the user id for five minutes and nobody is signed in.
 * After the code the admin is signed in and the session records which user passed, so a
 * session restored from the remember-me cookie, or one left from before BQ-177, passes again.
 * It also remembers a setup started from the security page after the password (BQ-193).
 */
final class AdminTwoFactorSession
{
    public const PENDING = 'admin_two_factor.pending';

    public const PASSED = 'admin_two_factor.passed_user_id';

    public const RECOVERY_CODES = 'admin_two_factor.recovery_codes';

    public const PENDING_SECONDS = 300;

    public const SETUP = 'admin_two_factor.setup';

    public const SETUP_SECONDS = 600;

    /**
     * Hold the admin as pending and send them to the code.
     */
    public static function begin(Request $request, User $user, bool $remember): RedirectResponse
    {
        $request->session()->regenerate();
        $request->session()->forget(self::PASSED);
        $request->session()->put(self::PENDING, [
            'user_id' => $user->id,
            'remember' => $remember,
            'expires_at' => now()->addSeconds(self::PENDING_SECONDS)->getTimestamp(),
        ]);

        return redirect()->route('admin.two-factor.challenge');
    }

    /**
     * The pending admin, or null when there is none, it expired, the account is no admin or its
     * two-step verification was reset meanwhile.
     */
    public static function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get(self::PENDING);
        if (! is_array($pending) || (int) ($pending['expires_at'] ?? 0) < now()->getTimestamp()) {
            $request->session()->forget(self::PENDING);

            return null;
        }

        $user = User::query()->find((int) ($pending['user_id'] ?? 0));
        if (! $user instanceof User || ! $user->isAdmin() || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(self::PENDING);

            return null;
        }

        return $user;
    }

    /**
     * Sign the pending admin in after a correct code.
     */
    public static function complete(Request $request, User $user): void
    {
        $remember = (bool) ($request->session()->get(self::PENDING)['remember'] ?? false);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->forget([self::PENDING, 'current_tenant_id']);
        $request->session()->put(self::PASSED, $user->id);
    }

    public static function startSetup(Request $request, User $user): void
    {
        $request->session()->put(self::SETUP, [
            'user_id' => $user->id,
            'expires_at' => now()->addSeconds(self::SETUP_SECONDS)->getTimestamp(),
        ]);
    }

    public static function settingUp(Request $request, User $user): bool
    {
        $setup = $request->session()->get(self::SETUP);

        return is_array($setup)
            && (int) ($setup['user_id'] ?? 0) === (int) $user->id
            && (int) ($setup['expires_at'] ?? 0) >= now()->getTimestamp()
            && ! $user->hasTwoFactorEnabled();
    }

    /**
     * The session that turned the verification on has just proved the code; other sessions of
     * the admin have not and must pass the challenge.
     */
    public static function finishSetup(Request $request, User $user): void
    {
        $request->session()->regenerate();
        $request->session()->forget(self::SETUP);
        $request->session()->put(self::PASSED, $user->id);
    }

    public static function forget(Request $request): void
    {
        $request->session()->forget([self::SETUP, self::PASSED]);
    }

    public static function passed(Request $request, User $user): bool
    {
        return (int) $request->session()->get(self::PASSED) === (int) $user->id;
    }
}
