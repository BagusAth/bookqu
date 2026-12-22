<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Tenant\CustomDomain;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A business's own domain serves its storefront only (INV-TEN-03). Sign-in, owner and admin pages
 * there would set session and remember-me cookies on a host that BookQu does not control.
 */
class KeepPlatformPagesOffTenantDomains
{
    /** Requests that only mail a link are not listed: they sign nobody in and their links use the platform host. */
    private const array PLATFORM_PATHS = [
        'owner', 'owner/*', 'admin', 'admin/*', 'auth/*', 'login', 'logout', 'register',
        'reset-password', 'reset-password/*', 'reset-password-update',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();

        // An IP address can never be a business's domain; it is a developer's own network.
        abort_if($request->is(self::PLATFORM_PATHS)
            && filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) === false
            && ! CustomDomain::isPlatformHost($host), 404);

        return $next($request);
    }
}
