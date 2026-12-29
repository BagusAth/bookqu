<?php

namespace App\Notifications;

use App\Actions\Team\TeamNotificationAccess;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundRequest;
use App\Support\Letter;
use App\Support\Rupiah;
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
        $booking = $this->booking();
        $isRequest = in_array($this->event, ['refund_request', 'refund_reminder'], true);
        $request = $isRequest ? app(TenantContext::class)->run($this->idtenant, fn (): ?RefundRequest => RefundRequest::find($this->subjectId)) : null;
        $amount = app(TenantContext::class)->run($this->idtenant, fn (): mixed => $isRequest
            ? Payment::whereKey($request?->idpayment)->value('jumlah') : Refund::whereKey($this->subjectId)->value('jumlah'));
        $money = $amount === null || ! app(TeamNotificationAccess::class)->maySeeRevenue($notifiable) ? null : Rupiah::format($amount);
        $name = $booking === null ? 'Pelanggan' : $booking->namapelanggan;
        $visit = $booking === null ? null : $name.' · '.($booking->layanan->namalayanan ?? 'Layanan').', '
            .Carbon::parse($booking->tanggalbooking)->locale('id')->translatedFormat('D j M').' '.str_replace(':', '.', substr((string) $booking->jam, 0, 5));
        [$subject, $pill, $tone, $title] = match ($this->event) {
            'refund_request' => [$name.' meminta pengembalian dana', 'Menunggu jawaban Anda', 'warning', 'Permintaan pengembalian dana'],
            'refund_reminder' => [$name.' masih menunggu jawaban pengembalian dana', 'Masih menunggu jawaban Anda', 'warning', 'Permintaan pengembalian dana'],
            'refund_processed' => ['Pengembalian dana '.$name.' sudah ditransfer', 'Sudah ditransfer', 'success', 'Dana sampai ke pelanggan'],
            default => ['Transfer pengembalian dana '.$name.' gagal', 'Transfer gagal', 'danger', 'Dana belum sampai ke pelanggan'],
        };
        $letter = Letter::fromBookQu($subject.($isRequest && $money !== null ? ' '.$money : ''))
            ->pill($pill, $tone)->title($title, $visit);
        if ($request?->reason) {
            $letter->preheader('Alasan: '.$request->reason)->note('Alasan pelanggan', '“'.$request->reason.'”');
        }
        $letter->facts([
            $isRequest ? 'Sudah dibayar' : 'Jumlah' => $money,
            'Diajukan' => $request?->created_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M, H.i').($request?->created_at ? ' WIB' : ''),
        ])->action($isRequest ? 'Periksa dan jawab' : 'Buka booking', $this->url($booking))->forOwners();

        if ($this->event !== 'refund_processed') {
            $letter->small($isRequest ? 'Booking tetap berlaku sampai Anda menjawab.' : 'BookQu akan mencoba mentransfer lagi.');
        }

        return $letter->toMail();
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
