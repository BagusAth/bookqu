<?php

namespace App\Support;

/**
 * The first letters of the first two words of a name. Brackets and other signs do not count: "Rani (Studio)" is "RS".
 */
final class Initials
{
    public static function of(?string $name): string
    {
        preg_match_all('/[\p{L}\p{N}][^\s]*/u', (string) $name, $words);

        return mb_strtoupper(implode('', array_map(fn (string $word): string => mb_substr($word, 0, 1), array_slice($words[0], 0, 2))));
    }
}
