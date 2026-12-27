<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/**
 * A verified Google account without a BookQu account, kept in the session for 30 minutes while its owner registers a
 * business (BQ-172) or accepts a team invitation (BQ-206).
 */
final class PendingGoogleRegistration
{
    private const KEY = 'google_registration';

    private const MINUTES = 30;

    public static function put(Request $request, string $googleId, string $email, string $name): void
    {
        $request->session()->put(self::KEY, [
            'google_id' => $googleId,
            'email' => $email,
            'name' => $name,
            'expires_at' => now()->addMinutes(self::MINUTES)->getTimestamp(),
        ]);
    }

    /** @return array{google_id: string, email: string, name: string}|null */
    public static function get(Request $request): ?array
    {
        $pending = $request->session()->get(self::KEY);
        if (! is_array($pending) || ($pending['expires_at'] ?? 0) < now()->getTimestamp()) {
            self::forget($request);

            return null;
        }

        return ['google_id' => (string) $pending['google_id'], 'email' => (string) $pending['email'], 'name' => (string) $pending['name']];
    }

    public static function forget(Request $request): void
    {
        $request->session()->forget(self::KEY);
    }
}
