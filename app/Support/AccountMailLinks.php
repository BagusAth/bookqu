<?php

declare(strict_types=1);

namespace App\Support;

use App\Actions\CustomerAccess\CustomerAccessLinks;
use Illuminate\Support\Facades\URL;

/**
 * Signed links that prove a mailbox. They are mailed from a web request, so they are built and signed on the
 * APP_URL origin they are opened at, never on the request's Host header (BQ-173).
 */
final class AccountMailLinks
{
    public function __construct(private CustomerAccessLinks $links) {}

    public function signed(string $route, object $user, string $email): string
    {
        URL::forceRootUrl($this->links->canonical(''));

        try {
            return URL::temporarySignedRoute($route, now()->addMinutes((int) config('auth.verification.expire', 60)), [
                'id' => $user->getKey(),
                'hash' => sha1($email),
            ]);
        } finally {
            URL::forceRootUrl(null);
        }
    }
}
