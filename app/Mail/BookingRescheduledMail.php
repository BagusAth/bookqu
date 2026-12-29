<?php

declare(strict_types=1);

namespace App\Mail;

use App\Actions\Customer\GetCustomerEmailData;
use App\Models\Booking;
use App\Models\Payment;
use App\Support\Letter;
use Illuminate\Support\Collection;

class BookingRescheduledMail extends CustomerMail
{
    /** @param ?Collection<int, Booking> $group every moved booking, when the reservation has several sessions */
    public function __construct(public Booking $booking, public string $manageUrl, public ?Collection $group = null) {}

    protected function letter(): Letter
    {
        $payment = $this->group === null ? null : $this->booking->payment;
        $data = app(GetCustomerEmailData::class)->execute($this->group ?? [$this->booking], $this->manageUrl, $payment instanceof Payment ? $payment : null);
        $letter = Letter::fromBusiness('Jadwal baru: '.self::moment($data), $data['tenant'])
            ->preheader($data['previousSession'] === null ? $data['ticket']['service'] : 'Sebelumnya '.$data['previousSession'])
            ->pill('Jadwal diubah', 'brand')
            ->title('Jadwal Anda sudah pindah', $data['ticket']['service']);
        if ($data['previousSession'] !== null) {
            $letter->formerly($data['previousSession']);
        }

        return self::schedule($letter, $data, framed: true)
            ->facts([
                $data['referenceLabel'] => $data['reference'], 'Lokasi' => $data['address'],
                $data['isFree'] ? 'Biaya' : 'Dibayar' => $data['totalLabel'],
            ])
            ->action('Lihat reservasi', $data['manageUrl']);
    }
}
