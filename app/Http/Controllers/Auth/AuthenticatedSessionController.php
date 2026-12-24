<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Concerns\FinishesSignIn;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\AdminTwoFactorSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    use FinishesSignIn;

    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        // An admin who turned two-step verification on is not signed in by the password alone (BQ-177, BQ-193)
        $user = Auth::getProvider()->retrieveByCredentials(['email' => $credentials['email']]);
        if ($user instanceof User && $user->isAdmin() && $user->hasTwoFactorEnabled()) {
            if (! Auth::validate($credentials)) {
                return back()
                    ->withErrors(['email' => 'Email atau kata sandi salah.'])
                    ->onlyInput('email', 'remember');
            }

            return AdminTwoFactorSession::begin($request, $user, $request->boolean('remember'));
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah.'])
                ->onlyInput('email', 'remember');
        }

        return $this->finishSignIn($request);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        // Nothing of this account may stay for the next person on the same browser.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
