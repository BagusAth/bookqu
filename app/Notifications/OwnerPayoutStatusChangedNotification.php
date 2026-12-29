<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Domain\Payout\PayoutState;
use App\Models\OwnerPayout;
use App\Support\Letter;
use App\Support\Rupiah;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OwnerPayoutStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public OwnerPayout $payout)
    {
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $status = (string) $this->payout->status;
        $channels = ['database'];

        if (in_array($status, [PayoutState::SUCCESS, PayoutState::REJECTED, PayoutState::FAILED], true)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $status = (string) $this->payout->status;
        $amount = Rupiah::format($this->payout->jumlah);
        $detail = match ($status) {
            PayoutState::SUCCESS => ' sudah ditransfer.'.($this->payout->transfer_reference ? ' Referensi '.$this->payout->transfer_reference.'.' : ''),
            PayoutState::REJECTED, PayoutState::FAILED => ' tidak ditransfer. Dana kembali ke saldo.'.($this->payout->rejection_reason ? ' Alasan: '.$this->payout->rejection_reason : ''),
            PayoutState::APPROVED => ' disetujui, transfer sedang diproses.',
            default => ' sedang diperiksa.',
        };

        return [
            'event_type' => 'payout_status',
            'title' => 'Pencairan '.mb_strtolower(PayoutState::ownerLabel($status)),
            'message' => $amount.$detail,
            'payout_id' => $this->payout->id,
            'status' => $status,
            'badge_color' => match (PayoutState::ownerTone($status)) {
                'danger' => 'red',
                'success' => 'emerald',
                default => 'amber',
            },
            'icon' => 'wallet',
            'url' => route('owner.payments', ['tab' => 'saldo']),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $status = (string) $this->payout->status;
        $amount = Rupiah::format($this->payout->jumlah);
        $label = PayoutState::ownerLabel($status);
        $number = (string) $this->payout->nomor_rekening;
        $account = $this->payout->bank_nama.' ••••'.substr($number, -4);
        $balance = route('owner.payments', ['tab' => 'saldo']);

        if (in_array($status, [PayoutState::REJECTED, PayoutState::FAILED], true)) {
            $letter = Letter::fromBookQu("Pencairan {$amount} ".mb_strtolower($label))
                ->preheader('Dana sudah kembali ke saldo Anda')
                ->pill($label, 'danger')
                ->title("{$amount} kembali ke saldo", "Pencairan ke {$account} tidak bisa diproses.");
            if ($this->payout->rejection_reason) {
                $letter->note('Alasan', (string) $this->payout->rejection_reason);
            }

            return $letter->action('Perbaiki rekening', route('owner.payments', ['tab' => 'rekening']))
                ->more('Lihat saldo', $balance)->forOwners()->toMail();
        }

        $isPaid = $status === PayoutState::SUCCESS;

        return Letter::fromBookQu("Pencairan {$amount} ".mb_strtolower($label))
            ->preheader("Ke {$account}")
            ->pill($label, $isPaid ? 'success' : 'brand')
            ->title($isPaid ? "{$amount} sudah ditransfer" : "Pencairan {$amount}", $isPaid ? null : 'Status pencairan Anda: '.mb_strtolower($label).'.')
            ->facts([
                'Rekening' => $account,
                'Atas nama' => $this->payout->nama_pemilik_rekening,
                'Referensi transfer' => $isPaid ? $this->payout->transfer_reference : null,
            ])
            ->action('Lihat saldo', $balance)->forOwners()->toMail();
    }
}
