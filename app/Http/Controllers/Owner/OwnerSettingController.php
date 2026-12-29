<?php

declare(strict_types=1);

namespace App\Http\Controllers\Owner;

use App\Actions\Account\DeleteOwnerAccount;
use App\Actions\Account\UpdateOwnerAccount;
use App\Actions\Owner\GetOwnerSettings;
use App\Actions\Tenant\CreateInitialProfile;
use App\Actions\Tenant\UpdateBusinessProfile;
use App\Domain\Subscription\EntitlementRules;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\DeleteOwnerAccountRequest;
use App\Http\Requests\Account\UpdateOwnerAccountRequest;
use App\Http\Requests\Tenant\StoreInitialProfileRequest;
use App\Http\Requests\Tenant\UpdateBusinessProfileRequest;
use App\Models\Tenant;
use App\Support\GoogleConfirmation;
use App\Support\OneTimeCredential;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OwnerSettingController extends Controller
{
    use ResolvesOwnerTenant;

    /**
     * Halaman pengaturan bisnis.
     */
    public function index(Request $request, GetOwnerSettings $settings, OneTimeCredential $once): View|Response
    {
        $tenant = $this->resolveTenant() ?? new Tenant;
        $data = $settings->execute(
            $tenant,
            $request->user(),
            is_string($request->query('tab')) ? $request->query('tab') : '',
        ) + ['googleConfirmed' => GoogleConfirmation::isConfirmed($request)];
        $credential = $data['tab'] === 'api' && $data['apiAllowed'] ? $once->take($request->session(), $tenant) : null;
        if ($credential === null) {
            return view('owner.settings', $data);
        }

        // A new API key or webhook secret, shown this once and never kept by the browser.
        return response()->view('owner.settings', $data + $credential)
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function legacyBusiness(Request $request): RedirectResponse
    {
        return redirect()->route('owner.settings', $request->query(), 301);
    }

    /**
     * Simpan profil bisnis untuk owner baru.
     */
    public function storeProfile(StoreInitialProfileRequest $request, CreateInitialProfile $createInitialProfile): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(403, 'User tidak ditemukan.');
        }

        $tenant = $this->resolveTenant();
        $tenant = $createInitialProfile->execute($user, $request->validated(), $tenant);

        session()->put('current_tenant_id', $tenant->id);

        return redirect()->route('owner.dashboard')->with('sukses', EntitlementRules::hasPaidPlan($tenant->subscription)
            ? 'Profil bisnis dibuat. Anda mendapat Premium gratis 30 hari.'
            : 'Profil bisnis dibuat.');
    }

    public function updateBusinessProfile(UpdateBusinessProfileRequest $request, UpdateBusinessProfile $updateBusinessProfile): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(403, 'User tidak ditemukan.');
        }

        $tenant = $this->resolveTenant();
        $tenant = $updateBusinessProfile->execute(
            $user,
            $tenant,
            $request->validated(),
            $request->file('logo')
        );

        session()->put('current_tenant_id', $tenant->id);

        return redirect()->route('owner.settings')->with('sukses', 'Profil bisnis diperbarui.');
    }

    public function updateAccount(UpdateOwnerAccountRequest $request, UpdateOwnerAccount $updateOwnerAccount): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(403, 'User tidak ditemukan.');
        }

        $emailChanged = strcasecmp(trim((string) $request->validated('email')), trim((string) $user->email)) !== 0;
        $updateOwnerAccount->execute($user, $request->validated(), $request->session()->getId());

        if ($request->filled('password')) {
            $request->session()->regenerate();
        }

        return redirect()->route('owner.settings', ['tab' => 'account'])->with('sukses', $emailChanged
            ? 'Akun disimpan. Buka link di email baru Anda untuk mengganti email.'
            : 'Akun diperbarui.');
    }

    /**
     * Hapus akun dan seluruh data bisnis owner secara permanen setelah konfirmasi.
     */
    public function deleteAccount(DeleteOwnerAccountRequest $request, DeleteOwnerAccount $deleteOwnerAccount): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(403, 'User tidak ditemukan.');
        }

        $tenant = $this->resolveTenant();

        $deleteOwnerAccount->execute(
            $user,
            $tenant,
            (string) $request->input('confirm_account', '')
        );

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('sukses', 'Akun dan bisnis Anda telah dihapus secara permanen.');
    }
}
