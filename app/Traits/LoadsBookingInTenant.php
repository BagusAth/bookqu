<?php

declare(strict_types=1);

namespace App\Traits;

use App\Actions\Booking\GetBookingTimeRanges;
use App\Actions\Customer\GetCustomerTicket;
use App\Actions\CustomerAccess\CustomerAccessLinks;
use App\Models\Booking;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Collection;

/**
 * For notifications built on the queue, where no tenant is set: relations that travel with the
 * booking are restored outside its tenant and come back empty (INV-TEN-01), so the booking is
 * queued without relations and its records are read inside its own tenant.
 */
trait LoadsBookingInTenant
{
    private function bookingWithRecords(): Booking
    {
        return app(TenantContext::class)->run(
            (int) $this->booking->idtenant,
            fn (): Booking => $this->booking->loadMissing(['layanan', 'tenant', 'payment']),
        );
    }

    /**
     * What the owner reads about the visit in a mail: every session of the payment as one stretch of time.
     *
     * @return array{service: string, date: string, year: string, fullDate: string, time: string, start: string, end: ?string, ...}
     */
    private function visit(Booking $booking): array
    {
        return app(TenantContext::class)->run((int) $booking->idtenant, function () use ($booking): array {
            $group = Collection::make($booking->paymentGroup()->all())->load(['layanan', 'staff', 'schedule']);
            $bookings = $group->isEmpty() ? [$booking] : $group;

            return app(GetCustomerTicket::class)->execute($bookings, app(GetBookingTimeRanges::class)->execute($bookings));
        });
    }

    private function ownerUrl(Booking $booking): string
    {
        return app(CustomerAccessLinks::class)->canonical('/owner/bookings?katakunci='.urlencode($booking->booking_code ?? $booking->namapelanggan));
    }
}
