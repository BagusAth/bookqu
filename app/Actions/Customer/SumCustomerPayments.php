<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Domain\Booking\BookingState;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What each customer has paid (owner-portal.md §3 rule 8, AC-PLG-02): the amounts of successful
 * booking payments, each payment counted once, for bookings that were not cancelled or left unpaid.
 */
class SumCustomerPayments
{
    /** Booking states whose payment counts as spent by the customer. */
    public const COUNTED_STATES = [BookingState::STATUS_PAID, BookingState::STATUS_COMPLETED, 'no_show'];

    /**
     * @param  list<int>  $customerIds
     * @return array<int, float> customer id => amount paid
     */
    public function execute(int $tenantId, array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        return $this->query($tenantId, $customerIds)->pluck('total_spent', 'idcustomer')
            ->map(fn ($spent): float => (float) $spent)->all();
    }

    /** @param list<int>|null $customerIds */
    public function query(int $tenantId, ?array $customerIds = null): Builder
    {
        // DISTINCT: a payment for several slots counts once.
        $paidOnce = DB::table('bookings')
            ->join('payments', 'payments.id', '=', 'bookings.idpayment')
            ->where('bookings.idtenant', $tenantId)
            ->where('payments.idtenant', $tenantId)
            ->where('payments.tipe', 'booking')
            ->where('payments.status', 'sukses')
            ->whereIn('bookings.status', self::COUNTED_STATES)
            ->when($customerIds !== null, fn (Builder $query) => $query->whereIn('bookings.idcustomer', $customerIds))
            ->distinct()->select(['bookings.idcustomer', 'payments.id AS payment_id', 'payments.jumlah AS amount']);

        return DB::query()->fromSub($paidOnce, 'paid_once')
            ->select('idcustomer')->selectRaw('SUM(amount) AS total_spent')->groupBy('idcustomer');
    }
}
