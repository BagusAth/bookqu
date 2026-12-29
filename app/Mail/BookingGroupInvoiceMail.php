<?php

declare(strict_types=1);

namespace App\Mail;

use App\Actions\Customer\GetCustomerEmailData;
use App\Models\Booking;
use App\Models\Payment;
use App\Support\Letter;
use Illuminate\Support\Collection;

/** Confirmation of everything one payment paid for. */
class BookingGroupInvoiceMail extends CustomerMail
{
    /**
     * @param  Collection<int, Booking>  $bookings
     */
    public function __construct(public Payment $payment, public Collection $bookings, public string $manageUrl) {}

    protected function letter(): Letter
    {
        return BookingConfirmedMail::confirmation(app(GetCustomerEmailData::class)->execute($this->bookings, $this->manageUrl, $this->payment));
    }
}
