<?php

namespace App\Notifications;

use App\Actions\CustomerAccess\CustomerAccessLinks;
use App\Domain\Booking\BookingState;
use App\Models\Booking;
use App\Support\Letter;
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
        $visit = $this->visit($booking);
        $name = (string) $booking->namapelanggan;
        $moment = str_replace(',', '', $visit['date']).' '.$visit['start'];
        $by = $this->extra['updated_by'] ?? null;
        $code = ['Kode' => $booking->booking_code];

        $letter = match ($this->action) {
            'cancelled' => Letter::fromBookQu("Booking dibatalkan: {$name}, {$moment}")
                ->preheader('Slotnya sudah bisa dipesan pelanggan lain')
                ->pill('Dibatalkan', 'danger')
                ->title($name, $visit['service'])
                ->formerly($visit['fullDate'].' · '.$visit['time'].' WIB', arrow: false)
                ->facts($code)
                ->small('Slotnya sudah bisa dipesan pelanggan lain.'),
            'rescheduled' => Letter::fromBookQu("Jadwal booking diubah: {$name}, {$moment}")
                ->preheader('Slot lama sudah bisa dipesan pelanggan lain')
                ->pill('Jadwal diubah', 'brand')
                ->title($name, match ($by) {
                    'customer' => 'Pelanggan mengubah jadwalnya. '.$visit['service'],
                    'owner' => 'Tim Anda memindah jadwal booking ini. '.$visit['service'],
                    default => $visit['service'],
                })
                ->formerly(isset($this->extra['old_date'])
                    ? $this->formatDate($this->extra['old_date']).' · '.($this->extra['old_range'] ?? $this->clock($this->extra['old_time'] ?? null)) : 'Jadwal lama')
                ->when($visit['date'], $visit['year'], $visit['start'], $visit['end'], framed: true)
                ->facts($code)
                ->small('Slot lama sudah bisa dipesan pelanggan lain.'),
            'completed' => Letter::fromBookQu("Booking selesai: {$name}, {$moment}")
                ->preheader($visit['service'])
                ->pill('✓ Selesai')
                ->title($name, $visit['service'])
                ->when($visit['date'], $visit['year'], $visit['start'], $visit['end'])
                ->facts($code),
            default => Letter::fromBookQu("Status booking berubah: {$name}, {$moment}")
                ->preheader($visit['service'])
                ->pill(BookingState::formatLabel((string) $booking->status), 'brand')
                ->title($name, $visit['service'])
                ->when($visit['date'], $visit['year'], $visit['start'], $visit['end'])
                ->facts($code),
        };

        return $letter->action('Buka booking', $this->ownerUrl($booking))->forOwners()->toMail();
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
