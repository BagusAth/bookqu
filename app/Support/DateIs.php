<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Closure;
use DateTimeInterface;

/**
 * Date conditions for `where()` and `orWhere()` that can use an index. `whereDate()` wraps the column in a
 * function, so the database reads every row of the business (BQ-199). Ranges of whole days also match both the
 * DATE columns of MySQL and MariaDB and the date-times SQLite stores. An unreadable date matches nothing.
 */
final class DateIs
{
    public static function on(string $column, DateTimeInterface|string $date): Closure
    {
        return self::between($column, $date, $date);
    }

    public static function between(string $column, DateTimeInterface|string $first, DateTimeInterface|string $last): Closure
    {
        return self::condition(fn ($query) => $query->where($column, '>=', self::day($first))->where($column, '<', self::day($last, 1)));
    }

    public static function from(string $column, DateTimeInterface|string $date): Closure
    {
        return self::condition(fn ($query) => $query->where($column, '>=', self::day($date)));
    }

    public static function until(string $column, DateTimeInterface|string $date): Closure
    {
        return self::condition(fn ($query) => $query->where($column, '<', self::day($date, 1)));
    }

    public static function after(string $column, DateTimeInterface|string $date): Closure
    {
        return self::condition(fn ($query) => $query->where($column, '>=', self::day($date, 1)));
    }

    public static function before(string $column, DateTimeInterface|string $date): Closure
    {
        return self::condition(fn ($query) => $query->where($column, '<', self::day($date)));
    }

    private static function condition(Closure $where): Closure
    {
        return function ($query) use ($where): void {
            try {
                $where($query);
            } catch (InvalidFormatException) {
                $query->whereRaw('1 = 0');
            }
        };
    }

    private static function day(DateTimeInterface|string $date, int $daysLater = 0): string
    {
        return CarbonImmutable::parse($date)->addDays($daysLater)->toDateString();
    }
}
