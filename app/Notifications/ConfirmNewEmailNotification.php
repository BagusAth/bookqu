<?php

declare(strict_types=1);

namespace App\Notifications;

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
        return (new MailMessage)
            ->subject('Konfirmasi Email Baru Akun BookQu')
            ->line('Email ini akan dipakai untuk masuk ke akun BookQu. Tekan tombol di bawah untuk mengonfirmasi.')
            ->action('Pakai Email Ini', $this->url)
            ->line('Kalau diminta, masuk dulu dengan email yang lama.')
            ->line('Jika Anda tidak meminta ini, abaikan email ini.');
    }
}
