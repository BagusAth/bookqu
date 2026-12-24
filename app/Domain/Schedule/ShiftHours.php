<?php

declare(strict_types=1);

namespace App\Domain\Schedule;

use Carbon\CarbonImmutable;

/**
 * The one reading of opening and closing times (BQ-194). Midnight as a closing time is stored as 24:00, which
 * sorts after every other time and parses in MySQL TIME, SQLite and Carbon. A closing time earlier than the
 * opening time is on the next day; equal times are not a shift.
 */
final class ShiftHours
{
    public const DAY_MINUTES = 1440;

    /** Validation pattern of a normalised closing time: 00:00–23:59 or 24:00. */
    public const CLOSING_PATTERN = '/^(?:(?:[01]\d|2[0-3]):[0-5]\d|24:00)$/D';

    /** "8.00", "0800" and "08:00:00" become "08:00"; anything else is returned as it is, for validation to refuse. */
    public static function time(string $time): string
    {
        return preg_match('/^(\d{1,2})[.:]?(\d{2})(?::\d{2})?$/D', trim($time), $parts) === 1
            ? str_pad($parts[1], 2, '0', STR_PAD_LEFT).':'.$parts[2] : trim($time);
    }

    /** A closing time as it is stored: 00:00 means midnight, 24:00, unless the shift also opens at 00:00. */
    public static function closing(string $closes, string $opens): string
    {
        $closes = self::time($closes);

        return $closes === '00:00' && self::time($opens) !== '00:00' ? '24:00' : $closes;
    }

    /**
     * Minutes since midnight of the opening day; the end is above 1440 when the shift ends on the next day.
     *
     * @return ?array{0: int, 1: int} null when both times are equal
     */
    public static function minutes(string $opens, string $closes): ?array
    {
        $start = self::minuteOfDay(self::time($opens));
        $end = self::minuteOfDay(self::closing($closes, $opens));
        if ($start === $end) {
            return null;
        }

        return [$start, $end > $start ? $end : $end + self::DAY_MINUTES];
    }

    /**
     * The shift that opens on a date.
     *
     * @return ?array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function on(string $date, string $opens, string $closes): ?array
    {
        $minutes = self::minutes($opens, $closes);
        $midnight = CarbonImmutable::parse($date, 'Asia/Jakarta')->startOfDay();

        return $minutes === null ? null : [$midnight->addMinutes($minutes[0]), $midnight->addMinutes($minutes[1])];
    }

    private static function minuteOfDay(string $time): int
    {
        return (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
    }
}
