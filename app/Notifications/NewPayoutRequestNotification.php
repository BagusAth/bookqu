<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Actions\CustomerAccess\CustomerAccessLinks;
use App\Models\OwnerPayout;
use App\Support\Rupiah;
use Illuminate\Notifications\Notification;

class NewPayoutRequestNotification extends Notification
{
    public function __construct(
        public OwnerPayout $payout,
        public ?string $tenantName = null
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $amountFormatted = Rupiah::format($this->payout->jumlah);
        $tenantDisplay = $this->tenantName ?? ('Tenant #'.$this->payout->idtenant);

        return [
            'event_type' => 'new_payout_request',
            'title' => 'Pengajuan pencairan baru',
            'message' => "{$tenantDisplay} mengajukan pencairan {$amountFormatted}.",
            'payout_id' => $this->payout->id,
            'tenant_id' => $this->payout->idtenant,
            'jumlah' => (float) $this->payout->jumlah,
            // Sent during the owner's request: build the stored link from APP_URL, not the Host header (BQ-173).
            'url' => app(CustomerAccessLinks::class)->canonical('/admin/payouts?status=pending'),
            'icon' => 'banknotes',
            'badge_color' => 'indigo',
        ];
    }
}
