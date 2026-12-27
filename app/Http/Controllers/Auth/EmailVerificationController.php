<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    /**
     * Display the email verification prompt.
     */
    public function notice(Request $request): RedirectResponse|View
    {
        if ($request->user()?->hasVerifiedEmail()) {
            return $request->user()->isOwner()
                ? redirect()->route('owner.dashboard')
                : redirect('/');
        }

        return view('auth.verify-email');
    }

    /**
     * Mark the user's email address as verified. The link proves the mailbox and signing in proves the account,
     * so a link opened by somebody who did not create the account activates nothing (BQ-206).
     */
    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);

        if (! hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            abort(403, 'Link verifikasi tidak valid.');
        }

        if (Auth::check() && Auth::id() !== $user->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if (Auth::guest()) {
            return $user->hasVerifiedEmail()
                ? redirect()->route('login')->with('status', 'Akun sudah aktif. Silakan masuk.')
                : redirect()->guest(route('login'))->with('status', 'Satu langkah lagi: masuk untuk mengaktifkan akun Anda.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return $user->isOwner()
            ? redirect()->route('owner.dashboard')->with('sukses', 'Email Anda sudah aktif.')
            : redirect('/');
    }

    /**
     * Send a new email verification notification.
     */
    public function send(Request $request): RedirectResponse
    {
        if ($request->user()?->hasVerifiedEmail()) {
            return $request->user()->isOwner()
                ? redirect()->route('owner.dashboard')
                : redirect('/');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'Link verifikasi baru sudah dikirim ke email Anda.');
    }
}
