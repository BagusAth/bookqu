<?php

declare(strict_types=1);

namespace App\Mail;

use App\Actions\Customer\GetCustomerEmailData;
use App\Models\Booking;
use App\Models\Payment;
use App\Support\Letter;
use Illuminate\Support\Collection;

/** Proof for the customer that the request arrived (D-047). */
class RefundRequestedMail extends CustomerMail
{
    /**
     * @param  Collection<int, Booking>  $bookings
     */
    public function __construct(public Payment $payment, public Collection $bookings, public string $manageUrl) {}

    protected function letter(): Letter
    {
        $data = app(GetCustomerEmailData::class)->execute($this->bookings, $this->manageUrl, $this->payment);

        return Letter::fromBusiness('Pengajuan Anda sudah kami terima', $data['tenant'])
            ->preheader($data['tenant']->namabisnis.' akan menjawab')
            ->pill('Menunggu jawaban bisnis', 'brand')
            ->title('Pengajuan diterima', 'Reservasi Anda tetap berlaku sampai bisnis menjawab.')
            ->facts([
                'Pesanan' => $data['ticket']['service'],
                'Jadwal' => $data['ticket']['date'].' · '.$data['ticket']['time'],
                'Dibayar' => $data['totalLabel'],
                'Rekening' => $data['account'],
            ])
            ->action('Lihat status', $this->manageUrl);
    }
}
