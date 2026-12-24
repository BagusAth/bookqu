<?php

namespace App\Notifications;

use App\Actions\CustomerAccess\CustomerAccessLinks;
use App\Actions\Team\FilterRevenueFigures;
use App\Actions\Team\TeamNotificationAccess;
use App\Models\Booking;
use App\Support\Rupiah;
use App\Traits\LoadsBookingInTenant;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewBookingOwnerNotification extends Notification implements ShouldQueue
{
    use LoadsBookingInTenant, Queueable;

    public Booking $booking;

    public function __construct(Booking $booking)
    {
        $this->booking = $booking->withoutRelations();
        $this->afterCommit();
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->bookingWithRecords();
        $layanan = $booking->layanan;
        $tenant = $booking->tenant;
        $payment = $booking->payment;

        $serviceName = $layanan?->namalayanan ?? 'Layanan';
        $tanggal = $booking->tanggalbooking instanceof Carbon
            ? $booking->tanggalbooking->translatedFormat('l, j F Y')
            : ($booking->tanggalbooking ? Carbon::parse($booking->tanggalbooking)->translatedFormat('l, j F Y') : '-');
        $jam = str_replace(':', '.', substr((string) $booking->jam, 0, 5));
        $nominal = $payment?->jumlah ?? ($layanan?->harga ?? 0);
        $harga = $nominal > 0 ? Rupiah::format($nominal) : 'Gratis';

        if (! app(TeamNotificationAccess::class)->maySeeRevenue($notifiable)) {
            $harga = 'Tidak ditampilkan';
        }

        $dashboardUrl = app(CustomerAccessLinks::class)->canonical('/owner/bookings?katakunci='.urlencode($booking->booking_code ?? $booking->namapelanggan));

        $mail = (new MailMessage)
            ->subject('Booking baru masuk: '.($tenant->namabisnis ?? 'BookQu'))
            ->greeting('Halo '.($notifiable->namalengkap ?? 'Pemilik').',')
            ->line('Ada booking baru yang telah **terkonfirmasi**. Berikut detail booking:')
            ->line('**Kode booking:** '.($booking->booking_code ?? '-'))
            ->line("**Pelanggan:** {$booking->namapelanggan}")
            ->line("**Layanan:** {$serviceName}")
            ->line("**Tanggal:** {$tanggal} pukul {$jam}")
            ->line("**Total:** {$harga}")
            ->action('Buka booking', $dashboardUrl)
            ->line('Pastikan Anda siap menyambut pelanggan pada jadwal tersebut.')
            ->salutation('Salam, Tim BookQu');

        return $mail;
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $booking = $this->bookingWithRecords();
        $layanan = $booking->layanan;
        $payment = $booking->payment;

        $serviceName = $layanan?->namalayanan ?? 'Layanan';
        $tanggal = $booking->tanggalbooking instanceof Carbon
            ? $booking->tanggalbooking->translatedFormat('j M Y')
            : ($booking->tanggalbooking ? Carbon::parse($booking->tanggalbooking)->translatedFormat('j M Y') : '-');
        $nominal = $payment?->jumlah ?? ($layanan?->harga ?? 0);
        $harga = $nominal > 0 ? Rupiah::format($nominal) : 'Gratis';

        $data = [
            'event_type' => 'new_booking',
            'title' => 'Booking baru masuk',
            'message' => "{$booking->namapelanggan} memesan {$serviceName} untuk {$tanggal} pukul ".str_replace(':', '.', substr((string) $booking->jam, 0, 5)),
            'booking_id' => $booking->id,
            'booking_code' => $booking->booking_code,
            'customer_name' => $booking->namapelanggan,
            'customer_email' => $booking->email,
            'customer_phone' => $booking->nomorhp,
            'service_name' => $serviceName,
            'tanggal' => $tanggal,
            'jam' => $booking->jam,
            'amount' => $harga,
            'status' => $booking->status,
            'badge_color' => 'emerald',
            'icon' => 'calendar-plus',
            'url' => app(CustomerAccessLinks::class)->canonical('/owner/bookings?katakunci='.urlencode($booking->booking_code ?? $booking->namapelanggan)),
        ];

        return app(TeamNotificationAccess::class)->maySeeRevenue($notifiable) ? $data : app(FilterRevenueFigures::class)->execute($data);
    }
}
