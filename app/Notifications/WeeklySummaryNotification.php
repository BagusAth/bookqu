<?php

namespace App\Notifications;

use App\Models\Tenant;
use App\Support\Letter;
use App\Support\Rupiah;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Monday email for the Pemilik with last week's figures (FR-NOTIFICATION-008). */
class WeeklySummaryNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array{from: string, to: string, revenue: float, bookings: int, occupancy: float, openUntil: ?string, endedNotClosed: int, openRefunds: int}  $summary
     */
    public function __construct(public Tenant $tenant, public array $summary) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $s = $this->summary;
        $revenue = Rupiah::format($s['revenue']);

        return Letter::fromBookQu("Minggu lalu: {$revenue} dari {$s['bookings']} booking")
            ->preheader($this->tenant->namabisnis.' · '.$s['from'].' – '.$s['to'])
            ->figure($revenue, $s['from'].' – '.$s['to'], 'pendapatan bersih '.$this->tenant->namabisnis)
            ->tiles([
                ['value' => (string) $s['bookings'], 'label' => 'booking'],
                ['value' => number_format($s['occupancy'], 1, ',', '.').'%', 'label' => 'slot terisi', 'percent' => (float) $s['occupancy']],
            ])
            ->facts([
                'Sesi lewat belum ditutup' => $s['endedNotClosed'] ?: null,
                'Permintaan pengembalian dana' => $s['openRefunds'] ?: null,
                'Slot terbuka sampai' => $s['openUntil'] ?? 'Belum ada',
            ], $s['endedNotClosed'] + $s['openRefunds'] > 0 ? 'Menunggu Anda' : null)
            ->action('Buka Beranda', route('owner.dashboard'))
            ->forOwners()->toMail();
    }
}
