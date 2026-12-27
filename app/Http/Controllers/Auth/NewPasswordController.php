<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\EndUserSessions;
use App\Actions\Auth\NotifyAccountSecurity;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AccountSecurityNotification;
use App\Support\SignInAttempts;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    /**
     * Display the password reset view.
     */
    public function create(Request $request): View
    {
        return view('auth.reset-password', [
            'request' => $request,
            'token' => $request->route('token'),
            'email' => is_string($request->query('email')) ? $request->query('email') : '',
        ]);
    }

    /**
     * Handle an incoming new password request.
     */
    public function store(Request $request, EndUserSessions $endUserSessions, NotifyAccountSecurity $notifySecurity): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ], [
            'token.required' => 'Token tidak ditemukan.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use ($endUserSessions, $notifySecurity): void {
                DB::transaction(function () use ($user, $password, $endUserSessions): void {
                    // The token was mailed to this address, so using it proves the mailbox.
                    $user->forceFill([
                        'password' => Hash::make($password),
                        'remember_token' => Str::random(60),
                        'email_verified_at' => $user->email_verified_at ?? now(),
                        'pending_email' => null,
                    ])->save();
                    $endUserSessions->execute($user);
                });

                event(new PasswordReset($user));
                SignInAttempts::clear((string) $user->email);
                $notifySecurity->execute($user, AccountSecurityNotification::PASSWORD_CHANGED);
            }
        );

        if ($status === Password::PASSWORD_RESET && Auth::check()) {
            // The link may be opened while signed in; every session ended, this one included.
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}
