<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to the present address when a change of the sign-in email is asked for, and to the previous one once it
 * happened (BQ-098, BQ-206).
 */
class AccountEmailChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** Declared with a default, so a mail queued before this property existed can still be sent. */
    public bool $requested = false;

    public function __construct(
        public string $maskedNewEmail,
        bool $requested = false
    ) {
        $this->requested = $requested;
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
        if ($this->requested) {
            return (new MailMessage)
                ->subject('Permintaan Ganti Email Akun BookQu')
                ->line("Ada permintaan untuk mengganti email masuk akun BookQu Anda menjadi {$this->maskedNewEmail}.")
                ->line('Email ini tetap berlaku sampai email yang baru dikonfirmasi.')
                ->line('Jika ini bukan Anda, segera ganti kata sandi lewat halaman masuk, lalu hubungi admin BookQu.');
        }

        return (new MailMessage)
            ->subject('Email Akun BookQu Anda Diubah')
            ->line("Email masuk akun BookQu Anda baru saja diubah menjadi {$this->maskedNewEmail}.")
            ->line('Jika ini bukan Anda, segera hubungi admin BookQu agar akun Anda dapat diamankan.');
    }
}
