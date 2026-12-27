<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Password attempts per account, whatever address they come from (FR-AUTH-008, BQ-206). The route throttle in front
 * counts per IP. An unknown email is counted the same way, so the answer does not tell which accounts exist.
 */
final class SignInAttempts
{
    public const MAX = 10;

    private const WINDOW_SECONDS = 600;

    /** Counts this attempt before the password is checked, so attempts sent together cannot pass the limit. */
    public static function allow(string $email): bool
    {
        return RateLimiter::hit(self::key($email), self::WINDOW_SECONDS) <= self::MAX;
    }

    public static function clear(string $email): void
    {
        RateLimiter::clear(self::key($email));
    }

    public static function waitingTime(string $email): string
    {
        return 'dalam '.max(1, (int) ceil(RateLimiter::availableIn(self::key($email)) / 60)).' menit';
    }

    private static function key(string $email): string
    {
        return 'sign-in-attempts:'.hash('sha256', mb_strtolower(trim($email)));
    }
}
