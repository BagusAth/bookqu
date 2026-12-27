<?php

declare(strict_types=1);

namespace App\Domain\Customer;

use App\Models\Booking;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the customer rows in step with the bookings (ADR-0026). Called by the Booking model, so checkout,
 * walk-ins and weekly bookings need no extra code. The customer shows the name and contact details of the
 * newest booking; the booking keeps what was filled in at the time.
 */
final class CustomerDirectory
{
    /** Before a booking is saved: one known by email or phone gets its customer right away. */
    public static function assign(Booking $booking): void
    {
        if (filled($booking->idtenant) && (trim((string) $booking->email) !== '' || trim((string) $booking->nomorhp) !== '')) {
            $booking->setAttribute('idcustomer', self::customerId($booking, isNewest: true));
        }
    }

    /** After a booking is saved: one without contact details is a customer of its own, named after its number. */
    public static function link(Booking $booking): void
    {
        $customerId = self::customerId($booking, isNewest: false);
        $isNewest = ! DB::table('bookings')->where('idcustomer', $customerId)->where('id', '>', $booking->id)->exists();
        if ($isNewest) {
            DB::table('customers')->where('id', $customerId)->update(self::contact($booking) + ['updated_at' => now()]);
        }

        DB::table('bookings')->where('id', $booking->id)->update(['idcustomer' => $customerId]);
        $booking->setAttribute('idcustomer', $customerId)->syncOriginalAttribute('idcustomer');
    }

    /** The unique key keeps one row when a customer is saved twice at once; the locking read sees that row. */
    private static function customerId(Booking $booking, bool $isNewest): int
    {
        $key = ['idtenant' => (int) $booking->idtenant, 'identity' => CustomerIdentity::forBooking($booking)];
        $contact = self::contact($booking);
        DB::table('customers')->upsert([$key + $contact + ['created_at' => now(), 'updated_at' => now()]], ['idtenant', 'identity'],
            $isNewest ? [...array_keys($contact), 'updated_at'] : ['identity']);

        return (int) DB::table('customers')->where($key)->lockForUpdate()->value('id');
    }

    /** @return array{name: string, email: ?string, phone: ?string} */
    private static function contact(Booking $booking): array
    {
        return ['name' => (string) $booking->namapelanggan, 'email' => $booking->email ?: null, 'phone' => $booking->nomorhp ?: null];
    }
}
