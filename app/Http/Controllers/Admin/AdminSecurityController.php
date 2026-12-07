<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Auth\RegenerateAdminRecoveryCodes;
use App\Domain\Auth\RecoveryCodes;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TwoFactorCodeRequest;
use App\Models\User;
use App\Support\AdminTwoFactorSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The admin's two-step verification: status, recovery codes left, new recovery codes (BQ-177).
 */
final class AdminSecurityController extends Controller
{
    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('admin.security', [
            'confirmedAt' => $user->two_factor_confirmed_at,
            'recoveryCodesLeft' => count($user->two_factor_recovery_codes ?? []),
            'recoveryCodesTotal' => RecoveryCodes::COUNT,
            'newRecoveryCodes' => $request->session()->get(AdminTwoFactorSession::RECOVERY_CODES, []),
        ]);
    }

    public function regenerateRecoveryCodes(TwoFactorCodeRequest $request, RegenerateAdminRecoveryCodes $regenerate): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $codes = $regenerate->execute($user, $request->code());

        return redirect()->route('admin.security')
            ->with(AdminTwoFactorSession::RECOVERY_CODES, $codes)
            ->with('sukses', 'Kode cadangan baru dibuat. Kode lama tidak berlaku lagi.');
    }
}
