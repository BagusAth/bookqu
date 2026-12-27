<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Actions\Auth\EndUserSessions;
use App\Actions\Auth\NotifyAccountSecurity;
use App\Models\User;
use App\Notifications\AccountEmailChangedNotification;
use App\Notifications\AccountSecurityNotification;
use App\Notifications\ConfirmNewEmailNotification;
use App\Support\AccountMailLinks;
use App\Support\TenantActor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

class UpdateOwnerAccount
{
    public function __construct(private NotifyAccountSecurity $notifySecurity, private AccountMailLinks $links) {}

    /**
     * Update user credentials and profile details.
     *
     * The account form verifies the current password for profile and credential changes
     * (BQ-098, AC-SET-03). A new email waits in `pending_email` until its owner confirms it through the mailed
     * link (ConfirmEmailChange, BQ-206); until then the present one stays. Both addresses are told. A new
     * password ends every other session of the user.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data, ?string $currentSessionId = null): User
    {
        $emailChanged = strcasecmp(trim((string) $data['email']), trim((string) $user->email)) !== 0;
        $passwordChanged = ! empty($data['password']);

        $user->namalengkap = $data['namalengkap'];
        $user->nomorhp = $data['nomorhp'];

        if ($emailChanged) {
            $user->pending_email = $data['email'];
        }

        if ($passwordChanged) {
            $user->password = Hash::make($data['password']);
            $user->setRememberToken(Str::random(60));
        }

        DB::transaction(function () use ($user, $passwordChanged, $currentSessionId): void {
            $user->save();

            if ($passwordChanged) {
                app(EndUserSessions::class)->execute($user, $currentSessionId);
            }
        });

        if ($user->wasChanged()) {
            app(TenantActor::class)->recordAccountChange($user->id);
        }

        if ($emailChanged) {
            $this->notifyEmailChange($user);
        }

        if ($passwordChanged) {
            $this->notifySecurity->execute($user, AccountSecurityNotification::PASSWORD_CHANGED);
        }

        return $user;
    }

    private function notifyEmailChange(User $user): void
    {
        try {
            $newEmail = (string) $user->pending_email;
            Notification::route('mail', $newEmail)
                ->notify(new ConfirmNewEmailNotification($this->links->signed('account.email.confirm', $user, $newEmail)));
            Notification::route('mail', (string) $user->email)
                ->notify(new AccountEmailChangedNotification(self::maskEmail($newEmail), requested: true));
        } catch (Throwable $exception) {
            Log::warning('UpdateOwnerAccount: email change notification failed', [
                'user_id' => $user->id,
                'exception' => $exception::class,
            ]);
        }
    }

    public static function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 1).'***@'.$domain;
    }
}
