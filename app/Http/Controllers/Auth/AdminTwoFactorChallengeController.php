<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\VerifyAdminTwoFactor;
use App\Http\Controllers\Concerns\FinishesSignIn;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TwoFactorCodeRequest;
use App\Support\AdminTwoFactorSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Second step of an admin sign-in: the authenticator or a recovery code (BQ-177, D-031).
 */
class AdminTwoFactorChallengeController extends Controller
{
    use FinishesSignIn;

    public function create(Request $request): View|RedirectResponse
    {
        $user = AdminTwoFactorSession::pendingUser($request);
        if ($user === null) {
            return self::expired();
        }
        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.two-factor.setup');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(TwoFactorCodeRequest $request, VerifyAdminTwoFactor $verify): RedirectResponse
    {
        $user = AdminTwoFactorSession::pendingUser($request);
        if ($user === null) {
            return self::expired();
        }
        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.two-factor.setup');
        }

        $verify->execute($user, $request->code());
        AdminTwoFactorSession::complete($request, $user);

        return redirect()->route('admin.dashboard');
    }

    public static function expired(): RedirectResponse
    {
        return redirect()->route('login')
            ->withErrors(['email' => 'Sesi verifikasi sudah berakhir. Silakan masuk lagi.']);
    }
}
