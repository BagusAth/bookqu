<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline browser security headers on every response (BQ-176, NFR-SEC-001, NFR-SEC-004).
 *
 * A header a route already set wins, so `CustomerAccessHeaders` keeps its stricter
 * `no-referrer`. HSTS is sent only over HTTPS in production and without `includeSubDomains`,
 * because custom booking domains and other subdomains are not ours to pin.
 */
class SecurityHeaders
{
    public const HSTS = 'max-age=31536000';

    /**
     * @var array<string, string>
     */
    private const DEFAULTS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Content-Security-Policy' => "frame-ancestors 'self'",
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::DEFAULTS as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        if ($request->isSecure() && app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', self::HSTS);
        }

        return $response;
    }
}
