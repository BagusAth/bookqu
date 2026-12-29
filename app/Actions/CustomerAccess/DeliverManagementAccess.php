<?php

namespace App\Actions\CustomerAccess;

use App\Actions\Payment\SaveRefundAccount;
use App\Actions\Schedule\ClaimSlots;
use App\Domain\Booking\BookingRules;
use App\Domain\CustomerAccess\AccessContext;
use App\Domain\CustomerAccess\AccessOperation;
use App\Domain\CustomerAccess\AccessProfile;
use App\Domain\Notifications\ReviewRequest;
use App\Domain\Notifications\SessionReminder;
use App\Domain\Payment\RefundRequestState;
use App\Mail\BookingCancelledMail;
use App\Mail\BookingConfirmedMail;
use App\Mail\BookingGroupInvoiceMail;
use App\Mail\BookingReminderMail;
use App\Mail\BookingRescheduledMail;
use App\Mail\LatePaymentMail;
use App\Mail\RefundRequestedMail;
use App\Mail\ReviewRequestMail;
use App\Models\Booking;
use App\Models\CustomerAccessDelivery;
use App\Models\CustomerAccessGrant;
use App\Models\Refund;
use App\Models\RefundRequest;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

final class DeliverManagementAccess
{
    public function execute(int $deliveryId): void
    {
        // scope-bypass: trusted queue carries only a delivery id; validate its tenant/family under lock before minting.
        $delivery = CustomerAccessDelivery::withoutGlobalScopes()->findOrFail($deliveryId);
        $mail = app(TenantContext::class)->run((int) $delivery->idtenant, fn (): ?array => DB::transaction(function () use ($delivery): ?array {
            ClaimSlots::lockTenant((int) $delivery->idtenant);
            $delivery->refresh();
            if ($delivery->sent_at !== null || $delivery->attempts >= 3) {
                return null;
            }
            $snapshot = new CustomerAccessGrant([
                'idtenant' => $delivery->idtenant, 'payment_id' => $delivery->payment_id,
                'booking_id' => $delivery->booking_id, 'booking_ids' => $delivery->booking_ids,
                'family_version' => $delivery->family_version, 'profile' => AccessProfile::Management,
            ]);
            $context = app(LoadAccessSubject::class)->execute($snapshot);
            if ($delivery->source_grant_id !== null) {
                $source = app(ResolveCustomerAccess::class)->execute((int) $delivery->source_grant_id);
                abort_unless($source->allows(AccessOperation::Reschedule, $context->payment, $context->bookings->first()), 404);
            }
            // A reminder that waited in the queue is dropped when nothing is left of tomorrow to remind of.
            $reminded = $delivery->reason === RequestManagementDelivery::REMINDER
                ? $context->bookings->filter(fn (Booking $booking): bool => SessionReminder::covers($booking))->values()
                : null;
            if ($reminded !== null && ($reminded->isEmpty() || BookingRules::hasUndecidedRequest($reminded->firstOrFail()))) {
                return null;
            }
            if (! $this->stillTrue($delivery->reason, $context)) {
                return null;
            }
            abort_if(config('mail.default') === 'log', 503);
            $subject = $context->payment ?? $context->bookings->first();
            $issued = app(IssueCustomerAccess::class)->execute($subject, AccessProfile::Management, $delivery->recipient);
            $delivery->increment('attempts');
            $url = app(CustomerAccessLinks::class)->entry($issued);
            if ($reminded !== null) {
                return [$delivery->recipient, new BookingReminderMail($reminded->load(['tenant', 'layanan']), $url, $context->payment)];
            }
            $message = match ($delivery->reason) {
                RequestManagementDelivery::CANCELLED => new BookingCancelledMail($context->bookings->firstOrFail(), $url),
                RequestManagementDelivery::REVIEW => new ReviewRequestMail($context->bookings, $url, $context->payment),
                RequestManagementDelivery::REFUND_REQUESTED => new RefundRequestedMail($context->payment ?? abort(404), $context->bookings, $url),
                RequestManagementDelivery::REFUND_OWED => new LatePaymentMail($context->payment ?? abort(404), $context->bookings,
                    Refund::where('payment_id', $context->payment->id)->firstOrFail(), $url),
                'rescheduled' => new BookingRescheduledMail($context->bookings->first()->load(['tenant.user', 'layanan', 'payment']), $url, $context->bookings->count() > 1 ? $context->bookings : null),
                default => $context->payment === null ? new BookingConfirmedMail($context->bookings->first()->load(['tenant.user', 'layanan']), $url) : new BookingGroupInvoiceMail($context->payment, $context->bookings->load(['tenant.user', 'layanan']), $url),
            };

            return [$delivery->recipient, $message];
        }));
        if ($mail === null) {
            return;
        }
        Mail::to($mail[0])->send($mail[1]);
        $delivery->update(['sent_at' => now()]);
    }

    /** A mail that waited in the queue is dropped when what it says has been overtaken. */
    private function stillTrue(string $reason, AccessContext $context): bool
    {
        $paymentId = $context->payment?->id;

        return match ($reason) {
            RequestManagementDelivery::REFUND_REQUESTED => RefundRequest::where('idpayment', $paymentId)->where('status', RefundRequestState::Open->value)->exists(),
            RequestManagementDelivery::REFUND_OWED => ($refund = Refund::where('payment_id', $paymentId)->first()) !== null && SaveRefundAccount::awaitsAccount($refund),
            RequestManagementDelivery::REVIEW => ReviewRequest::waits($context->bookings),
            default => true,
        };
    }
}
