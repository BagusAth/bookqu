<?php

namespace App\Notifications;

use App\Models\Subscription;
use App\Support\Letter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Subscription $subscription, public int $daysBefore, public string $endsAt)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $when = $this->daysBefore === 0 ? 'hari ini' : 'dalam '.$this->daysBefore.' hari';

        return Letter::fromBookQu('Paket BookQu berakhir '.$when)
            ->preheader('Berlaku sampai '.$this->endsAt.' WIB')
            ->pill('Berakhir '.$when, 'warning')
            ->title('Perpanjang paket Anda', 'Setelah itu bisnis Anda memakai paket Basic: 50 booking online per bulan dan 1 staf.')
            ->facts(['Berlaku sampai' => $this->endsAt.' WIB'])
            ->paragraph('Semua data dan pengaturan tetap tersimpan, dan aktif lagi saat Anda memperpanjang.')
            ->action('Kelola Paket & Tagihan', route('owner.subscription'))
            ->toMail();
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return ['event_type' => 'subscription_expiring', 'title' => 'Paket akan berakhir', 'message' => 'Paket berakhir '.$this->endsAt.' WIB.',
            'subscription_id' => $this->subscription->id, 'days_before' => $this->daysBefore, 'url' => route('owner.subscription')];
    }
}
