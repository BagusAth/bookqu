<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Support\Letter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Asks the new address of an account to confirm the change (BQ-206).
 */
class ConfirmNewEmailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $url
    ) {
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return Letter::fromBookQu('Konfirmasi email baru akun BookQu')
            ->preheader('Satu langkah lagi, email ini siap dipakai untuk masuk')
            ->accountPicture('surat')
            ->title('Pakai email ini untuk masuk?', 'Tekan tombol ini untuk mengonfirmasi. Kalau diminta, masuk dulu dengan email yang lama.')
            ->action('Pakai email ini', $this->url)
            ->small('Tidak meminta ini? Abaikan email ini.')
            ->withFallbackLink()->toMail();
    }
}
