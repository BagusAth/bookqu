<?php

declare(strict_types=1);

namespace App\Http\Controllers\Owner;

use App\Actions\Auth\DisconnectGoogle;
use App\Actions\Auth\SetFirstPassword;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\GoogleConfirmation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

/**
 * "Cara masuk" in Pengaturan → Akun (BQ-205, D-038): the password and the Google account a member signs in with.
 */
class OwnerSignInMethodController extends Controller
{
    public static function settingsUrl(string $fragment = '#cara-masuk'): string
    {
        return route('owner.settings', ['tab' => 'account']).$fragment;
    }

    /** Sends the member to Google; GoogleAuthController::callback receives the answer at the one registered address. */
    public function confirmGoogle(Request $request): SymfonyRedirectResponse
    {
        $user = $this->member($request);
        abort_if($user->google_id === null || $user->hasPassword(), 404);
        GoogleConfirmation::request($request, $user);
        $google = Socialite::driver('google');

        return ($google instanceof AbstractProvider ? $google->with(['prompt' => 'select_account', 'login_hint' => $user->email]) : $google)->redirect();
    }

    public function storePassword(Request $request, SetFirstPassword $setFirstPassword): RedirectResponse
    {
        $user = $this->member($request);
        abort_if($user->hasPassword(), 404);
        if (! GoogleConfirmation::isConfirmed($request)) {
            return redirect()->to(self::settingsUrl())->with('error', 'Waktu konfirmasi habis. Tekan Lanjut dengan Google sekali lagi.');
        }
        $data = $request->validate([
            'new_password' => ['required', 'string', Password::defaults()],
            'new_password_confirmation' => ['required', 'same:new_password'],
        ], [
            'new_password.required' => 'Isi kata sandi baru.',
            'new_password_confirmation.required' => 'Ulangi kata sandi baru di sini.',
            'new_password_confirmation.same' => 'Belum sama dengan kata sandi baru. Ketik lagi.',
        ]);

        $setFirstPassword->execute($user, $data['new_password'], $request->session()->getId());
        GoogleConfirmation::forget($request);
        $request->session()->regenerate();

        return redirect()->to(self::settingsUrl())->with('sukses', 'Kata sandi dibuat. Anda bisa masuk dengan Google atau dengan email dan kata sandi.');
    }

    public function disconnectGoogle(Request $request, DisconnectGoogle $disconnectGoogle): RedirectResponse
    {
        $request->validate(['google_password' => ['bail', 'required', 'string', 'current_password']], [
            'google_password.required' => 'Masukkan kata sandi Anda.',
            'google_password.current_password' => 'Kata sandi salah.',
        ]);
        $disconnectGoogle->execute($this->member($request), $request->session()->getId());
        $request->session()->regenerate();

        return redirect()->to(self::settingsUrl())->with('sukses', 'Akun Google diputus. Masuk berikutnya dengan email dan kata sandi.');
    }

    private function member(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
