<?php

declare(strict_types=1);

namespace App\Actions\Payout;

use App\Domain\Payment\PaymentRules;
use App\Domain\Payment\PaymentState;
use App\Domain\Payment\RefundCause;
use App\Domain\Subscription\EntitlementRules;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\TenantContext;

/**
 * Platform balance movements caused by payments (BQ-015, ADR-0025 decisions 6 and 7). Called by the Payment
 * lifecycle inside its tenant-locked transaction. Each movement is guarded by its own column, written in the
 * same statement as its amounts: `payments.balance_credited_at` for the credit and its fees, and
 * `refunds.fees_returned` for the debit. A repeated call changes nothing.
 */
class TenantBalanceLedger
{
    public function __construct(private TenantContext $tenantContext) {}

    public function creditPaidBooking(Payment $payment): void
    {
        if ($payment->tipe !== PaymentState::TIPE_BOOKING || (float) $payment->jumlah <= 0) {
            return;
        }

        // The plan at this moment decides the platform fee; a later plan change never touches the stored fee.
        $platformFee = $this->tenantContext->run((int) $payment->idtenant, fn (): int => EntitlementRules::platformFee(
            Subscription::with('plan')->latest('id')->first()));
        $fees = PaymentRules::bookingFees((float) $payment->jumlah, $platformFee);

        $marked = Payment::query()
            ->whereKey($payment->id)
            ->whereNull('balance_credited_at')
            ->update(['balance_credited_at' => now()] + $fees);

        if ($marked === 1) {
            Tenant::query()->whereKey($payment->idtenant)->increment('saldo_platform', $fees['net_amount']);
        }
    }

    /**
     * The full refund leaves the balance. The fees of the payment come back only when BookQu caused the refund.
     */
    public function debitRefund(Payment $payment, Refund $refund): void
    {
        if ($payment->balance_credited_at === null) {
            return;
        }

        $returned = RefundCause::tryFrom((string) $refund->cause)?->returnsFees() === true
            ? (int) $payment->provider_fee + (int) $payment->platform_fee
            : 0;

        $marked = Refund::query()
            ->whereKey($refund->id)
            ->whereNull('fees_returned')
            ->update(['fees_returned' => $returned]);

        if ($marked === 1) {
            Tenant::query()->whereKey($payment->idtenant)->decrement('saldo_platform', round((float) $refund->jumlah - $returned, 2));
        }
    }
}
