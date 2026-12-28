<?php

namespace App\Notifications;

use App\Actions\CustomerAccess\CustomerAccessLinks;
use App\Domain\Booking\BookingState;
use App\Models\Booking;
use App\Traits\LoadsBookingInTenant;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingStatusChangedOwnerNotification extends Notification implements ShouldQueue
{
    use LoadsBookingInTenant, Queueable;

    public Booking $booking;

    public string $action;

    public array $extra;

    /**
     * @param  string  $action  ('cancelled', 'rescheduled', 'completed', 'status_updated')
     * @param  array  $extra  Additional payload info, e.g. old_date, old_time, new_date, new_time, note
     */
    public function __construct(Booking $booking, string $action, array $extra = [])
    {
        $this->booking = $booking->withoutRelations();
        $this->action = $action;
        $this->extra = $extra;
        $this->afterCommit();
    }

    /**
     * Delivery channels: database and email
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Mail notification representation
     */
    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->bookingWithRecords();
        $layanan = $booking->layanan;
        $tenant = $booking->tenant;
        $serviceName = $layanan?->namalayanan ?? 'Layanan';
        $businessName = $tenant->namabisnis ?? 'BookQu';

        $dashboardUrl = app(CustomerAccessLinks::class)->canonical('/owner/bookings?katakunci='.urlencode($booking->booking_code ?? $booking->namapelanggan));

        $mail = (new MailMessage)->greeting('Halo '.($notifiable->namalengkap ?? 'Pemilik').',');

        if ($this->action === 'cancelled') {
            $mail->subject("Booking dibatalkan: {$businessName}")
                ->line("Booking oleh **{$booking->namapelanggan}** telah **dibatalkan**.")
                ->line('**Kode booking:** '.($booking->booking_code ?? '-'))
                ->line("**Layanan:** {$serviceName}")
                ->line('**Jadwal awal:** '.$this->formatDate($booking->tanggalbooking)." pukul {$this->clock($booking->jam)}");

            if ($booking->payment && $booking->payment->status === 'sukses') {
                $mail->line('Refund: otomatis diajukan, menunggu verifikasi.');
            }

            $mail->line('Slotnya sudah bisa dipesan pelanggan lain.');
        } elseif ($this->action === 'rescheduled') {
            $oldDate = isset($this->extra['old_date']) ? $this->formatDate($this->extra['old_date']) : '-';
            $oldTime = $this->extra['old_range'] ?? $this->clock($this->extra['old_time'] ?? null);
            $newDate = isset($this->extra['new_date']) ? $this->formatDate($this->extra['new_date']) : $this->formatDate($booking->tanggalbooking);
            $newTime = $this->extra['new_range'] ?? $this->clock($this->extra['new_time'] ?? $booking->jam);

            $mail->subject("Jadwal booking diubah: {$businessName}")
                ->line(match ($this->extra['updated_by'] ?? null) {
                    'customer' => "Pelanggan **{$booking->namapelanggan}** mengubah jadwal bookingnya:",
                    'owner' => "Tim Anda memindah jadwal booking **{$booking->namapelanggan}**:",
                    default => "Jadwal booking **{$booking->namapelanggan}** diubah:",
                })
                ->line('**Kode booking:** '.($booking->booking_code ?? '-'))
                ->line("**Layanan:** {$serviceName}")
                ->line("**Jadwal lama:** {$oldDate} pukul {$oldTime}")
                ->line("**Jadwal baru:** {$newDate} pukul {$newTime}")
                ->line('Slot lama sudah bisa dipesan pelanggan lain.');
        } elseif ($this->action === 'completed') {
            $mail->subject("Booking selesai: {$businessName}")
                ->line("Booking atas nama **{$booking->namapelanggan}** telah ditandai sebagai **Selesai**.")
                ->line('**Kode booking:** '.($booking->booking_code ?? '-'))
                ->line("**Layanan:** {$serviceName}")
                ->line('**Tanggal:** '.$this->formatDate($booking->tanggalbooking)." pukul {$this->clock($booking->jam)}");
        } else {
            $statusLabel = BookingState::formatLabel((string) $booking->status);
            $mail->subject("Status booking berubah: {$businessName}")
                ->line("Status booking untuk **{$booking->namapelanggan}** telah diperbarui menjadi **{$statusLabel}**.")
                ->line('**Kode booking:** '.($booking->booking_code ?? '-'))
                ->line("**Layanan:** {$serviceName}");
        }

        return $mail->action('Buka booking', $dashboardUrl)
            ->salutation('Salam, Tim BookQu');
    }

    /**
     * Database notification representation
     */
    public function toArray(object $notifiable): array
    {
        $booking = $this->bookingWithRecords();
        $layanan = $booking->layanan;
        $serviceName = $layanan?->namalayanan ?? 'Layanan';
        $tanggal = $this->formatDateShort($booking->tanggalbooking);
        $jam = $this->extra['new_range'] ?? $this->clock($booking->jam);

        $title = match ($this->action) {
            'cancelled' => 'Booking dibatalkan',
            'rescheduled' => 'Jadwal booking diubah',
            'completed' => 'Booking selesai',
            default => 'Status booking berubah',
        };

        // Who did it: the customer through the booking link, or a member of the business (F-7).
        $actor = $this->extra['updated_by'] ?? null;
        $message = match ($this->action) {
            'cancelled' => match ($actor) {
                'customer' => "{$booking->namapelanggan} membatalkan booking {$serviceName} ({$tanggal})",
                'owner' => "Tim Anda membatalkan booking {$booking->namapelanggan}, {$serviceName} ({$tanggal})",
                default => "Booking {$booking->namapelanggan} dibatalkan, {$serviceName} ({$tanggal})",
            },
            'rescheduled' => match ($actor) {
                'customer' => "{$booking->namapelanggan} memindah jadwal {$serviceName} ke {$tanggal} pukul {$jam}",
                'owner' => "Tim Anda memindah booking {$booking->namapelanggan}, {$serviceName}, ke {$tanggal} pukul {$jam}",
                default => "Booking {$booking->namapelanggan}, {$serviceName}, dipindah ke {$tanggal} pukul {$jam}",
            },
            'completed' => "Booking {$serviceName} atas nama {$booking->namapelanggan} telah selesai",
            default => "Status booking {$booking->namapelanggan} ({$serviceName}) menjadi ".BookingState::formatLabel((string) $booking->status),
        };

        $badgeColor = match ($this->action) {
            'cancelled' => 'rose',
            'rescheduled' => 'amber',
            'completed' => 'indigo',
            default => 'blue',
        };

        $icon = match ($this->action) {
            'cancelled' => 'x-circle',
            'rescheduled' => 'clock-rewind',
            'completed' => 'check-circle-2',
            default => 'refresh-cw',
        };

        return [
            'event_type' => $this->action,
            'title' => $title,
            'message' => $message,
            'booking_id' => $booking->id,
            'booking_code' => $booking->booking_code,
            'customer_name' => $booking->namapelanggan,
            'customer_email' => $booking->email,
            'customer_phone' => $booking->nomorhp,
            'service_name' => $serviceName,
            'tanggal' => $tanggal,
            'jam' => $booking->jam,
            'status' => $booking->status,
            'badge_color' => $badgeColor,
            'icon' => $icon,
            'extra' => $this->extra,
            'url' => app(CustomerAccessLinks::class)->canonical('/owner/bookings?katakunci='.urlencode($booking->booking_code ?? $booking->namapelanggan)),
        ];
    }

    private function formatDate(mixed $date): string
    {
        if ($date instanceof Carbon) {
            return $date->translatedFormat('l, j F Y');
        }
        if (is_string($date) && ! empty($date)) {
            try {
                return Carbon::parse($date)->translatedFormat('l, j F Y');
            } catch (\Exception) {
            }
        }

        return '-';
    }

    private function clock(mixed $time): string
    {
        return $time === null || $time === '' ? '-' : str_replace(':', '.', substr((string) $time, 0, 5));
    }

    private function formatDateShort(mixed $date): string
    {
        if ($date instanceof Carbon) {
            return $date->translatedFormat('j M Y');
        }
        if (is_string($date) && ! empty($date)) {
            try {
                return Carbon::parse($date)->translatedFormat('j M Y');
            } catch (\Exception) {
            }
        }

        return '-';
    }
}
