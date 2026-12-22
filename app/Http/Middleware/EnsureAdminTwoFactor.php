<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\AdminTwoFactorSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin pages need a session that passed the second factor (BQ-177, D-031). A signed-in admin
 * without it (remember-me cookie, session from before BQ-177) is signed out and sent through
 * the code or the setup. Fails closed: no user, no admin page.
 */
class EnsureAdminTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        if (! $user->isAdmin() || AdminTwoFactorSession::passed($request, $user)) {
            return $next($request);
        }

        $remember = Auth::viaRemember();
        Auth::guard('web')->logout();

        return AdminTwoFactorSession::begin($request, $user, $remember);
    }
}
