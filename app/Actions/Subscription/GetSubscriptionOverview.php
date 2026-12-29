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
use App\Models\Staff;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\Rupiah;
use App\Support\StatusBadge;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetSubscriptionOverview
{
    private const BILLS_PER_PAGE = 10;

    /** Features an owner would notice when moving down, with the name used on the page. */
    private const COMPARED = [
        'customers' => 'Riwayat pelanggan', 'analytics' => 'Laporan dan ekspor', 'staff-reports' => 'Laporan per staf', 'promos' => 'Promo',
        'reviews' => 'Ulasan', 'units' => 'Unit bersama', 'add-ons' => 'Tambahan layanan', 'automation-basic' => 'Selesai otomatis',
        'integrations' => 'Google Calendar dan pengukuran', 'landing-page' => 'Halaman depan', 'custom-domain' => 'Domain sendiri', 'api' => 'API dan webhook',
    ];

    /**
     * Compute and aggregate subscription, plan, usage, limits, and payment history for a tenant.
     *
     * @return array{
     *     matrix: list<array{label: string, cells: array<string, string|bool>}>,
     *     timeline: list<array{label: string, at: float}>,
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
     *     history: LengthAwarePaginator<int, mixed>|list<array<string, mixed>>,
     *     openBill: array<string, mixed>|null
     * }
     */
    public function execute(?Tenant $tenant): array
    {
        if ($tenant === null) {
            return [
                'matrix' => app(GetPlanMatrix::class)->execute(),
                'timeline' => [],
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
                'canRedeemCode' => false,
                'earlyAccessOffer' => false,
                'statusLabel' => 'Gratis',
                'endDate' => null,
                'daysRemaining' => 0,
                'isFree' => true,
                'usage' => ['services' => ['used' => 0, 'limit' => 0], 'staff' => ['used' => 0, 'limit' => 0], 'bookings' => ['used' => 0, 'limit' => 0], 'team' => ['used' => 0, 'limit' => 0]],
                'history' => [],
                'openBill' => null,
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

        $bills = Payment::query()
            ->where('idtenant', $idtenant)
            ->where('tipe', 'subscription')
            ->with('plan')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
        $newestBill = (clone $bills)->first();

        // BQ-145 (owner-portal.md §8.15): status, end date, the three usage figures and billing rows.
        $activeStaff = Staff::where('idtenant', $idtenant)->where('is_active', true)->count();
        $teamUsed = app(ManageTeam::class)->seatsUsed($tenant);
        $periodEnd = $langgananaktif !== null ? SubscriptionState::periodEnd($langgananaktif)?->timezone('Asia/Jakarta') : null;

        return [
            'matrix' => app(GetPlanMatrix::class)->execute(),
            'timeline' => EntitlementRules::hasPaidPlan($langgananaktif) && $periodEnd !== null ? self::timeline($periodEnd) : [],
            'langgananaktif' => $langgananaktif,
            'statusLabel' => $this->statusLabel($langgananaktif),
            'endDate' => $periodEnd?->locale('id')->translatedFormat($periodEnd->isCurrentYear() ? 'j M' : 'j M Y'),
            'daysRemaining' => $langgananaktif !== null && EntitlementRules::hasPaidPlan($langgananaktif)
                ? SubscriptionState::daysUntilEnd($langgananaktif) ?? 0
                : 0,
            'isFree' => ! EntitlementRules::hasPaidPlan($langgananaktif),
            'usage' => [
                'staff' => ['used' => $activeStaff, 'limit' => EntitlementRules::staffLimit($langgananaktif)],
                'services' => ['used' => $jumlahlayanan, 'limit' => $serviceQuota['isUnlimited'] ? null : $maxlayanan],
                'bookings' => ['used' => $jumlahbookingbulanini, 'limit' => $bookingQuota['isUnlimited'] ? null : $maxbooking],
                'team' => ['used' => $teamUsed, 'limit' => EntitlementRules::teamLimit($langgananaktif)],
            ],
            'history' => $bills->paginate(self::BILLS_PER_PAGE, ['*'], 'tagihan')->withQueryString()->fragment('tagihan')->through(fn (Payment $payment): array => $this->historyRow($payment)),
            // The newest bill, while it waits for its payment.
            'openBill' => $newestBill?->status === PaymentState::STATUS_PENDING && (string) $newestBill->order_id !== '' ? $this->historyRow($newestBill) : null,
            'comparison' => $this->comparison($tenant, $langgananaktif, ['staff' => $activeStaff, 'services' => $jumlahlayanan]),
            'planLabel' => EntitlementRules::planLabel($langgananaktif),
            'canRedeemCode' => ! EntitlementRules::hasPaidPlan($langgananaktif) && $tenant->user?->trial_used_at === null,
            'earlyAccessOffer' => app(StartEarlyAccessTrial::class)->isOffered($tenant),
            'jumlahlayanan' => $jumlahlayanan,
            'jumlahbookingbulanini' => $jumlahbookingbulanini,
            'maxlayanan' => $maxlayanan,
            'maxbooking' => $maxbooking,
            'isunlimited' => $isunlimited,
            'persenlayanan' => $persenlayanan,
            'persenbooking' => $persenbooking,
            'statustrial' => $statustrial,
            'sisahari' => $sisahari,
        ];
    }

    /**
     * The stops from today to the end of the plan: days in the last week, weeks in the last month, otherwise the first of a month.
     * Each stands at its share of the days (`at`, percent); a stop whose name would touch the next one is left out.
     *
     * @return list<array{label: string, at: float}>
     */
    private static function timeline(CarbonInterface $end): array
    {
        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $last = CarbonImmutable::parse($end->toDateString(), 'Asia/Jakarta');
        $days = (int) $today->diffInDays($last);
        $write = fn (CarbonImmutable $day, string $format): string => $day->locale('id')->translatedFormat($format);
        if ($days <= 0) {
            return [['label' => 'Hari ini', 'at' => 0.0]];
        }

        [$first, $step, $format] = match (true) {
            $days <= 7 => [$today->addDay(), fn (CarbonImmutable $day): CarbonImmutable => $day->addDay(), 'D'],
            $days <= 35 => [$today->addWeek(), fn (CarbonImmutable $day): CarbonImmutable => $day->addWeek(), 'j M'],
            default => [$today->startOfMonth()->addMonth(), fn (CarbonImmutable $day): CarbonImmutable => $day->addMonth(), 'M'],
        };
        $stops = [];
        for ($day = $first; $day->lt($last); $day = $step($day)) {
            // The month the plan ends in is named by the last stop itself.
            if ($format !== 'M' || ! $day->isSameMonth($last)) {
                $stops[] = ['label' => $write($day, $format), 'at' => round($today->diffInDays($day) / $days * 100, 1)];
            }
        }
        $every = (int) ceil(count($stops) / 5);

        $line = [['label' => 'Hari ini', 'at' => 0.0]];
        foreach ($stops as $index => $stop) {
            if (($index + 1) % $every === 0 && $stop['at'] - end($line)['at'] >= 14 && $stop['at'] <= 80) {
                $line[] = $stop;
            }
        }

        return [...$line, ['label' => $write($last, 'j M'), 'at' => 100.0]];
    }

    /**
     * What a move to a lower plan changes, from config/plans.php: only what the present plan has, the losses first.
     *
     * @param  array{staff: int, services: int}  $used
     * @return list<array{label: string, now: string, then: string, lost: bool}>
     */
    private function changes(string $from, string $to, array $used): array
    {
        $amount = fn (string $key, string $name): string => match ($limit = PlanCapability::limit($key, $name)) {
            0 => 'Tanpa batas',
            default => 'Sampai '.$limit,
        };
        $seats = fn (string $key, string $role): string => match ($limit = config('plans.'.$key.'.team.'.$role)) {
            null => 'Tanpa batas',
            0 => 'Tidak ada',
            default => $limit.' akun',
        };
        $rows = [
            ['Booking online per bulan', $amount($from, 'bookings'), $amount($to, 'bookings')],
            ['Layanan', $amount($from, 'services'), $amount($to, 'services')],
            ['Staf', $amount($from, 'staff'), $amount($to, 'staff').($used['staff'] > PlanCapability::limit($to, 'staff') ? ', '.($used['staff'] - PlanCapability::limit($to, 'staff')).' dijeda' : '')],
            ['Akun Kasir', $seats($from, 'kasir'), $seats($to, 'kasir')],
            ['Akun Manajer', $seats($from, 'manajer'), $seats($to, 'manajer')],
            ['Biaya per transaksi online', Rupiah::format((int) config('plans.'.$from.'.platform_fee')), Rupiah::format((int) config('plans.'.$to.'.platform_fee'))],
        ];
        foreach (self::COMPARED as $feature => $label) {
            if (PlanCapability::has($from, $feature)) {
                $rows[] = [$label, 'Ada', PlanCapability::has($to, $feature) ? 'Tetap ada' : 'Tidak ada'];
            }
        }
        $rows = array_map(fn (array $row): array => ['label' => $row[0], 'now' => $row[1], 'then' => $row[2], 'lost' => $row[1] !== $row[2] && $row[2] !== 'Tetap ada'], $rows);
        $rows = array_values(array_filter($rows, fn (array $row): bool => $row['now'] !== 'Tidak ada'));
        usort($rows, fn (array $a, array $b): int => $b['lost'] <=> $a['lost']);

        return $rows;
    }

    /**
     * The plans on offer, cheapest first, with the price this business pays.
     *
     * @param  array{staff: int, services: int}  $used
     * @return list<array{key: string, label: string, planId: int|null, price: float, listPrice: float, isFreePlan: bool, isCurrent: bool, action: string|null, isUpgrade: bool, changes: list<array{label: string, now: string, then: string, lost: bool}>}>
     */
    private function comparison(?Tenant $tenant, ?Subscription $current, array $used = ['staff' => 0, 'services' => 0]): array
    {
        $plans = Plan::query()->whereIn('namapaket', PlanCapability::sold())->get()->keyBy('namapaket');
        $currentKey = EntitlementRules::planKey($current);
        $successor = config('plans.'.$currentKey.'.moves_to');

        return array_map(function (string $key) use ($plans, $tenant, $current, $currentKey, $successor, $used): array {
            $plan = $plans->get($key);
            $isTrial = $current?->status === SubscriptionState::STATUS_TRIAL;
            $isUpgrade = PlanCapability::getPlanLevel($key) > PlanCapability::getPlanLevel($currentKey);

            return [
                'key' => $key,
                'label' => PlanCapability::label($key),
                'planId' => $plan?->id,
                'price' => $plan && $tenant ? PlanPricing::monthly($tenant, $plan, $current) : (float) ($plan->hargabulanan ?? 0),
                'listPrice' => (float) ($plan->hargabulanan ?? 0),
                'isFreePlan' => $plan === null || ! PlanCapability::isPurchasable($key),
                'isCurrent' => $key === $currentKey,
                'isUpgrade' => $isUpgrade,
                'changes' => PlanCapability::getPlanLevel($key) < PlanCapability::getPlanLevel($currentKey) ? $this->changes($currentKey, $key, $used) : [],
                'action' => match (true) {
                    $plan === null => null,
                    $key === $currentKey && $isTrial => 'Lanjutkan dengan '.PlanCapability::label($key),
                    $key === $currentKey, $key === $successor => 'Perpanjang',
                    $isUpgrade => 'Naik ke '.PlanCapability::label($key),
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
            'plan' => $payment->plan !== null ? PlanCapability::label((string) $payment->plan->getAttribute('namapaket')) : 'Paket',
            'date' => $date?->locale('id')->translatedFormat($date->isCurrentYear() ? 'j M' : 'j M Y'),
            'amount' => Rupiah::format($payment->jumlah),
            'status' => match ((string) $payment->status) {
                PaymentState::STATUS_PENDING => ['label' => 'Menunggu bayar', 'tone' => 'warning'],
                PaymentState::STATUS_GAGAL => ['label' => 'Tidak jadi dibayar', 'tone' => 'neutral'],
                default => array_combine(['label', 'tone'], StatusBadge::for('payment', (string) $payment->status)),
            },
            'invoiceUrl' => $payment->status === PaymentState::STATUS_SUKSES && $orderId !== '' ? route('owner.checkout.invoice', $orderId) : null,
            'payUrl' => $payment->status === PaymentState::STATUS_PENDING && $orderId !== '' ? route('owner.checkout.payment', $orderId) : null,
        ];
    }
}
