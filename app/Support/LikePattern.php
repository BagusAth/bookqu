<?php

declare(strict_types=1);

namespace App\Support;

/** Typed text inside a LIKE search: `%` and `_` are looked for as they are, not as wildcards. */
final class LikePattern
{
    public static function contains(string $text): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $text).'%';
    }
}
