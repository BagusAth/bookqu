<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Actions\Team\ManageTeam;
use App\Domain\Payment\PaymentState;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Subscription\PlanCapability;
use App\Domain\Subscription\PlanPricing;
use App\Domain\Subscription\SubscriptionState;
use App\Domain\Subscription\SubscriptionUsage;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\Rupiah;
use App\Support\StatusBadge;
use App\Support\TenantContext;
use Illuminate\Support\Collection;

class GetSubscriptionOverview
{
    /**
     * Compute and aggregate subscription, plan, usage, limits, and payment history for a tenant.
     *
     * @return array{
     *     langgananaktif: ?Subscription,
     *     comparison: list<array<string, mixed>>,
     *     planLabel: string,
     *     jumlahlayanan: int,
     *     jumlahbookingbulanini: int,
     *     maxlayanan: int,
     *     maxbooking: int,
     *     isunlimited: bool,
     *     persenlayanan: int,
     *     persenbooking: int,
     *     statustrial: bool,
     *     sisahari: int,
     *     riwayatpembayaran: Collection<int, Payment>
     * }
     */
    public function execute(?Tenant $tenant): array
    {
        if ($tenant === null) {
            return [
                'langgananaktif' => null,
                'comparison' => $this->comparison(null, null),
                'planLabel' => PlanCapability::label(PlanCapability::BASIC),
                'jumlahlayanan' => 0,
                'jumlahbookingbulanini' => 0,
                'maxlayanan' => 0,
                'maxbooking' => 0,
                'isunlimited' => false,
                'persenlayanan' => 0,
                'persenbooking' => 0,
                'statustrial' => false,
                'sisahari' => 0,
                'riwayatpembayaran' => collect(),
                'canRedeemCode' => false,
                'statusLabel' => 'Gratis',
                'endDate' => null,
                'daysRemaining' => 0,
                'usage' => ['services' => ['used' => 0, 'limit' => 0], 'bookings' => ['used' => 0, 'limit' => 0], 'team' => ['used' => 0, 'limit' => 0]],
                'history' => [],
            ];
        }

        return app(TenantContext::class)->run((int) $tenant->id, fn (): array => $this->forTenant($tenant));
    }

    /** @return array<string, mixed> */
    private function forTenant(Tenant $tenant): array
    {
        $idtenant = $tenant->id;

        /** @var Subscription|null $langgananaktif */
        $langgananaktif = Subscription::query()
            ->where('idtenant', $idtenant)
            ->with('plan')
            ->latest('id')
            ->first();

        $jumlahlayanan = SubscriptionUsage::countServices($idtenant);
        $jumlahbookingbulanini = SubscriptionUsage::countOnlineBookings($idtenant);

        $isTrial = $langgananaktif !== null
            && $langgananaktif->status === SubscriptionState::STATUS_TRIAL
            && ! SubscriptionState::isExpired($langgananaktif);

        $serviceQuota = EntitlementRules::canCreateService($langgananaktif, 0);
        $bookingQuota = EntitlementRules::canCreateBooking($langgananaktif, 0);
        $maxlayanan = $serviceQuota['maxServices'];
        $maxbooking = $bookingQuota['maxBooking'];
        $isunlimited = $bookingQuota['isUnlimited'];

        $persenlayanan = SubscriptionUsage::calculatePercentage($jumlahlayanan, $maxlayanan, $serviceQuota['isUnlimited']);
        $persenbooking = SubscriptionUsage::calculatePercentage($jumlahbookingbulanini, $maxbooking, $bookingQuota['isUnlimited']);

        $sisahari = SubscriptionState::getRemainingTrialDays($langgananaktif);
        $statustrial = $isTrial && $langgananaktif?->trial_berakhir !== null;

        $riwayatpembayaran = Payment::query()
            ->where('idtenant', $idtenant)
            ->where('tipe', 'subscription')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        // BQ-145 (owner-portal.md §8.15): status, end date, the three usage figures and billing rows.
        $teamUsed = app(ManageTeam::class)->seatsUsed($tenant);
        $periodEnd = $langgananaktif !== null ? SubscriptionState::periodEnd($langgananaktif)?->timezone('Asia/Jakarta') : null;

        return [
            'langgananaktif' => $langgananaktif,
            'statusLabel' => $this->statusLabel($langgananaktif),
            'endDate' => $periodEnd?->locale('id')->translatedFormat($periodEnd->isCurrentYear() ? 'j M' : 'j M Y'),
            'daysRemaining' => $periodEnd !== null && EntitlementRules::hasPaidPlan($langgananaktif)
                ? (int) max(0, ceil(now()->diffInDays($periodEnd, false)))
                : 0,
            'usage' => [
                'services' => ['used' => $jumlahlayanan, 'limit' => $serviceQuota['isUnlimited'] ? null : $maxlayanan],
                'bookings' => ['used' => $jumlahbookingbulanini, 'limit' => $bookingQuota['isUnlimited'] ? null : $maxbooking],
                'team' => ['used' => $teamUsed, 'limit' => EntitlementRules::teamLimit($langgananaktif)],
            ],
            'history' => $riwayatpembayaran->map(fn (Payment $payment): array => $this->historyRow($payment))->values()->all(),
            'comparison' => $this->comparison($tenant, $langgananaktif),
            'planLabel' => EntitlementRules::planLabel($langgananaktif),
            'canRedeemCode' => ! EntitlementRules::hasPaidPlan($langgananaktif) && $tenant->user?->trial_used_at === null,
            'jumlahlayanan' => $jumlahlayanan,
            'jumlahbookingbulanini' => $jumlahbookingbulanini,
            'maxlayanan' => $maxlayanan,
            'maxbooking' => $maxbooking,
            'isunlimited' => $isunlimited,
            'persenlayanan' => $persenlayanan,
            'persenbooking' => $persenbooking,
            'statustrial' => $statustrial,
            'sisahari' => $sisahari,
            'riwayatpembayaran' => $riwayatpembayaran,
        ];
    }

