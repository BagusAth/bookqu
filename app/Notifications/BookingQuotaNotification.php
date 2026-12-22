<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The online booking quota of Basic is almost or completely used (D-032 point 16). */
class BookingQuotaNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $used, public int $limit)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->title())
            ->greeting('Halo '.$notifiable->namalengkap.',')
            ->line($this->message())
            ->line('Booking yang sudah terjadwal tetap berlaku, dan booking yang Anda catat sendiri tidak dibatasi. Kuota kembali penuh setiap tanggal 1.')
            ->line('Dengan Basic+, booking online tidak dibatasi.')
            ->action('Upgrade ke Basic+', route('owner.subscription'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return ['event_type' => 'subscription', 'title' => $this->title(), 'message' => $this->message(), 'url' => route('owner.subscription')];
    }

    private function title(): string
    {
        return $this->used >= $this->limit ? 'Kuota booking online bulan ini habis' : 'Kuota booking online hampir habis';
    }

    private function message(): string
    {
        return $this->used >= $this->limit
            ? 'Sudah ada '.$this->limit.' booking online bulan ini. Halaman booking sekarang mengarahkan pelanggan ke WhatsApp Anda.'
            : $this->used.' dari '.$this->limit.' booking online bulan ini sudah terpakai.';
    }
}
