<?php

declare(strict_types=1);

namespace App\Support;

use App\Domain\Payment\PaymentRules;
use App\Domain\Payment\PaymentState;
use App\Models\Payment;

/**
 * What the owner reads below the amount the customer paid: the fees taken and what entered the balance
 * (D-032 point 8). Empty for money that never entered the balance (walk-in, free, paid at the business).
 */
final class PaymentFeeLines
{
    /** @return list<array{label: string, amount: string}> */
    public static function for(Payment $payment): array
    {
        if ($payment->balance_credited_at === null) {
            return [];
        }

        $lines = [];
        if ((int) $payment->provider_fee > 0) {
            $lines[] = [
                'label' => PaymentRules::providerOf($payment) === PaymentState::METODE_SINGAPAY ? 'Biaya SingaPay' : 'Biaya pembayaran online',
                'amount' => '−'.Rupiah::format($payment->provider_fee),
            ];
        }
        if ((int) $payment->platform_fee > 0) {
            $lines[] = ['label' => 'Biaya platform', 'amount' => '−'.Rupiah::format($payment->platform_fee)];
        }
        $lines[] = ['label' => 'Masuk saldo', 'amount' => Rupiah::format($payment->net_amount ?? $payment->jumlah)];

        return $lines;
    }
}
