<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Models\Payment;
use App\Support\Rupiah;

/**
 * What a customer payment holds besides the sessions, read from the breakdown frozen at checkout: add-ons and
 * the promo discount. The payment page and the invoice show the same lines. Older payments have none.
 */
final class GetPaymentExtras
{
    /** @return list<array{label: string, amount: string, discount: bool}> */
    public function execute(Payment $payment): array
    {
        $breakdown = $payment->price_breakdown;
        $extras = array_map(fn (array $item): array => [
            'label' => $item['name'].' × '.$item['quantity'],
            'amount' => Rupiah::format($item['amount']),
            'discount' => false,
        ], array_values($breakdown['add_ons'] ?? []));
        if (($breakdown['promo'] ?? null) !== null) {
            $extras[] = ['label' => 'Diskon promo', 'amount' => Rupiah::format(-$breakdown['promo']['discount']), 'discount' => true];
        }

        return $extras;
    }
}
