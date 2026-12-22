<?php

declare(strict_types=1);

namespace App\Actions\CustomerAccess;

use App\Actions\Schedule\ClaimSlots;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Payment;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Security replacement of a leaked customer link (FR-MANAGE-010, ADR-0006): every link and session
 * of the reservation stops working and one new link goes to the recorded recipient.
 */
final class ReplaceCustomerLink
{
    public function __construct(private RequestManagementDelivery $delivery) {}

    /** False, with every old link still valid, when the reservation has no recipient. */
    public function execute(Booking $booking): bool
    {
        return app(TenantContext::class)->run((int) $booking->idtenant, fn (): bool => DB::transaction(function () use ($booking): bool {
            ClaimSlots::lockTenant((int) $booking->idtenant);
            $booking->refresh();
            $subject = $booking->idpayment !== null ? Payment::findOrFail($booking->idpayment) : $booking;
            if (blank($subject instanceof Payment ? $subject->email_pembayar : $subject->email)) {
                return false;
            }

            // The delivery below records the new version, so its link is the only valid one.
            $subject->increment('customer_access_version');
            BookingLog::record($booking->id, 'link_replaced', 'Tautan pelanggan diganti. Tautan lama tidak berlaku lagi.');

            return $this->delivery->execute($subject, 'owner_replace');
        }));
    }
}
