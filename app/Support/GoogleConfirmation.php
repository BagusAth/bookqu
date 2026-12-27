<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * A signed-in member signs in with Google again to prove it is them (BQ-205). The request and its result live in the
 * session, belong to one user and last ten minutes; the result is used once, to set the first password.
 */
final class GoogleConfirmation
{
    private const REQUESTED = 'google_confirmation.requested';

    private const CONFIRMED = 'google_confirmation.confirmed';

    private const MINUTES = 10;

    public static function request(Request $request, User $user): void
    {
        self::forget($request);
        self::put($request, self::REQUESTED, $user);
    }

    /** Takes the open request, so one round trip to Google answers it at most once. */
    public static function pullRequest(Request $request, User $user): bool
    {
        $requested = self::holds($request, self::REQUESTED, $user);
        $request->session()->forget(self::REQUESTED);

        return $requested;
    }

    public static function confirm(Request $request, User $user): void
    {
        self::put($request, self::CONFIRMED, $user);
    }

    public static function isConfirmed(Request $request): bool
    {
        return self::holds($request, self::CONFIRMED, $request->user());
    }

    public static function forget(Request $request): void
    {
        $request->session()->forget([self::REQUESTED, self::CONFIRMED]);
    }

    private static function put(Request $request, string $key, User $user): void
    {
        $request->session()->put($key, ['user_id' => $user->id, 'expires_at' => now()->addMinutes(self::MINUTES)->getTimestamp()]);
    }

    private static function holds(Request $request, string $key, ?User $user): bool
    {
        $state = $request->session()->get($key);

        return $user !== null && is_array($state) && ($state['user_id'] ?? null) === $user->id
            && (int) ($state['expires_at'] ?? 0) >= now()->getTimestamp();
    }
}
