<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\GoogleSignInRejected;
use App\Actions\Auth\RegisterOwnerWithGoogle;
use App\Actions\Auth\ResolveGoogleSignIn;
use App\Actions\Subscription\CreateTrialSubscription;
use App\Actions\Subscription\StartAccountPlan;
use App\Actions\Team\ManageTeam;
use App\Http\Controllers\Concerns\FinishesSignIn;
use App\Http\Controllers\Controller;
use App\Http\Controllers\EarlyAccessController;
use App\Http\Controllers\Owner\OwnerSignInMethodController;
use App\Http\Requests\Auth\CompleteGoogleRegistrationRequest;
use App\Models\User;
use App\Support\GoogleConfirmation;
use App\Support\PendingGoogleRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Laravel\Socialite\AbstractUser;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

/**
 * Sign in and register with Google (FR-AUTH-009, BQ-172).
 */
class GoogleAuthController extends Controller
{
    use FinishesSignIn;

    /** Where a guest pressed the button: `daftar` (register) or `undangan` (team invitation). */
    private const ORIGIN_KEY = 'google_origin';

    private const FAILED_MESSAGE = 'Masuk dengan Google gagal. Coba lagi atau masuk dengan email dan kata sandi.';

    public function redirect(Request $request): SymfonyRedirectResponse
    {
        if ($request->user() instanceof User) {
            return $this->home($request->user());
        }
        $request->session()->put(self::ORIGIN_KEY, $request->query('asal'));

        // The Google driver already requests only openid, profile and email.
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, ResolveGoogleSignIn $resolveGoogleSignIn, ManageTeam $team): RedirectResponse
    {
        if ($request->user() instanceof User) {
            return $this->confirmMember($request, $request->user());
        }
        $origin = $request->session()->pull(self::ORIGIN_KEY);

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            Log::warning('Google sign-in callback failed.', ['exception' => $exception::class]);

            return $this->failed();
        }

        $googleId = (string) $googleUser->getId();
        $email = (string) $googleUser->getEmail();
        $emailVerified = $googleUser instanceof AbstractUser
            && filter_var($googleUser->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOL);

        try {
            $user = $resolveGoogleSignIn->execute($googleId, $email, $emailVerified);
        } catch (GoogleSignInRejected) {
            return $this->failed();
        }

        if ($user === null) {
            return $this->newcomer($request, $team, $googleId, $email, (string) $googleUser->getName(), $origin);
        }

        if ($origin === 'undangan' && is_int($request->session()->get('team_invitation_id'))) {
            $request->session()->put('url.intended', route('team-invitation.show'));
        }
        Auth::login($user);
        $response = $this->finishSignIn($request);

        return $origin === 'daftar'
            ? $response->with('pesan', 'Email ini sudah punya akun BookQu, jadi Anda masuk ke akun itu.')
            : $response;
    }

    /**
     * No BookQu account yet: the owner of an invited address joins that team, everyone else registers a business.
     */
    private function newcomer(Request $request, ManageTeam $team, string $googleId, string $email, string $name, mixed $origin): RedirectResponse
    {
        $invitation = $team->pendingFor($email);
        if ($invitation === null && $origin === 'undangan' && is_int($request->session()->get('team_invitation_id'))) {
            return redirect()->route('team-invitation.show')
                ->withErrors(['email' => 'Akun Google '.$email.' bukan email yang diundang. Pilih akun Google dengan email undangan.']);
        }

        PendingGoogleRegistration::put($request, $googleId, $email, $name);
        if ($invitation !== null) {
            $request->session()->put('team_invitation_id', (int) $invitation->id);

            return redirect()->route('team-invitation.show');
        }

        return redirect()->route('auth.google.complete');
    }

    /**
     * A signed-in member comes back from Google to prove it is them (BQ-205). Without an open request nothing happens.
     */
    private function confirmMember(Request $request, User $user): RedirectResponse
    {
        if (! GoogleConfirmation::pullRequest($request, $user)) {
            return $this->home($user);
        }
        $settings = redirect()->to(OwnerSignInMethodController::settingsUrl());

        try {
            $googleId = (string) Socialite::driver('google')->user()->getId();
        } catch (Throwable $exception) {
            Log::warning('Google confirmation failed.', ['exception' => $exception::class]);

            return $settings->with('error', 'Konfirmasi dengan Google gagal. Coba lagi, atau pakai link ke email.');
        }

        if ($googleId === '' || ! hash_equals((string) $user->google_id, $googleId)) {
            return $settings->with('error', 'Akun Google itu bukan yang terhubung ke akun ini. Pilih akun Google yang biasa Anda pakai masuk.');
        }
        GoogleConfirmation::confirm($request, $user);

        return $settings->with('sukses', 'Akun Google cocok. Sekarang buat kata sandi Anda.');
    }

    public function complete(Request $request): View|RedirectResponse
    {
        $pending = PendingGoogleRegistration::get($request);

        if ($pending === null) {
            return $this->failed();
        }

        // The name and email of this account come from Google; an early access sign-up only fills the business.
        $signup = $request->session()->get(EarlyAccessController::PREFILL_KEY);
        $hasEarlyAccess = $signup !== null && StartAccountPlan::hasEarlyAccess($signup['email']);

        return view('auth.register', [
            'googleProfile' => $pending,
            'prefill' => $signup === null ? [] : [
                'nama_bisnis' => $signup['business_name'],
                'jenis_bisnis' => $signup['business_type'],
                'nomorhp' => $signup['whatsapp_number'],
            ],
            'earlyAccessEmail' => $hasEarlyAccess ? $signup['email'] : null,
            'earlyAccessIsForOtherEmail' => $hasEarlyAccess && mb_strtolower($signup['email']) !== mb_strtolower(trim($pending['email'])),
            'trialDays' => CreateTrialSubscription::DAYS,
        ]);
    }

    public function store(CompleteGoogleRegistrationRequest $request, RegisterOwnerWithGoogle $registerOwnerWithGoogle): RedirectResponse
    {
        $pending = PendingGoogleRegistration::get($request);

        if ($pending === null) {
            return $this->failed();
        }

        try {
            ['user' => $user, 'tenant' => $tenant] = $registerOwnerWithGoogle->execute($pending, $request->validated());
        } catch (GoogleSignInRejected) {
            return $this->failed();
        }

        PendingGoogleRegistration::forget($request);
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget(EarlyAccessController::PREFILL_KEY);
        $request->session()->put('current_tenant_id', $tenant->id);

        return redirect()->route('owner.dashboard');
    }

    private function home(User $user): RedirectResponse
    {
        return match (true) {
            $user->isAdmin() => redirect()->route('admin.dashboard'),
            $user->isOwner() => redirect()->route('owner.dashboard'),
            default => redirect('/'),
        };
    }

    private function failed(): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => self::FAILED_MESSAGE]);
    }
}
