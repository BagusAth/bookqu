<?php

declare(strict_types=1);

namespace App\Mail;

use App\Actions\Customer\GetCustomerEmailData;
use App\Models\Booking;
use App\Models\Payment;
use App\Support\Letter;
use Illuminate\Support\Collection;

/** The day before (BQ-207). */
class BookingReminderMail extends CustomerMail
{
    /**
     * @param  Collection<int, Booking>  $bookings  the customer's sessions of tomorrow
     */
    public function __construct(
        public Collection $bookings,
        public string $manageUrl,
        public ?Payment $payment = null,
    ) {}

    protected function letter(): Letter
    {
        $data = app(GetCustomerEmailData::class)->execute($this->bookings, $this->manageUrl, $this->payment);
        $ticket = $data['ticket'];

        return Letter::fromBusiness('Besok '.$ticket['start'].': '.$ticket['service'], $data['tenant'])
            ->preheader($data['address'] !== '' ? $data['address'] : $ticket['fullDate'])
            ->servicePicture($data['photoUrl'], $ticket['service'])
            ->pill('Besok', 'warning')
            ->title('Besok, '.$ticket['start'].' WIB', $ticket['service'].($ticket['end'] === null ? '' : ', sampai '.$ticket['end']))
            ->facts(['Tanggal' => $ticket['fullDate']] + $data['sessions'] + [
                'Staf' => $data['staff'], 'Lokasi' => $data['address'], $data['referenceLabel'] => $data['reference'],
            ])
            ->action('Petunjuk arah', $data['mapUrl'])
            ->more('Lihat reservasi', $data['manageUrl'])
            ->more('Tanya bisnis', $data['askUrl']);
    }
}
