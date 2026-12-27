<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\Refund;
use App\Models\RefundRequest;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class RefundTeamNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $idtenant, public int $subjectId, public string $event)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->title())->line($this->title().' #'.$this->subjectId)
            ->action('Buka booking', $this->url($this->booking()));
    }

    public function toArray(object $notifiable): array
    {
        $booking = $this->booking();
        $who = $booking === null ? null : $booking->namapelanggan.', '.($booking->layanan->namalayanan ?? 'layanan').' '.Carbon::parse($booking->tanggalbooking)->locale('id')->translatedFormat('j M Y');

        return [
            'event_type' => $this->event, 'title' => $this->title(), 'booking_id' => $booking?->id, 'url' => $this->url($booking),
            'message' => $who === null ? 'Nomor '.$this->subjectId.'.' : match ($this->event) {
                'refund_request' => $who.'. Terima atau tolak permintaannya.',
                'refund_reminder' => $who.'. Pelanggan masih menunggu jawaban Anda.',
                'refund_processed' => $who.'. Dana sudah ditransfer ke pelanggan.',
                default => $who.'. Dana belum sampai ke pelanggan.',
            },
        ];
    }

    /** The subject is a refund request, or the refund itself once BookQu has handled the transfer. */
    private function booking(): ?Booking
    {
        return app(TenantContext::class)->run($this->idtenant, function (): ?Booking {
            $bookingId = in_array($this->event, ['refund_request', 'refund_reminder'], true)
                ? RefundRequest::find($this->subjectId)?->booking_id
                : Refund::find($this->subjectId)?->booking_id;

            return $bookingId === null ? null : Booking::with('layanan')->find($bookingId);
        });
    }

    private function url(?Booking $booking): string
    {
        return route('owner.bookings', $booking === null ? [] : ['panel' => $booking->id]);
    }

    private function title(): string
    {
        return match ($this->event) {
            'refund_request' => 'Permintaan refund baru',
            'refund_reminder' => 'Permintaan refund menunggu keputusan',
            'refund_processed' => 'Refund telah diproses',
            default => 'Transfer refund gagal',
        };
    }
}
