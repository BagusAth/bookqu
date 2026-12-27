<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use Illuminate\Http\Request;

/**
 * Remembers a lookup while one page is being built, because the shell, the policies and the page itself ask for the
 * same rows (BQ-199). Only a routed GET request remembers: writes, commands and queued jobs always read again, so a
 * changed role or plan counts at once. `close()` runs when the response is ready.
 */
final class RequestMemo
{
    private const CLOSED = 'memo-closed';

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $read
     * @return TValue
     */
    public static function remember(string $key, Closure $read): mixed
    {
        $request = request();
        if ($request->route() === null || ! $request->isMethodSafe() || $request->attributes->has(self::CLOSED)) {
            return $read();
        }

        $key = 'memo:'.$key;
        if (! $request->attributes->has($key)) {
            $request->attributes->set($key, $read());
        }

        return $request->attributes->get($key);
    }

    public static function close(Request $request): void
    {
        $request->attributes->set(self::CLOSED, true);
    }
}
