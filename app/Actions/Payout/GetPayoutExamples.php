<?php

declare(strict_types=1);

namespace App\Actions\Payout;

use App\Domain\Payment\PaymentRules;
use App\Support\Rupiah;

/**
 * What an owner receives from one online booking payment, for the price slider on the public home.
 * The amounts come from the same rule as a real payment, so the page never calculates a fee itself.
 */
final class GetPayoutExamples
{
    private const int LOWEST = 25_000;

    private const int HIGHEST = 500_000;

    private const int STEP = 25_000;

    /**
     * One example per price, first with the platform fee of Basic and then without it (Basic+ and Premium).
     *
     * @return list<array{price: string, basic: array{net: int, provider_fee: string, platform_fee: string}, paid: array{net: int, provider_fee: string, platform_fee: string}}>
     */
    public function execute(): array
    {
        return array_map(fn (int $price): array => [
            'price' => Rupiah::format($price),
            'basic' => $this->example($price, (int) config('plans.basic.platform_fee', 0)),
            'paid' => $this->example($price, (int) config('plans.basic-plus.platform_fee', 0)),
        ], range(self::LOWEST, self::HIGHEST, self::STEP));
    }

    /** @return array{net: int, provider_fee: string, platform_fee: string} */
    private function example(int $price, int $platformFee): array
    {
        $fees = PaymentRules::bookingFees($price, $platformFee);

        return [
            'net' => (int) $fees['net_amount'],
            'provider_fee' => Rupiah::format($fees['provider_fee']),
            'platform_fee' => Rupiah::format($fees['platform_fee']),
        ];
    }
}
