<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Account\ConfirmEmailChange;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Owner\OwnerSignInMethodController;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The second half of an email change (BQ-206): the account's own member opens the link mailed to the new address.
 */
class AccountEmailController extends Controller
{
    public function confirm(Request $request, ConfirmEmailChange $confirmEmailChange, string $id, string $hash): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && (string) $user->id === $id, 403, 'Link ini milik akun lain. Keluar dulu, lalu masuk dengan akun yang emailnya diganti.');

        $changed = $confirmEmailChange->execute($user, $hash, $request->session()->getId());
        if ($changed) {
            $request->session()->regenerate();
        }
        $target = $user->isOwner() ? redirect()->to(OwnerSignInMethodController::settingsUrl('')) : redirect('/');

        return $changed
            ? $target->with('sukses', 'Email akun diganti. Mulai sekarang pakai email baru untuk masuk.')
            : $target->with('error', 'Email belum diganti: link sudah tidak berlaku atau email itu sudah dipakai akun lain.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->user()?->forceFill(['pending_email' => null])->save();

        return redirect()->to(OwnerSignInMethodController::settingsUrl(''))->with('sukses', 'Permintaan ganti email dibatalkan.');
    }
}
