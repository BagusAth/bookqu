<?php

declare(strict_types=1);

namespace App\Actions\Payout;

use App\Domain\Payment\PaymentState;
use App\Domain\Payout\PayoutState;
use App\Models\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The balance ledger of the Pembayaran page (owner-portal.md §8.12, AC-PAY-02). There is no ledger
 * table: every movement is read from the records whose writes change `tenants.saldo_platform`, so the
 * ledger total equals the balance by construction:
 *
 * - booking payment in, after fees: `TenantBalanceLedger::creditPaidBooking` (payments with `balance_credited_at`;
 *   `net_amount` is null for payments credited before the fees existed, which entered in full);
 * - refund out: `TenantBalanceLedger::debitRefund` (refunds of a credited payment, minus the fees BookQu returned);
 * - payout out: `RequestOwnerPayout` holds the amount when the payout is requested;
 * - payout returned: `ProcessOwnerPayout` gives it back when the payout is rejected or failed.
 *
 * `fees` is the part that explains a row: taken from a payment, or returned with a refund.
 */
class GetBalanceLedger
{
    public const PER_PAGE = 8;

    /**
     * @return array{rows: LengthAwarePaginator<int, object>, total: float}
     */
    public function execute(Tenant $tenant, string $pageName = 'mutasi'): array
    {
        $movements = $this->movements((int) $tenant->id);

        $rows = DB::query()->fromSub($movements, 'ledger')
            ->orderByDesc('occurred_at')
            ->orderByDesc('sort_key')
            ->paginate(self::PER_PAGE, ['*'], $pageName)
            ->withQueryString();
        $this->addBookingCodes((int) $tenant->id, $rows->getCollection());

        return [
            'rows' => $rows,
            'total' => round((float) DB::query()->fromSub($this->movements((int) $tenant->id), 'ledger')->sum('amount'), 2),
        ];
    }

    /**
     * The code of the first booking of each shown payment. Only the rows of one page are looked up: inside the
     * union the lookup ran for every payment of the business, once for the count and once more for the total.
     *
     * @param  Collection<int, object>  $rows
     */
    private function addBookingCodes(int $tenantId, Collection $rows): void
    {
        $paymentIds = $rows->where('kind', 'payment')->map(fn (object $row): int => intdiv((int) $row->sort_key, 4))->values();
        if ($paymentIds->isEmpty()) {
            return;
        }

        $first = [];
        $keep = function (int $paymentId, object $booking) use (&$first): void {
            if (! isset($first[$paymentId]) || $booking->id < $first[$paymentId]->id) {
                $first[$paymentId] = $booking;
            }
        };
        foreach (DB::table('bookings')->where('idtenant', $tenantId)->whereIn('idpayment', $paymentIds)->get(['id', 'idpayment', 'booking_code']) as $booking) {
            $keep((int) $booking->idpayment, $booking);
        }
        // Older payments name their booking themselves.
        $named = DB::table('payments')->join('bookings', 'bookings.id', '=', 'payments.idbooking')
            ->where('payments.idtenant', $tenantId)->where('bookings.idtenant', $tenantId)->whereIn('payments.id', $paymentIds)
            ->get(['payments.id as payment_id', 'bookings.id', 'bookings.booking_code']);
        foreach ($named as $booking) {
            $keep((int) $booking->payment_id, $booking);
        }

        foreach ($rows->where('kind', 'payment') as $row) {
            $row->booking_code = $first[intdiv((int) $row->sort_key, 4)]->booking_code ?? null;
        }
    }

    private function movements(int $tenantId): Builder
    {
        $credits = DB::table('payments')
            ->where('payments.idtenant', $tenantId)
            ->where('payments.tipe', PaymentState::TIPE_BOOKING)
            ->whereNotNull('payments.balance_credited_at')
            ->selectRaw("'payment' AS kind, payments.balance_credited_at AS occurred_at, COALESCE(payments.net_amount, payments.jumlah) AS amount, payments.provider_fee + payments.platform_fee AS fees, NULL AS booking_code, payments.order_id AS reference, payments.id * 4 AS sort_key");

        $refunds = DB::table('refunds')
            ->join('payments', 'payments.id', '=', 'refunds.payment_id')
            ->leftJoin('bookings', 'bookings.id', '=', 'refunds.booking_id')
            ->where('payments.idtenant', $tenantId)
            ->whereNotNull('payments.balance_credited_at')
            ->selectRaw("'refund' AS kind, refunds.created_at AS occurred_at, COALESCE(refunds.fees_returned, 0) - refunds.jumlah AS amount, COALESCE(refunds.fees_returned, 0) AS fees, bookings.booking_code AS booking_code, payments.order_id AS reference, refunds.id * 4 + 1 AS sort_key");

        $payoutsOut = DB::table('owner_payouts')
            ->where('owner_payouts.idtenant', $tenantId)
            ->selectRaw("'payout' AS kind, COALESCE(owner_payouts.requested_at, owner_payouts.created_at) AS occurred_at, 0 - owner_payouts.jumlah AS amount, 0 AS fees, NULL AS booking_code, owner_payouts.bank_nama AS reference, owner_payouts.id * 4 + 2 AS sort_key");

        $payoutsBack = DB::table('owner_payouts')
            ->where('owner_payouts.idtenant', $tenantId)
            ->whereIn('owner_payouts.status', [PayoutState::REJECTED, PayoutState::FAILED])
            ->selectRaw("'payout_returned' AS kind, COALESCE(owner_payouts.processed_at, owner_payouts.updated_at) AS occurred_at, owner_payouts.jumlah AS amount, 0 AS fees, NULL AS booking_code, owner_payouts.bank_nama AS reference, owner_payouts.id * 4 + 3 AS sort_key");

        return $credits->unionAll($refunds)->unionAll($payoutsOut)->unionAll($payoutsBack);
    }
}
