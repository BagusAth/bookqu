<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use App\Notifications\AccountSecurityNotification;
use App\Support\TenantActor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Removes the Google account from an account that can sign in with a password (D-038), and signs out every other
 * session, because one of them may have come in through that Google account.
 */
final class DisconnectGoogle
{
    public function __construct(private EndUserSessions $endUserSessions, private NotifyAccountSecurity $notifySecurity) {}

    public function execute(User $user, string $currentSessionId): void
    {
        DB::transaction(function () use ($user, $currentSessionId): void {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            if (! $locked->hasPassword() || $locked->google_id === null) {
                throw ValidationException::withMessages(['google' => 'Akun Google tidak bisa diputus. Buat kata sandi dulu supaya Anda tetap bisa masuk.']);
            }
            $locked->forceFill(['google_id' => null])->setRememberToken(Str::random(60));
            $locked->save();
            $this->endUserSessions->execute($locked, $currentSessionId);
        });

        app(TenantActor::class)->recordAccountChange($user->id);
        $this->notifySecurity->execute($user, AccountSecurityNotification::GOOGLE_DISCONNECTED);
    }
}
