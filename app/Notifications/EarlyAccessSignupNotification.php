<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Domain\EarlyAccess\EarlyAccessWindow;
use App\Support\Letter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Confirms an early access sign-up and names the next step, creating the account (D-039, FR-PUBLIC-009).
 * The form is public and anyone can type an address there, so the message repeats nothing the visitor wrote.
 */
class EarlyAccessSignupNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return Letter::fromBookQu('Satu langkah lagi: buat akun BookQu')
            ->preheader('Premium '.CreateTrialSubscription::DAYS.' hari, tanpa kartu kredit')
            ->accountPicture('dokumen')
            ->title('Satu langkah lagi', 'Pendaftaran early access Anda sudah kami terima. Buat akun dengan email ini supaya Premium aktif '.CreateTrialSubscription::DAYS.' hari, tanpa kartu kredit.')
            ->paragraph('Buat akun paling lambat '.EarlyAccessWindow::label(EarlyAccessWindow::closesAt()).'. Setelah masa Premium selesai, bisnis Anda lanjut di Basic yang gratis.')
            ->action('Buat akun', route('register'))
            ->small('Tidak merasa mendaftar? Abaikan email ini, tidak ada akun yang dibuat.')
            ->toMail();
    }
}
