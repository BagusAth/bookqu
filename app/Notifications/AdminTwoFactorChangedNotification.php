<?php

declare(strict_types=1);

namespace App\Notifications;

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
        [$subject, $line] = match ($this->event) {
            self::ENABLED => ['Verifikasi Dua Langkah Admin Diaktifkan', 'Verifikasi dua langkah untuk akun admin BookQu Anda baru saja diaktifkan.'],
            self::DISABLED => ['Verifikasi Dua Langkah Admin Dinonaktifkan', 'Verifikasi dua langkah untuk akun admin BookQu Anda baru saja dinonaktifkan. Akun ini sekarang hanya dilindungi kata sandi.'],
            self::RESET => ['Verifikasi Dua Langkah Admin Direset', 'Verifikasi dua langkah untuk akun admin BookQu Anda baru saja direset. Akun ini sekarang hanya dilindungi kata sandi. Anda bisa mengaktifkannya lagi di menu Keamanan.'],
            default => ['Kode Cadangan Admin Diganti', 'Kode cadangan verifikasi dua langkah untuk akun admin BookQu Anda baru saja diganti. Kode cadangan lama tidak berlaku lagi.'],
        };

        return (new MailMessage)
            ->subject($subject)
            ->line($line)
            ->line('Jika ini bukan Anda, segera hubungi Tech Lead BookQu agar akun admin dapat diamankan.');
    }
}
