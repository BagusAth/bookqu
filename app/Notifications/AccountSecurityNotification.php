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
        [$subject, $title, $text] = match ($this->event) {
            self::PASSWORD_SET => ['Kata sandi BookQu Anda dibuat', 'Kata sandi dibuat', 'Akun BookQu Anda sekarang punya kata sandi. Anda tetap bisa masuk dengan Google.'],
            self::GOOGLE_LINKED => ['Akun Google terhubung ke BookQu', 'Google terhubung', 'Akun Google dengan email ini sekarang bisa dipakai untuk masuk ke BookQu.'],
            self::GOOGLE_DISCONNECTED => ['Akun Google diputus dari BookQu', 'Google diputus', 'Mulai sekarang Anda masuk dengan email dan kata sandi.'],
            default => ['Kata sandi BookQu Anda diganti', 'Kata sandi diganti', 'Perangkat lain sudah dikeluarkan dari akun BookQu Anda.'],
        };

        return Letter::fromBookQu($subject)
            ->preheader($text)
            ->accountPicture('kunci')
            ->title($title, $text)
            ->good('Ini Anda? Tidak perlu melakukan apa pun.')
            ->paragraph('Bukan Anda? Segera buat kata sandi baru, lalu hubungi admin BookQu.')
            ->action('Amankan akun', app(CustomerAccessLinks::class)->canonical(route('password.request', [], false)))
            ->footer('BookQu tidak pernah meminta kata sandi lewat email.')->toMail();
    }
}
