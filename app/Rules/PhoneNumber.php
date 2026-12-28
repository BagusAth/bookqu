<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The one rule for a WhatsApp or phone number that is saved (FR-BOOKING-004, BQ-191):
 * 10 to 15 digits, optionally "+" first and single spaces or dashes between digits. The columns hold
 * 20 characters. Numbers saved before this rule are checked only when their form is saved again.
 */
final class PhoneNumber implements ValidationRule
{
    public const MAX_LENGTH = 20;

    public const MESSAGE = 'Nomor WhatsApp / HP harus berisi 10–15 digit angka (boleh diawali +62).';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || strlen($value) > self::MAX_LENGTH || preg_match('/^\+?(?:\d[\s\-]?){9,14}\d$/D', $value) !== 1) {
            $fail(self::MESSAGE);
        }
    }

    /**
     * An Indonesian number as it is stored for an account or a business: `0812…`, without separators.
     * Anything that is not such a number, such as text or a foreign "+65…", stays as typed for the rule to judge.
     */
    public static function local(string $phone): string
    {
        $digits = (string) preg_replace('/[\s\-().]+/', '', $phone);
        if (preg_match('/^(?:\+?62)?(\d*)$/D', $digits, $match) !== 1) {
            return trim($phone);
        }

        $number = ltrim($match[1], '0');

        return $number === '' ? '' : '0'.$number;
    }

    /**
     * The number of a customer as it is stored: `local()` for a number that starts like an Indonesian one
     * (0, 62 or 8). Any other number, such as a foreign one, stays as typed.
     */
    public static function stored(?string $phone): ?string
    {
        if ($phone === null || preg_match('/^[\s(]*(?:\+?\s*62|0|8)/', $phone) !== 1) {
            return $phone === null ? null : trim($phone);
        }

        return self::local($phone) ?: trim($phone);
    }

    /**
     * The digits to look for when someone searches a phone number, however it is typed: "+62 812-3456" and
     * "0812 3456" both give "8123456". Null for a text that is not a number of at least four digits.
     */
    public static function searchKey(string $text): ?string
    {
        if (preg_match('/^[+\d\s\-().]+$/D', trim($text)) !== 1) {
            return null;
        }
        $key = (string) preg_replace('/^(?:62|0)+/', '', (string) preg_replace('/\D+/', '', $text));

        return strlen($key) >= 4 ? $key : null;
    }
}