    /**
     * The plans on offer, cheapest first, with the price this business pays.
     *
     * @return list<array{key: string, label: string, planId: int|null, price: float, listPrice: float, isCurrent: bool, action: string|null, isUpgrade: bool}>
     */
    private function comparison(?Tenant $tenant, ?Subscription $current): array
    {
        $plans = Plan::query()->whereIn('namapaket', PlanCapability::sold())->get()->keyBy('namapaket');
        $currentKey = EntitlementRules::planKey($current);
        $successor = config('plans.'.$currentKey.'.moves_to');

        return array_map(function (string $key) use ($plans, $tenant, $current, $currentKey, $successor): array {
            $plan = $plans->get($key);
            $isTrial = $current?->status === SubscriptionState::STATUS_TRIAL;
            $isUpgrade = PlanCapability::getPlanLevel($key) > PlanCapability::getPlanLevel($currentKey);

            return [
                'key' => $key,
                'label' => PlanCapability::label($key),
                'planId' => $plan?->id,
                'price' => $plan && $tenant ? PlanPricing::monthly($tenant, $plan, $current) : (float) ($plan->hargabulanan ?? 0),
                'listPrice' => (float) ($plan->hargabulanan ?? 0),
                'isCurrent' => $key === $currentKey,
                'isUpgrade' => $isUpgrade,
                'action' => match (true) {
                    $plan === null => null,
                    $key === $currentKey && $isTrial => 'Lanjutkan dengan '.PlanCapability::label($key),
                    $key === $currentKey, $key === $successor => 'Perpanjang',
                    $isUpgrade => 'Upgrade ke '.PlanCapability::label($key),
                    default => 'Pindah ke '.PlanCapability::label($key),
                },
            ];
        }, PlanCapability::sold());
    }

    private function statusLabel(?Subscription $subscription): string
    {
        if (! EntitlementRules::hasPaidPlan($subscription)) {
            return 'Gratis';
        }

        return $subscription?->status === SubscriptionState::STATUS_TRIAL ? 'Uji coba' : 'Aktif';
    }

    /**
     * A billing row: the invoice of a paid plan, or "Bayar sekarang" while the payment is open (§8.15).
     *
     * @return array<string, mixed>
     */
    private function historyRow(Payment $payment): array
    {
        $orderId = (string) $payment->order_id;

        $date = $payment->created_at?->timezone('Asia/Jakarta')->locale('id');

        return [
            'orderId' => $orderId,
            'date' => $date?->locale('id')->translatedFormat($date->isCurrentYear() ? 'j M' : 'j M Y'),
            'amount' => Rupiah::format($payment->jumlah),
            'status' => array_combine(['label', 'tone'], StatusBadge::for('payment', (string) $payment->status)),
            'invoiceUrl' => $payment->status === PaymentState::STATUS_SUKSES && $orderId !== '' ? route('owner.checkout.invoice', $orderId) : null,
            'payUrl' => $payment->status === PaymentState::STATUS_PENDING && $orderId !== '' ? route('owner.checkout.payment', $orderId) : null,
        ];
    }
}
