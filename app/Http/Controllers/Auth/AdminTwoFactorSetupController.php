<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\BuildAdminTwoFactorQr;
use App\Actions\Auth\ConfirmAdminTwoFactor;
use App\Actions\Auth\PrepareAdminTwoFactorSetup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TwoFactorCodeRequest;
use App\Support\AdminTwoFactorSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * First admin sign-in after BQ-177: connect an authenticator app and receive recovery codes
 * (D-031 point 2). Only for a pending admin who has no confirmed authenticator.
 */
class AdminTwoFactorSetupController extends Controller
{
    public function create(Request $request, PrepareAdminTwoFactorSetup $prepare, BuildAdminTwoFactorQr $qr): View|RedirectResponse
    {
        $user = AdminTwoFactorSession::pendingUser($request);
        if ($user === null) {
            return AdminTwoFactorChallengeController::expired();
        }
        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.two-factor.challenge');
        }

        $secret = $prepare->execute($user);

        return view('auth.two-factor-setup', [
            'qrSvg' => $qr->svg($user, $secret),
            'secret' => trim(chunk_split($secret, 4, ' ')),
        ]);
    }

    public function store(TwoFactorCodeRequest $request, ConfirmAdminTwoFactor $confirm): RedirectResponse
    {
        $user = AdminTwoFactorSession::pendingUser($request);
        if ($user === null) {
            return AdminTwoFactorChallengeController::expired();
        }
        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.two-factor.challenge');
        }

        $codes = $confirm->execute($user, $request->code());
        AdminTwoFactorSession::complete($request, $user);

        return redirect()->route('admin.security')
            ->with(AdminTwoFactorSession::RECOVERY_CODES, $codes)
            ->with('sukses', 'Verifikasi dua langkah aktif. Simpan kode cadangan di bawah ini.');
    }
}
