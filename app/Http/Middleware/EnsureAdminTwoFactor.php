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
 * An admin who turned two-step verification on needs a session that passed it (BQ-177, BQ-193,
 * D-031). A session without it (remember-me cookie, session from before it was turned on) is
 * signed out and sent to the code. Fails closed: no user, no admin page.
 */
class EnsureAdminTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        if (! $user->isAdmin() || ! $user->hasTwoFactorEnabled() || AdminTwoFactorSession::passed($request, $user)) {
            return $next($request);
        }

        $remember = Auth::viaRemember();
        Auth::guard('web')->logout();

        return AdminTwoFactorSession::begin($request, $user, $remember);
    }
}
