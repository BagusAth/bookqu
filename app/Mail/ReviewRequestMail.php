<?php

declare(strict_types=1);

namespace App\Mail;

use App\Actions\Customer\GetCustomerEmailData;
use App\Models\Booking;
use App\Models\Payment;
use App\Support\Letter;
use Illuminate\Support\Collection;

/** The day after a completed session (D-047). */
class ReviewRequestMail extends CustomerMail
{
    /**
     * @param  Collection<int, Booking>  $bookings
     */
    public function __construct(public Collection $bookings, public string $manageUrl, public ?Payment $payment = null) {}

    protected function letter(): Letter
    {
        $data = app(GetCustomerEmailData::class)->execute($this->bookings, $this->manageUrl, $this->payment);

        return Letter::fromBusiness('Bagaimana '.$data['ticket']['service'].' kemarin?', $data['tenant'])
            ->preheader('Beri bintang untuk '.$data['tenant']->namabisnis)
            ->servicePicture($data['photoUrl'], $data['ticket']['service'])
            ->title('Bagaimana sesinya?', $data['ticket']['service'].' · '.$data['ticket']['date'])
            ->stars()
            ->action('Beri ulasan', $this->manageUrl);
    }
}
