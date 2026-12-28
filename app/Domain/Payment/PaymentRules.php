<?php

declare(strict_types=1);

namespace App\Domain\Payment;

use App\Models\Payment;
use App\Models\Plan;
use Illuminate\Support\Carbon;

class PaymentRules
{
    /** How long after its deadline an unanswered payment is still asked about (ADR-0027). */
    public const PROVIDER_CHECK_HOURS = 24;

    private const FIRST_PROVIDER_CHECK_MINUTES = 5;

    private const LONGEST_PROVIDER_CHECK_MINUTES = 120;

    /**
     * Check if a payment has expired based on its expired_at timestamp.
     */
    public static function isExpired(Payment $payment): bool
    {
        return $payment->expired_at !== null && Carbon::parse($payment->expired_at)->lessThanOrEqualTo(now());
    }

    /**
     * Minutes a new payment of this purpose stays payable (ADR-0009 decision 1).
     */
    public static function deadlineMinutes(string $tipe): int
    {
        return $tipe === PaymentState::TIPE_SUBSCRIPTION
            ? (int) config('payment.deadline.subscription_minutes', 60)
            : (int) config('payment.deadline.booking_minutes', 15);
    }

    /**
     * The deadline for a payment created now; stored in `payments.expired_at` and
     * used for the provider link.
     */
    public static function deadlineFor(string $tipe): Carbon
    {
        return now()->addMinutes(self::deadlineMinutes($tipe));
    }

    /**
     * Grace after the deadline for a provider success already in flight.
     */
    public static function settlementMarginMinutes(): int
    {
        return (int) config('payment.deadline.settlement_margin_minutes', 2);
    }

    /**
     * Whole minutes left until the payment's deadline, at least one (for provider links).
     */
    public static function minutesUntilDeadline(Payment $payment): int
    {
        $deadline = $payment->expired_at ?? self::deadlineFor((string) $payment->tipe);

        return max(1, (int) ceil(now()->diffInSeconds($deadline, false) / 60));
    }

    /**
     * A pending payment past its deadline plus margin may be reclaimed (ADR-0009 decision 3).
     */
    public static function isReclaimable(Payment $payment): bool
    {
        return $payment->status === PaymentState::STATUS_PENDING
            && $payment->expired_at !== null
            && Carbon::parse($payment->expired_at)->addMinutes(self::settlementMarginMinutes())->isPast();
    }

    /**
     * When to ask the provider again about a payment past its deadline, or null when the window is over or
     * there is no provider page to ask about (ADR-0027). The pause grows with the age: 5 minutes at first, 2 hours at most.
     */
    public static function nextProviderCheck(Payment $payment): ?Carbon
    {
        if (! self::hasProvider($payment) || ! self::hasCheckout($payment) || $payment->expired_at === null) {
            return null;
        }

        $closedAt = Carbon::parse($payment->expired_at)->addMinutes(self::settlementMarginMinutes());
        $from = $closedAt->isFuture() ? $closedAt : now();
        $age = (int) $closedAt->diffInMinutes($from);

        return $age >= self::PROVIDER_CHECK_HOURS * 60 ? null
            : $from->copy()->addMinutes(min(self::LONGEST_PROVIDER_CHECK_MINUTES, max(self::FIRST_PROVIDER_CHECK_MINUTES, $age)));
    }

    /** Whether the provider gave this payment a page to pay on; without one nobody can have paid. */
    public static function hasCheckout(Payment $payment): bool
    {
        return filled($payment->payment_url) || filled($payment->snap_token) || filled($payment->external_id);
    }

    /** Whether an online provider collects this payment (not free, cash or a walk-in). */
    public static function hasProvider(Payment $payment): bool
    {
        return in_array(self::providerOf($payment), [PaymentState::METODE_SINGAPAY, PaymentState::METODE_MIDTRANS], true);
    }

    public static function settlementCutoff(): Carbon
    {
        return now()->subMinutes(self::settlementMarginMinutes());
    }

    public static function hasProviderLink(Payment $payment): bool
    {
        return in_array($payment->provider, [PaymentState::METODE_SINGAPAY, PaymentState::METODE_MIDTRANS], true)
            || self::hasCheckout($payment);
    }

    /**
     * The provider that owns a payment: the only ownership rule (ADR-0007 decision 2).
     * Legacy rows without `provider` are inferred from `metode`; the migration
     * 2026_10_31_000001 backfills them.
     *
     * @return string `singapay`, `midtrans` or `manual` (free, cash, walk-in)
     */
    public static function providerOf(Payment $payment): string
    {
        $provider = strtolower(trim((string) $payment->provider));

        if ($provider !== '') {
            return $provider;
        }

        return match (strtolower(trim((string) $payment->metode))) {
            PaymentState::METODE_SINGAPAY => PaymentState::METODE_SINGAPAY,
            PaymentState::METODE_GRATIS => 'manual',
            PaymentState::METODE_CASH => filled($payment->payment_url) ? PaymentState::METODE_SINGAPAY
                : (self::hasProviderLink($payment) ? PaymentState::METODE_MIDTRANS : 'manual'),
            // Only SingaPay stores a hosted link; legacy `metode` may hold a payment type instead
            default => ! empty($payment->payment_url) ? PaymentState::METODE_SINGAPAY : PaymentState::METODE_MIDTRANS,
        };
    }

