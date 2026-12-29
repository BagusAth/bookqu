<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Support\Letter;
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
        $left = max(0, $this->limit - $this->used);
        $letter = Letter::fromBookQu($left === 0 ? 'Kuota booking online bulan ini habis' : 'Sisa '.$left.' booking online bulan ini')
            ->preheader($this->used.' dari '.$this->limit.' sudah terpakai')
            ->figure($left === 0 ? 'Habis' : 'Sisa '.$left, 'Kuota '.now('Asia/Jakarta')->locale('id')->translatedFormat('F'), $this->used.' dari '.$this->limit.' booking online terpakai')
            ->meter($this->limit > 0 ? $this->used / $this->limit * 100 : 100);
        if ($left === 0) {
            $letter->paragraph('Halaman booking sekarang mengarahkan pelanggan ke WhatsApp Anda.');
        }

        return $letter->paragraph('Kuota penuh lagi tanggal 1. Booking yang Anda catat sendiri tidak dihitung.')
            ->action('Lihat Basic+ tanpa batas', route('owner.subscription'))
            ->forOwners()->toMail();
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
