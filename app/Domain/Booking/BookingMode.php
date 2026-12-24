<?php

declare(strict_types=1);

namespace App\Domain\Booking;

/**
 * How the owner sells one slot of a service (BQ-194). A service without a mode is older than the choice and takes
 * more than one participant; it works as shared until the owner chooses, and is never converted automatically.
 */
enum BookingMode: string
{
    /** One party rents the whole slot for one price. */
    case Private = 'private';

    /** Each participant takes one seat and pays the price. */
    case Shared = 'shared';

    /** The mode of a new service; a caller that sends none is read by its capacity. */
    public static function forNew(?string $sent, ?int $capacity): self
    {
        return self::tryFrom((string) $sent) ?? ((int) $capacity > 1 ? self::Shared : self::Private);
    }

    /** The mode after an edit. Without a sent mode the stored one stays, unless the sent capacity contradicts it. */
    public static function forUpdate(?string $sent, ?self $stored, ?int $sentCapacity, bool $hasStaff): ?self
    {
        $chosen = self::tryFrom((string) $sent);
        if ($chosen !== null || $sentCapacity === null) {
            return $chosen ?? $stored;
        }

        return match (true) {
            $stored === null && $sentCapacity <= 1 => self::Private,
            $stored === self::Private && $sentCapacity > 1 && ! $hasStaff => self::Shared,
            default => $stored,
        };
    }

    /** The capacity to store: a private slot holds one booking, or one per staff member who works in parallel. */
    public static function capacityFor(?self $mode, ?int $capacity, bool $hasStaff): int
    {
        return $mode === self::Private && ! $hasStaff ? 1 : max(1, (int) $capacity);
    }

    /** The most participants one booking may have. */
    public static function participantLimit(?self $mode, ?int $capacity): int
    {
        return $mode === self::Private ? 1 : max(1, (int) $capacity);
    }

    /** Whether the owner still has to choose how an older service is sold. */
    public static function needsChoice(?self $mode, ?int $capacity): bool
    {
        return $mode === null && (int) $capacity > 1;
    }
}
