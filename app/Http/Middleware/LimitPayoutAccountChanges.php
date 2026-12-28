<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Payout accounts change at most three times per ten minutes, and three wrong passwords pause them for
 * the same time (FR-PAYOUT-002, BQ-191). A mistyped account number counts for neither. Requests of one
 * user run one after another, so sending several at once cannot pass a limit. `throttle:current-password`
 * stays in front of this middleware and counts every request.
 */
final class LimitPayoutAccountChanges
{
    public const MAX_CHANGES = 3;

    public const MAX_WRONG_PASSWORDS = 3;

    private const WINDOW_SECONDS = 600;

    public function handle(Request $request, Closure $next): Response
    {
        $user = (string) $request->user()?->getAuthIdentifier();
        $changes = 'payout-account-changes:'.$user;
        $wrongPasswords = 'payout-account-passwords:'.$user;

        try {
            return Cache::lock('payout-account-lock:'.$user, 30)->block(5, function () use ($request, $next, $changes, $wrongPasswords): Response {
                if (RateLimiter::tooManyAttempts($wrongPasswords, self::MAX_WRONG_PASSWORDS)) {
                    return self::refuse($request, 'Kata sandi salah '.self::MAX_WRONG_PASSWORDS.' kali. Demi keamanan, coba lagi '.self::waitingTime($wrongPasswords).'.', RateLimiter::availableIn($wrongPasswords));
                }
                if (RateLimiter::tooManyAttempts($changes, self::MAX_CHANGES)) {
                    return self::refuse($request, 'Rekening sudah diubah '.self::MAX_CHANGES.' kali dalam 10 menit terakhir. Demi keamanan, coba lagi '.self::waitingTime($changes).'.', RateLimiter::availableIn($changes));
                }

                $response = $next($request);

                // The router turns an exception into a response before it gets back here and keeps it on `exception`.
                $exception = $response->exception ?? null;
                if ($exception instanceof ValidationException) {
                    if (isset($exception->validator->failed()['current_password']['CurrentPassword'])) {
                        RateLimiter::hit($wrongPasswords, self::WINDOW_SECONDS);
                    }
                } elseif ($exception === null && $response->getStatusCode() < HttpResponse::HTTP_BAD_REQUEST) {
                    RateLimiter::hit($changes, self::WINDOW_SECONDS);
                }

                return $response;
            });
        } catch (LockTimeoutException) {
            return self::refuse($request, 'Perubahan rekening sebelumnya masih diproses. Coba lagi sebentar.', 5);
        }
    }

    /**
     * The answer when a limit is reached: back to the accounts with the reason, instead of a bare 429 page. Only what
     * reopens the same form is kept; the number, the holder and the password never enter the session.
     */
    public static function refuse(Request $request, string $message, int $retryAfter): Response
    {
        $headers = ['Retry-After' => (string) max(1, $retryAfter)];

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'errors' => ['rekening' => [$message]]], HttpResponse::HTTP_TOO_MANY_REQUESTS, $headers)
            : redirect()->route('owner.payments', ['tab' => 'rekening'])
                ->withInput($request->only(['_action', 'account_id', 'delete_id', 'bank_kode']))->withErrors(['rekening' => $message]);
    }

    private static function waitingTime(string $key): string
    {
        return 'dalam '.max(1, (int) ceil(RateLimiter::availableIn($key) / 60)).' menit';
    }
}
