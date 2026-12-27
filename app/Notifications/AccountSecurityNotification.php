<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells an account's address that the way to sign in changed (BQ-206). Carries no secret or link.
 */
class AccountSecurityNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public const PASSWORD_SET = 'password_set';

    public const PASSWORD_CHANGED = 'password_changed';

    public const GOOGLE_LINKED = 'google_linked';

    public const GOOGLE_DISCONNECTED = 'google_disconnected';

    public function __construct(
        public string $event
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
        [$subject, $line] = match ($this->event) {
            self::PASSWORD_SET => ['Kata Sandi Akun BookQu Dibuat', 'Akun BookQu Anda sekarang punya kata sandi. Anda tetap bisa masuk dengan Google.'],
            self::GOOGLE_LINKED => ['Akun Google Terhubung ke BookQu', 'Akun Google dengan email ini baru saja dipakai untuk masuk dan sekarang terhubung ke akun BookQu Anda.'],
            self::GOOGLE_DISCONNECTED => ['Akun Google Diputus dari BookQu', 'Akun Google baru saja diputus dari akun BookQu Anda. Mulai sekarang Anda masuk dengan email dan kata sandi.'],
            default => ['Kata Sandi Akun BookQu Diganti', 'Kata sandi akun BookQu Anda baru saja diganti. Perangkat lain sudah dikeluarkan.'],
        };

        return (new MailMessage)
            ->subject($subject)
            ->line($line)
            ->line('Jika ini bukan Anda, segera buat kata sandi baru lewat "Lupa kata sandi?" di halaman masuk, lalu hubungi admin BookQu.');
    }
}
