<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Support\Letter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PayoutAccountChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $actionType,
        public string $bankNama,
        public string $maskedNumber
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
        return Letter::fromBookQu('Rekening pencairan BookQu Anda berubah')
            ->preheader($this->bankNama.' '.$this->maskedNumber)
            ->accountPicture('perisai')
            ->title('Rekening pencairan '.$this->actionType)
            ->facts(['Rekening' => $this->bankNama.' '.$this->maskedNumber])
            ->paragraph('Bukan Anda? Segera ganti kata sandi dan hubungi admin BookQu.')
            ->action('Cek rekening', route('owner.payments', ['tab' => 'rekening']))
            ->footer('BookQu tidak pernah meminta kata sandi lewat email.')->toMail();
    }
}
