<?php

namespace App\Notifications;

use App\Actions\CustomerAccess\CustomerAccessLinks;
use App\Models\Payment;
use App\Models\Refund;
use App\Support\Letter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Money arrived for a payment whose purchase can no longer be delivered (late
 * success after expiry or cancellation): a refund is owed (ADR-0004 decision 8).
 */
class PaymentRefundOwedOwnerNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Payment $payment,
        public Refund $refund,
    ) {
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $amount = (string) $this->refund->jumlah_formatted;

        return Letter::fromBookQu("Pembayaran terlambat {$amount} dikembalikan")
            ->preheader('Tidak ada yang perlu Anda lakukan')
            ->pill('Untuk diketahui', 'warning')
            ->title("BookQu mengembalikan {$amount}", ($this->payment->nama_pembayar ?? 'Pelanggan').' membayar pesanan yang sudah ditutup atau sudah lunas. Bookingnya tidak berubah dan uangnya tidak masuk saldo Anda.')
            ->facts(['Pesanan' => $this->payment->order_id, 'Yang mentransfer' => 'BookQu'])
            ->action('Lihat booking', app(CustomerAccessLinks::class)->canonical('/owner/bookings'.($this->refund->booking_id ? '?panel='.$this->refund->booking_id : '')))
            ->forOwners()->toMail();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'payment_refund_owed',
            'title' => 'Pembayaran terlambat dikembalikan',
            'message' => 'Pembayaran '.$this->payment->order_id.' masuk setelah pesanan ditutup. BookQu mengembalikan uangnya ke pembayar.',
            'payment_id' => $this->payment->id,
            'refund_id' => $this->refund->id,
            'jumlah' => (float) $this->refund->jumlah,
        ];
    }
}
