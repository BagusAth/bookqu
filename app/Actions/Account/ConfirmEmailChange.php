<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Actions\Auth\EndUserSessions;
use App\Models\User;
use App\Notifications\AccountEmailChangedNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Makes the confirmed new address the account's email (BQ-206): verified at once, password links to the old address
 * stop working and every other session ends. The caller has checked the signed link.
 */
final class ConfirmEmailChange
{
    public function __construct(private EndUserSessions $endUserSessions) {}

    /** @return bool false when the request was replaced or cancelled, or the address belongs to another account by now */
    public function execute(User $user, string $hash, string $currentSessionId): bool
    {
        try {
            $previousEmail = DB::transaction(function () use ($user, $hash, $currentSessionId): ?string {
                $locked = User::query()->lockForUpdate()->findOrFail($user->id);
                $newEmail = (string) $locked->pending_email;
                if ($newEmail === '' || ! hash_equals(sha1($newEmail), $hash) || User::query()->where('email', $newEmail)->whereKeyNot($locked->id)->exists()) {
                    return null;
                }

                $previousEmail = (string) $locked->email;
                $locked->forceFill(['email' => $newEmail, 'pending_email' => null, 'email_verified_at' => now()])->setRememberToken(Str::random(60));
                $locked->save();
                DB::table((string) config('auth.passwords.users.table'))->where('email', $previousEmail)->delete();
                $this->endUserSessions->execute($locked, $currentSessionId);

                return $previousEmail;
            });
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        if ($previousEmail === null) {
            return false;
        }

        try {
            Notification::route('mail', $previousEmail)
                ->notify(new AccountEmailChangedNotification(UpdateOwnerAccount::maskEmail((string) $user->refresh()->email)));
        } catch (Throwable $exception) {
            Log::warning('ConfirmEmailChange: notification failed', ['user_id' => $user->id, 'exception' => $exception::class]);
        }

        return true;
    }
}
