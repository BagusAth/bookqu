<?php

namespace App\Actions\Booking;

use App\Domain\Booking\BookingPricing;
use App\Domain\Schedule\PriceRules;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use Illuminate\Support\Collection;

final class QuoteReschedule
{
    /**
     * @param  Collection<int, Booking>  $group  every booking that moves, earliest first
     * @param  array<int, non-empty-list<Schedule>>  $runs  the new slots per start slot id
     * @return array<int, array{price: int, price_difference: ?int}> totals per start slot id
     */
    public function execute(Collection $group, Tenant $tenant, Service $service, string $date, array $runs, ?string $lastDate = null): array
    {
        $booking = $group->firstOrFail();
        $payment = $booking->payment;
        $previous = null;
        if ($payment instanceof Payment && (int) $payment->idtenant === (int) $tenant->id) {
            $breakdown = $payment->price_breakdown;
            if ($group->count() > 1) {
                $previous = (int) ($breakdown['base_subtotal'] ?? $payment->jumlah);
            } else {
                $originalSlot = (int) (count($breakdown['lines'] ?? []) === 1
                    ? $breakdown['lines'][0]['schedule_id'] : $booking->idschedule);
                $previous = BookingPricing::frozenSlotAmount($payment, $originalSlot) ?? (int) $payment->jumlah;
            }
        }

        $slots = collect($runs)->flatten(1)->unique('id');
        $quote = BookingPricing::quote($service, $slots, PriceRules::forTenant($tenant, $date, $lastDate ?? $date), max(1, (int) $booking->peserta));
        $amounts = array_column($quote['lines'], 'amount', 'schedule_id');

        return array_map(function (array $run) use ($amounts, $previous): array {
            $price = (int) array_sum(array_map(fn (Schedule $slot): int => $amounts[(int) $slot->id], $run));

            return ['price' => $price, 'price_difference' => $previous === null ? null : $price - $previous];
        }, $runs);
    }
}
