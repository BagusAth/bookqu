<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Support\Letter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a platform admin that their two-step verification changed (BQ-177, D-031 point 5).
 * Carries no secret, code or link.
 */
class AdminTwoFactorChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public const ENABLED = 'enabled';

    public const DISABLED = 'disabled';

    public const RESET = 'reset';

    public const RECOVERY_CODES_REGENERATED = 'recovery_codes_regenerated';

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
            self::ENABLED => ['Verifikasi dua langkah admin diaktifkan', 'Verifikasi dua langkah aktif', 'Akun admin BookQu Anda sekarang meminta kode saat masuk.'],
            self::DISABLED => ['Verifikasi dua langkah admin dinonaktifkan', 'Verifikasi dua langkah nonaktif', 'Akun admin BookQu Anda sekarang hanya dilindungi kata sandi.'],
            self::RESET => ['Verifikasi dua langkah admin direset', 'Verifikasi dua langkah direset', 'Akun admin BookQu Anda sekarang hanya dilindungi kata sandi. Aktifkan lagi di menu Keamanan.'],
            default => ['Kode cadangan admin diganti', 'Kode cadangan diganti', 'Kode cadangan lama tidak berlaku lagi.'],
        };

        return Letter::fromBookQu($subject)
            ->preheader($text)
            ->accountPicture('perisai')
            ->title($title, $text)
            ->good('Ini Anda? Tidak perlu melakukan apa pun.')
            ->paragraph('Bukan Anda? Segera hubungi Tech Lead BookQu supaya akun admin bisa diamankan.')
            ->footer('BookQu tidak pernah meminta kata sandi lewat email.')->toMail();
    }
}
