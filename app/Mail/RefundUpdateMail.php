<?php

declare(strict_types=1);

namespace App\Mail;

use App\Actions\Customer\GetCustomerEmailData;
use App\Models\Booking;
use App\Support\Letter;

/** What happened to a refund: the answer of the business, or the transfer by BookQu. */
class RefundUpdateMail extends CustomerMail
{
    public Booking $booking;

    /** @param string $event accepted_full, accepted_half, rejected, processed or failed */
    public function __construct(Booking $booking, public string $event)
    {
        $this->booking = $booking->withoutRelations();
    }

    protected function letter(): Letter
    {
        $data = app(GetCustomerEmailData::class)->execute($this->booking->paymentGroup());
        $ticket = $data['ticket'];
        $amount = $data['refundLabel'];
        $order = $ticket['service'].' · '.$ticket['date'];
        [$subject, $pill, $tone, $title, $text] = match ($this->event) {
            'accepted_full', 'accepted_half' => [
                $amount.' akan dikembalikan', $this->event === 'accepted_half' ? 'Disetujui 50%' : 'Disetujui', 'success', 'Pengajuan Anda disetujui',
                'Reservasi '.$order.' dibatalkan. BookQu mentransfer uangnya ke rekening Anda.',
            ],
            'rejected' => ['Pengajuan pengembalian dana tidak disetujui', 'Tidak disetujui', 'warning', 'Reservasi Anda tetap berlaku', $ticket['service']],
            'processed' => [$amount.' sudah ditransfer', 'Sudah ditransfer', 'success', 'Uang Anda sudah ditransfer', $order],
            default => [
                'Transfer '.$amount.' belum berhasil', 'Transfer diulang', 'warning', 'Transfer belum berhasil',
                'BookQu akan mencobanya lagi. Anda tidak perlu mengajukan ulang.',
            ],
        };
        $letter = Letter::fromBusiness($subject, $data['tenant'])->preheader($order)->pill($pill, $tone)->title($title, $text);

        if ($this->event === 'rejected') {
            self::schedule($letter, $data);
            $answer = trim((string) $data['refundRequest']?->decision_reason);

            return ($answer === '' ? $letter : $letter->note('Jawaban dari '.$data['tenant']->namabisnis, '“'.$answer.'”'))
                ->action('Tanya bisnis', $data['askUrl']);
        }

        return $letter->figure((string) $amount)
            ->facts([
                'Rekening' => $data['account'],
                'Sudah dibayar' => $this->event === 'accepted_half' ? $data['totalLabel'] : null,
                $data['referenceLabel'] => $data['reference'],
            ])
            ->more('Tanya bisnis', $data['askUrl'], quiet: true);
    }
}
