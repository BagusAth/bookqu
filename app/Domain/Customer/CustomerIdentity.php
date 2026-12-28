<?php

declare(strict_types=1);

namespace App\Domain\Customer;

use App\Models\Booking;
use App\Rules\PhoneNumber;

/**
 * The one customer identity of a business (owner-portal.md §8.5 AC-PLG-01): a booking belongs
 * to the customer keyed by its normalized email, else its phone number written as `0812…`, else the booking itself. The key is
 * `customers.identity`; CustomerDirectory keeps that table (ADR-0026).
 */
final class CustomerIdentity
{
    public static function normalize(string $identifier): string
    {
        return mb_strtolower((string) PhoneNumber::stored($identifier));
    }

    public static function forBooking(Booking $booking): string
    {
        $email = trim((string) $booking->email);
        $phone = trim((string) $booking->nomorhp);

        return self::normalize($email !== '' ? $email : ($phone !== '' ? $phone : 'guest-'.$booking->id));
    }
}
