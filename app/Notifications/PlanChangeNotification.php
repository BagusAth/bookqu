<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Domain\Subscription\PlanCapability;
use App\Support\Rupiah;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a Small, Medium or Pro subscriber about the move to a new plan, 30 days ahead (FR-SUB-016). */
class PlanChangeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $from, public string $to, public int $price, public int $laterPrice, public string $effectiveDate)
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
        return (new MailMessage)->subject('Paket BookQu Anda berganti nama mulai '.$this->date())
            ->greeting('Halo '.$notifiable->namalengkap.',')
            ->line($this->message())
            ->line('Harga Anda '.Rupiah::format($this->price).' per bulan'.($this->laterPrice > $this->price
                ? ' selama 12 bulan pertama, lalu '.Rupiah::format($this->laterPrice).' per bulan.' : '.'))
            ->line('Semua fitur, data, dan masa aktif Anda tetap. Anda tidak perlu melakukan apa pun.')
            ->action('Lihat Paket & Tagihan', route('owner.subscription'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return ['event_type' => 'subscription', 'title' => 'Paket Anda berganti nama', 'message' => $this->message(), 'url' => route('owner.subscription')];
    }

    private function message(): string
    {
        return 'Mulai '.$this->date().', paket '.PlanCapability::label($this->from).' Anda menjadi '.PlanCapability::label($this->to).'.';
    }

    private function date(): string
    {
        return Carbon::parse($this->effectiveDate)->locale('id')->translatedFormat('j F Y');
    }
}
