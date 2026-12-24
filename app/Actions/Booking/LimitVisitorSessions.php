<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Domain\Booking\CheckoutLimits;
use App\Models\Tenant;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Counts the sessions one internet address booked at one business in the last hour (FR-BOOKING-026).
 * Sessions are counted, not requests: a few large checkouts hold as much as many small ones.
 */
final class LimitVisitorSessions
{
    /** The reason to refuse, or null when the sessions still fit. */
    public function refusal(Tenant $tenant, ?string $ip, int $sessions): ?string
    {
        $key = $this->key($tenant, $ip);
        if (RateLimiter::attempts($key) + $sessions <= CheckoutLimits::MAX_SESSIONS_PER_HOUR) {
            return null;
        }

        return 'Terlalu banyak sesi dipesan dari jaringan ini. Coba lagi dalam '
            .max(1, (int) ceil(RateLimiter::availableIn($key) / 60)).' menit atau hubungi bisnis.';
    }

    public function record(Tenant $tenant, ?string $ip, int $sessions): void
    {
        RateLimiter::increment($this->key($tenant, $ip), 3600, $sessions);
    }

    private function key(Tenant $tenant, ?string $ip): string
    {
        return 'checkout-sessions:'.$tenant->id.':'.$ip;
    }
}
