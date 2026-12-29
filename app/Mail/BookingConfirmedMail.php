<?php

declare(strict_types=1);

namespace App\Mail;

use App\Actions\Customer\GetCustomerEmailData;
use App\Models\Booking;
use App\Support\Letter;

class BookingConfirmedMail extends CustomerMail
{
    public function __construct(public Booking $booking, public string $manageUrl) {}

    protected function letter(): Letter
    {
        return self::confirmation(app(GetCustomerEmailData::class)->execute([$this->booking], $this->manageUrl));
    }

    /** @param array<string, mixed> $data */
    public static function confirmation(array $data): Letter
    {
        $letter = Letter::fromBusiness('Reservasi Anda pasti: '.self::moment($data), $data['tenant'])
            ->preheader($data['ticket']['service'].' · '.($data['isFree'] ? 'Gratis' : 'Lunas '.$data['totalLabel']))
            ->servicePicture($data['photoUrl'], $data['ticket']['service'])
            ->pill($data['isFree'] ? '✓ Terkonfirmasi' : '✓ Lunas')
            ->title('Sampai jumpa, '.$data['customerName'].'!', $data['ticket']['service']);
        self::schedule($letter, $data);
        if ($data['address'] !== '') {
            $letter->paragraph($data['address'], 'Petunjuk arah', $data['mapUrl']);
        }
        $letter->cut()->facts([
            'Staf' => $data['staff'],
            $data['referenceLabel'] => $data['reference'],
            $data['isFree'] ? 'Biaya' : 'Dibayar' => $data['totalLabel'],
        ])->action('Kelola reservasi', $data['manageUrl']);

        return $data['rescheduleDeadline'] === null ? $letter : $letter->small('Ubah jadwal sampai '.$data['rescheduleDeadline'].' WIB');
    }
}
