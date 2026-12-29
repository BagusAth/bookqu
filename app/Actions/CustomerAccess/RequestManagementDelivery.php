<?php

namespace App\Actions\CustomerAccess;

use App\Actions\Schedule\ClaimSlots;
use App\Domain\CustomerAccess\AccessContext;
use App\Jobs\SendManagementAccess;
use App\Models\Booking;
use App\Models\CustomerAccessDelivery;
use App\Models\Payment;
use App\Support\TenantContext;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class RequestManagementDelivery
{
    /** The reminder of tomorrow's sessions (BQ-207). */
    public const REMINDER = 'reminder';

    /** Money that goes back and still needs the customer's account: paid too late, or cancelled by the business (D-047). */
    public const REFUND_OWED = 'refund_owed';

    public const CANCELLED = 'cancelled';

    /** The customer asked for a refund and the business has yet to answer. */
    public const REFUND_REQUESTED = 'refund_requested';

    /** The day after a completed session (D-047). */
    public const REVIEW = 'review';

    /**
     * @param  (Closure(): void)|null  $onQueueFailure  runs after commit when the job could not be queued
     */
    public function execute(Payment|Booking $subject, string $reason, ?AccessContext $source = null, ?Closure $onQueueFailure = null): bool
    {
        return app(TenantContext::class)->run((int) $subject->idtenant, fn (): bool => DB::transaction(function () use ($subject, $reason, $source, $onQueueFailure): bool {
            $tenantId = (int) $subject->idtenant;
            ClaimSlots::lockTenant($tenantId);
            $subject->refresh();
            abort_unless((int) $subject->idtenant === $tenantId, 404);
            if ($subject instanceof Booking && $subject->idpayment !== null) {
                $subject = Payment::findOrFail($subject->idpayment);
            }
            if ($subject instanceof Payment) {
                $bookings = app(LoadAccessSubject::class)->paymentBookings($subject);
            } else {
                $bookings = collect([$subject]);
            }
            abort_if($bookings->isEmpty() || $bookings->contains(fn (Booking $booking) => (int) $booking->idtenant !== (int) $subject->idtenant), 404);
            $recipient = $source?->grant->recipient ?? ($subject instanceof Payment ? $subject->email_pembayar : $subject->email);
            if (! $recipient) {
                return false;
            }
            $delivery = CustomerAccessDelivery::create([
                'idtenant' => $subject->idtenant,
                'payment_id' => $subject instanceof Payment ? $subject->id : null,
                'booking_id' => $subject instanceof Booking ? $subject->id : null,
                'source_grant_id' => $source?->grant->id,
                'family_version' => (int) $subject->customer_access_version,
                'booking_ids' => $bookings->pluck('id')->map(fn ($id) => (int) $id)->all(),
                'recipient' => $recipient,
                'reason' => $reason,
            ]);
            DB::afterCommit(function () use ($delivery, $onQueueFailure): void {
                try {
                    SendManagementAccess::dispatch((int) $delivery->id);
                } catch (\Throwable) {
                    Log::warning('Customer access delivery failed after commit', ['delivery_id' => $delivery->id]);
                    if ($onQueueFailure !== null) {
                        $onQueueFailure();
                    }
                }
            });

            return true;
        }));
    }
}
