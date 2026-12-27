<?php

declare(strict_types=1);

namespace App\Domain\Booking;

/**
 * How much of a schedule one visitor can hold through the storefront (FR-BOOKING-026). Anyone can start
 * a checkout, so without these limits one visitor could keep every session of a business.
 */
final class CheckoutLimits
{
    /** Sessions in one checkout, the same number a walk-in accepts. */
    public const MAX_SESSIONS = 24;

    /** Unpaid orders one phone number can hold at the same time at one business. */
    public const MAX_UNPAID_ORDERS = 3;

    /** Sessions one internet address can book in an hour at one business. */
    public const MAX_SESSIONS_PER_HOUR = 48;

    public static function tooManySessions(): string
    {
        return 'Satu reservasi paling banyak '.self::MAX_SESSIONS.' sesi. Kurangi pilihan sesinya.';
    }

    public static function tooManyUnpaidOrders(): string
    {
        return 'Nomor ini masih punya '.self::MAX_UNPAID_ORDERS.' pesanan yang belum dibayar. Bayar atau batalkan salah satunya dulu.';
    }

    /** One number however it is written: "0812-3456", "+62 812 3456" and "812 3456" are the same. */
    public static function samePhoneKey(string $phone): string
    {
        return (string) preg_replace('/^(?:62|0)+/', '', (string) preg_replace('/\D+/', '', $phone));
    }
}
