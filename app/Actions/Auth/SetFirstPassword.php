<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use App\Notifications\AccountSecurityNotification;
use App\Support\TenantActor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The first password of an account made through Google (FR-AUTH-009, D-038). The Google account stays linked and this
 * session stays signed in; the caller has checked that the member just confirmed with Google.
 */
final class SetFirstPassword
{
    public function __construct(private EndUserSessions $endUserSessions, private NotifyAccountSecurity $notifySecurity) {}

    public function execute(User $user, string $password, string $currentSessionId): void
    {
        DB::transaction(function () use ($user, $password, $currentSessionId): void {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($locked->hasPassword()) {
                throw ValidationException::withMessages(['new_password' => 'Akun ini sudah punya kata sandi.']);
            }
            $locked->forceFill(['password' => Hash::make($password)])->setRememberToken(Str::random(60));
            $locked->save();
            $this->endUserSessions->execute($locked, $currentSessionId);
        });

        app(TenantActor::class)->recordAccountChange($user->id);
        $this->notifySecurity->execute($user, AccountSecurityNotification::PASSWORD_SET);
    }
}
