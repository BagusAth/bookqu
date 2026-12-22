<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Cached catalog rows of the public booking page. Slots and availability are never cached: they depend on the
 * clock and on holds that expire by themselves (ADR-0005 decision 8, BQ-075).
 */
final class ServiceCache
{
    public static function listKey(int $tenantId): string
    {
        return "tenant:{$tenantId}:services:active";
    }

    public static function serviceKey(int $tenantId, int $serviceId): string
    {
        return "tenant:{$tenantId}:service:{$serviceId}";
    }

    public static function forget(int $tenantId, ?int $serviceId = null): void
    {
        Cache::forget(self::listKey($tenantId));
        if ($serviceId !== null) {
            Cache::forget(self::serviceKey($tenantId, $serviceId));
        }
    }
}
