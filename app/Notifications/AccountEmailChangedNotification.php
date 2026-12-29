<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Actions\CustomerAccess\CustomerAccessLinks;
use App\Support\Letter;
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
        $forgot = app(CustomerAccessLinks::class)->canonical(route('password.request', [], false));
        if ($this->requested) {
            return Letter::fromBookQu('Permintaan ganti email akun BookQu')
                ->preheader('Email yang diminta: '.$this->maskedNewEmail)
                ->accountPicture('surat')
                ->title('Ada permintaan ganti email', 'Email ini tetap berlaku sampai email yang baru dikonfirmasi.')
                ->facts(['Email yang diminta' => $this->maskedNewEmail])
                ->paragraph('Bukan Anda? Segera buat kata sandi baru, lalu hubungi admin BookQu.')
                ->action('Amankan akun', $forgot)
                ->footer('BookQu tidak pernah meminta kata sandi lewat email.')->toMail();
        }

        return Letter::fromBookQu('Email akun BookQu Anda diubah')
            ->preheader('Email masuk sekarang: '.$this->maskedNewEmail)
            ->accountPicture('surat')
            ->title('Email masuk diubah', 'Mulai sekarang akun BookQu Anda memakai email lain.')
            ->facts(['Email baru' => $this->maskedNewEmail])
            ->paragraph('Bukan Anda? Segera hubungi admin BookQu supaya akun Anda bisa diamankan.')
            ->footer('BookQu tidak pernah meminta kata sandi lewat email.')->toMail();
    }
}
