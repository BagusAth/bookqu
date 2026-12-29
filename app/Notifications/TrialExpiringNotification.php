<?php

namespace App\Notifications;

use App\Models\Subscription;
use App\Support\Letter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TrialExpiringNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public Subscription $subscription;

    public function __construct(Subscription $subscription)
    {
        $this->subscription = $subscription;
        $this->afterCommit();
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $name = $this->subscription->tenant->namabisnis ?? 'bisnis Anda';
        $ends = $this->subscription->trial_berakhir?->locale('id')->translatedFormat('l, j F Y');

        return Letter::fromBookQu('Masa coba BookQu berakhir besok')
            ->preheader('Setelah itu '.$name.' lanjut di paket Basic')
            ->pill('Berakhir besok', 'warning')
            ->title('Masa coba hampir selesai', 'Setelah itu '.$name.' lanjut di paket Basic. Semua data tetap tersimpan.')
            ->facts(['Berakhir' => $ends])
            ->action('Lihat paket', route('owner.subscription'))
            ->toMail();
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'subscription_id' => $this->subscription->id,
            'trial_berakhir' => $this->subscription->trial_berakhir,
        ];
    }
}