    /**
     * Whether a reported amount equals the stored amount to the rupiah.
     */
    public static function amountMatches(Payment $payment, string $reportedAmount): bool
    {
        if (! is_numeric($reportedAmount)) {
            return false;
        }

        return (int) round((float) $reportedAmount * 100) === (int) round((float) $payment->jumlah * 100);
    }

    /**
     * Check if a payment is still in a state where it can be processed.
     */
    public static function canProcess(Payment $payment): bool
    {
        return $payment->status === PaymentState::STATUS_PENDING && ! self::isExpired($payment);
    }

    /**
     * Verify Midtrans webhook SHA-512 signature. Without a server key nothing can be verified, so it fails.
     */
    public static function verifySignature(
        string $orderId,
        string $statusCode,
        string $grossAmount,
        string $serverKey,
        string $signatureKey
    ): bool {
        if (trim($serverKey) === '') {
            return false;
        }

        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expectedSignature, $signatureKey);
    }

    /**
     * Generate a booking order id: `<prefix>-<tenant>-YYYYMMDD-` plus 10 random characters, so two
     * checkouts of one tenant in the same second do not collide on the unique `payments.order_id`.
     */
    public static function generateOrderId(string $prefix, int $tenantId): string
    {
        return sprintf('%s-%d-%s-%s', $prefix, $tenantId, now()->format('Ymd'), self::randomOrderSuffix());
    }

    /**
     * Generate a subscription order id: `BQ-YYYYMMDD-` plus 10 random characters (SEC-7).
     *
     * The suffix is random, not the next number of the day: two owners checking out at the same moment can no
     * longer get the same id (the unique index on `payments.order_id` would reject the second one), and an id
     * does not reveal the ids of other payments. 32^10 suffixes per day make a collision negligible.
     */
    public static function generateSubscriptionOrderId(): string
    {
        return 'BQ-'.now()->format('Ymd').'-'.self::randomOrderSuffix();
    }

    private static function randomOrderSuffix(): string
    {
        $alphabet = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
        $suffix = '';

        for ($i = 0; $i < 10; $i++) {
            $suffix .= $alphabet[random_int(0, 31)];
        }

        return $suffix;
    }

    /** Fee of the payment provider in whole rupiah, rounded up (ADR-0025 decision 6). */
    public static function providerFee(float $amount): int
    {
        // Rounded first, so 0.7% of 100.000 is 700 and not 701 through a floating-point remainder.
        return $amount <= 0 ? 0 : (int) ceil(round($amount * (float) config('payment.provider_fee_percent') / 100, 4));
    }

    /**
     * The fees of an online booking payment and what is left for the owner (ADR-0025 decision 6). A very small
     * payment never makes the owner owe money: the provider fee is taken first, then as much of the platform
     * fee as is left, so the net amount is at least 0.
     *
     * @return array{provider_fee: int, platform_fee: int, net_amount: float}
     */
    public static function bookingFees(float $amount, int $platformFee): array
    {
        $available = max(0, (int) floor($amount));
        $providerFee = min(self::providerFee($amount), $available);
        $platformFee = min(max(0, $platformFee), $available - $providerFee);

        return [
            'provider_fee' => $providerFee,
            'platform_fee' => $platformFee,
            'net_amount' => round($amount - $providerFee - $platformFee, 2),
        ];
    }

    /**
     * Whether the team may record this payment as received at the business: only a waiting payment that no
     * provider can still collect (ADR-0023), so the customer never pays twice.
     */
    public static function canSettleAtBusiness(Payment $payment): bool
    {
        return $payment->status === PaymentState::STATUS_PENDING && ! self::hasProviderLink($payment);
    }

    /**
     * An open payment of a booking the business recorded itself (`WLK-`): the customer pays there, so the customer
     * pages never offer to pay or cancel it.
     */
    public static function isPaidAtBusiness(Payment $payment): bool
    {
        return str_starts_with((string) $payment->order_id, 'WLK-') && self::canSettleAtBusiness($payment);
    }

    /**
     * Calculate subscription total amount including platform fee.
     *
     * @return array{plan_price: float, platform_fee: float, total: float}
     */
    public static function calculateSubscriptionPrice(Plan $plan, float $platformFee = 0.0): array
    {
        $planPrice = (float) $plan->hargabulanan;
        $total = max(0, $planPrice + $platformFee);

        return [
            'plan_price' => $planPrice,
            'platform_fee' => $platformFee,
            'total' => $total,
        ];
    }
}
