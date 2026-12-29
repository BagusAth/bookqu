<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Crypt;

/**
 * Carries a new API key or webhook secret over the redirect to the page that shows it, so a reload never creates a second
 * one. It waits encrypted in the session of the owner who made it and is gone once the page has read it.
 */
final class OneTimeCredential
{
    private const KEY = 'owner_api_credential';

    public function keep(Session $session, Tenant $tenant, string $label, #[\SensitiveParameter] string $credential): void
    {
        $session->put(self::KEY, ['tenant' => (int) $tenant->id, 'label' => $label, 'value' => Crypt::encryptString($credential)]);
    }

    /** @return array{label: string, credential: string}|null */
    public function take(Session $session, Tenant $tenant): ?array
    {
        $kept = $session->pull(self::KEY);
        if (! is_array($kept) || ($kept['tenant'] ?? null) !== (int) $tenant->id) {
            return null;
        }

        try {
            return ['label' => (string) $kept['label'], 'credential' => Crypt::decryptString((string) $kept['value'])];
        } catch (DecryptException) {
            return null;
        }
    }
}
