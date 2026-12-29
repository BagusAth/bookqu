<?php

declare(strict_types=1);

namespace App\Support;

/** A customer's name for a narrow place: "Fitri Handayani" as "Fitri H.", "PT Karya Nusantara" as "PT Karya". */
final class ShortName
{
    public static function of(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (! isset($words[1])) {
            return trim($name);
        }

        return in_array(mb_strtoupper(rtrim($words[0], '.')), ['PT', 'CV', 'UD', 'PD', 'TK', 'SD'], true)
            ? $words[0].' '.$words[1]
            : $words[0].' '.mb_substr($words[1], 0, 1).'.';
    }
}
