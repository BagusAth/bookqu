<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Auth\ConfirmAdminTwoFactor;
use App\Actions\Auth\DisableAdminTwoFactor;
use App\Actions\Auth\PrepareAdminTwoFactorSetup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DisableTwoFactorRequest;
use App\Http\Requests\Auth\StartTwoFactorRequest;
use App\Http\Requests\Auth\TwoFactorCodeRequest;
use App\Models\User;
use App\Support\AdminTwoFactorSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

/**
 * A signed-in admin turns two-step verification on or off (BQ-193, D-031 amended).
 */
final class AdminTwoFactorController extends Controller
{
    public function start(StartTwoFactorRequest $request, PrepareAdminTwoFactorSetup $prepare): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->hasTwoFactorEnabled()) {
            $prepare->execute($user);
            AdminTwoFactorSession::startSetup($request, $user);
        }

        return redirect()->route('admin.security');
    }

    public function confirm(TwoFactorCodeRequest $request, ConfirmAdminTwoFactor $confirm): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! AdminTwoFactorSession::settingUp($request, $user)) {
            return redirect()->route('admin.security')
                ->withErrors(['code' => 'Waktu pengaturan sudah habis. Mulai lagi dari tombol Aktifkan.']);
        }

        $codes = $confirm->execute($user, $request->code());
        AdminTwoFactorSession::finishSetup($request, $user);

        return redirect()->route('admin.security')
            ->with(AdminTwoFactorSession::RECOVERY_CODES, $codes)
            ->with('sukses', 'Verifikasi dua langkah aktif. Simpan kode cadangan di bawah ini.');
    }

    public function destroy(DisableTwoFactorRequest $request, DisableAdminTwoFactor $disable): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        try {
            $disable->execute($user, $request->code());
        } catch (ValidationException $exception) {
            throw $exception->errorBag(DisableTwoFactorRequest::ERROR_BAG);
        }
        AdminTwoFactorSession::forget($request);

        return redirect()->route('admin.security')
            ->with('sukses', 'Verifikasi dua langkah dinonaktifkan. Akun ini sekarang hanya dilindungi kata sandi.');
    }
}
