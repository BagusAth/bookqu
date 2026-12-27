<?php

declare(strict_types=1);

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

/**
 * Mails the FR-AUTH-007 link to the signed-in member's own address: for a forgotten password, and as the other way
 * to a first password for an account made through Google (D-029, D-038). The member stays signed in.
 */
class OwnerPasswordSetupController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_if($user === null, 403);

        $status = Password::sendResetLink(['email' => $user->email]);
        $settings = redirect()->to(OwnerSignInMethodController::settingsUrl());

        return $status === Password::RESET_LINK_SENT
            ? $settings->with('sukses', 'Link sudah dikirim ke '.$user->email.'. Setelah kata sandi dibuat lewat link itu, masuk lagi.')
            : $settings->with('pesan', 'Link baru saja dikirim, jadi belum dikirim ulang. Periksa folder spam, atau coba lagi dalam 1 menit.');
    }
}
