<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\Booking;
use App\Support\TenantContext;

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
}
