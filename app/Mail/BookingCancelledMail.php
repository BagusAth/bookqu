<?php

declare(strict_types=1);

namespace App\Mail;

use App\Actions\Customer\GetCustomerEmailData;
use App\Actions\Payment\SaveRefundAccount;
use App\Models\Booking;
use App\Models\Refund;
use App\Support\Letter;

/** The business cancelled. With money to return it carries the access link, where the customer follows the transfer (D-047). */
class BookingCancelledMail extends CustomerMail
{
    public Booking $booking;

    public function __construct(Booking $booking, public ?string $manageUrl = null)
    {
        // Relations restored on the queue have no tenant and come back empty; GetCustomerEmailData loads them.
        $this->booking = $booking->withoutRelations();
    }

    protected function letter(): Letter
    {
        $data = app(GetCustomerEmailData::class)->execute($this->booking->paymentGroup(), $this->manageUrl);
        $ticket = $data['ticket'];
        $refund = $data['refund'];
        $needsAccount = $refund instanceof Refund && SaveRefundAccount::awaitsAccount($refund);
        $letter = Letter::fromBusiness('Reservasi '.$ticket['date'].' dibatalkan', $data['tenant'])
            ->preheader($refund === null ? $ticket['service'].' · '.$ticket['time'].' WIB' : $data['refundLabel'].' akan dikembalikan')
            ->pill('Dibatalkan oleh bisnis', 'danger')
            ->title('Maaf, reservasi ini dibatalkan', $ticket['service'])
            ->formerly($ticket['fullDate'].' · '.$ticket['time'].' WIB', arrow: false);
        if ($data['cancellationReason'] !== null) {
            $letter->note('Alasan dari '.$data['tenant']->namabisnis, '“'.$data['cancellationReason'].'”');
        }
        if ($refund !== null) {
            $letter->good($needsAccount ? 'akan dikembalikan. Isi rekening tujuan supaya bisa ditransfer.' : 'akan ditransfer BookQu ke '.$data['account'], $data['refundLabel']);
        }

        return $letter->facts([$data['referenceLabel'] => $data['reference']])
            ->action($needsAccount ? 'Isi rekening tujuan' : 'Lihat pengembalian dana', $refund === null ? null : $data['manageUrl'])
            ->more('Pesan lagi', $data['storefrontUrl'])
            ->more('Tanya bisnis', $data['askUrl']);
    }
}
