<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use App\Notifications\AccountSecurityNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Mails the account's own address about a sign-in change. A failing mail never undoes the change.
 */
final class NotifyAccountSecurity
{
    public function execute(User $user, string $event): void
    {
        try {
            // To the address, not the user: team notification rules decide about business news, not about the account.
            Notification::route('mail', (string) $user->email)->notify(new AccountSecurityNotification($event));
        } catch (Throwable $exception) {
            Log::warning('Account security notification failed', ['user_id' => $user->id, 'event' => $event, 'exception' => $exception::class]);
        }
    }
}
