<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Models\AdditionalItem;
use Illuminate\Database\Eloquent\Builder;

/**
 * How much of an add-on is left, in words the owner acts on. The one place that says when stock is running low.
 */
final class AddOnStock
{
    /** This many or fewer left is "Hampir habis". */
    public const int LOW = 3;

    public const string OUT_OF_STOCK = 'habis';

    public const string RUNNING_LOW = 'hampir';

    public const string ENOUGH = 'cukup';

    public const string UNLIMITED = 'tanpa-batas';

    public static function level(bool $isUnlimited, ?int $stock): string
    {
        return match (true) {
            $isUnlimited => self::UNLIMITED,
            (int) $stock <= 0 => self::OUT_OF_STOCK,
            $stock <= self::LOW => self::RUNNING_LOW,
            default => self::ENOUGH,
        };
    }

    /**
     * Only the add-ons that are sold out or running low.
     *
     * @param  Builder<AdditionalItem>  $query
     * @return Builder<AdditionalItem>
     */
    public static function filter(Builder $query, string $level): Builder
    {
        return match ($level) {
            self::OUT_OF_STOCK => $query->where('is_unlimited', false)->where(fn (Builder $empty) => $empty->whereNull('stock')->orWhere('stock', '<=', 0)),
            self::RUNNING_LOW => $query->where('is_unlimited', false)->whereBetween('stock', [1, self::LOW]),
            default => $query,
        };
    }
}
