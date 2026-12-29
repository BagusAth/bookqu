<?php

declare(strict_types=1);

namespace App\Mail;

use App\Actions\Customer\GetCustomerEmailData;
use App\Domain\Payment\RefundCause;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Support\Letter;
use Illuminate\Support\Collection;

/** Money that came too late or twice goes back; the customer writes the account on the page behind the link (D-047). */
class LatePaymentMail extends CustomerMail
{
    /**
     * @param  Collection<int, Booking>  $bookings
     */
    public function __construct(public Payment $payment, public Collection $bookings, public Refund $refund, public string $manageUrl) {}

    protected function letter(): Letter
    {
        $data = app(GetCustomerEmailData::class)->execute($this->bookings, $this->manageUrl, $this->payment);
        $twice = RefundCause::tryFrom((string) $this->refund->cause) === RefundCause::DoublePayment;

        return Letter::fromBusiness($data['refundLabel'].' Anda akan dikembalikan', $data['tenant'])
            ->preheader('Isi rekening tujuan supaya bisa ditransfer')
            ->pill('Perlu rekening Anda', 'warning')
            ->title($twice ? 'Pembayaran masuk dua kali' : 'Pembayaran masuk terlambat', $twice
                ? 'Reservasi '.self::moment($data).' sudah dibayar sebelumnya. Pembayaran online Anda kami kembalikan penuh.'
                : 'Jadwal '.self::moment($data).' sudah dilepas saat uang Anda masuk. Uangnya kami kembalikan penuh.')
            ->figure((string) $data['refundLabel'])
            ->action('Isi rekening tujuan', $this->manageUrl)
            ->small('Tombol ini membuka halaman pesanan Anda. Jangan kirim nomor rekening lewat balasan email.');
    }
}
