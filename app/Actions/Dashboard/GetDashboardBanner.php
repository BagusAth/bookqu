<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Actions\Schedule\GetSlotRunway;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Subscription\SubscriptionState;
use App\Domain\Subscription\SubscriptionUsage;
use App\Domain\Team\TenantPermission;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantPayoutAccount;
use Illuminate\Support\Facades\Route;

/**
 * The one status banner of Beranda (owner-portal.md §8.1, AC-BRD-01).
 */
final class GetDashboardBanner
{
    /** The status banner, in priority order; only the first that applies is shown (AC-BRD-01). */
    public const BANNERS = ['subscription-ended', 'trial-ending', 'slot-runway', 'payout-account', 'booking-limit'];

    public function __construct(private GetSlotRunway $getSlotRunway) {}

    /**
     * @return array<string, mixed>|null
     */
    public function execute(Tenant $tenant, ?Subscription $subscription, string $role): ?array
    {
        $canRenew = TenantPermission::allowsRole($role, 'subscription.manage');

        if (! EntitlementRules::hasEffectivePlan($subscription)) {
            return [
                'kind' => 'subscription-ended', 'tone' => 'danger',
                'message' => 'Langganan telah berakhir. Booking yang sudah ada tetap dapat dikelola.',
                'action' => $canRenew ? ['label' => 'Perpanjang langganan', 'url' => route('owner.subscription')] : null,
                'note' => $canRenew ? null : 'Hubungi Pemilik bisnis untuk memperpanjang paket.',
            ];
        }

        $trialDays = SubscriptionState::getRemainingTrialDays($subscription);
        if ($subscription?->status === SubscriptionState::STATUS_TRIAL && $trialDays <= 3) {
            return [
                'kind' => 'trial-ending', 'tone' => 'warning',
                'message' => 'Masa uji coba berakhir dalam '.$trialDays.' hari. Pilih paket agar booking online tetap berjalan.',
                'action' => $canRenew ? ['label' => 'Pilih paket', 'url' => route('owner.subscription')] : null,
                'note' => null,
            ];
        }

        // T-39: only a member who can open slots gets this banner; for a Kasir it had no action.
        $withoutSlots = TenantPermission::allowsRole($role, 'schedule.manage')
            ? collect($this->getSlotRunway->execute($tenant))->where('warning', true)
            : collect();
        if ($withoutSlots->isNotEmpty()) {
            return [
                'kind' => 'slot-runway', 'tone' => 'warning',
                'message' => $withoutSlots->count() === 1
                    ? 'Layanan "'.$withoutSlots->first()['service'].'" belum punya slot terbuka untuk 7 hari ke depan.'
                    : $withoutSlots->count().' layanan belum punya slot terbuka untuk 7 hari ke depan.',
                'action' => ['label' => 'Buka slot', 'url' => route('owner.schedule')],
                'note' => null,
            ];
        }

        if (TenantPermission::allowsRole($role, 'payouts.manage') && ! TenantPayoutAccount::where('idtenant', $tenant->id)->exists()) {
            return [
                'kind' => 'payout-account', 'tone' => 'info',
                'message' => 'Simpan rekening pencairan agar pendapatan booking online bisa dicairkan.',
                'action' => Route::has('owner.payments') ? ['label' => 'Simpan rekening', 'url' => route('owner.payments', ['tab' => 'rekening'])] : null,
                'note' => null,
            ];
        }

        $quota = EntitlementRules::canCreateBooking($subscription, 0, 0);
        if (! $quota['isUnlimited'] && $quota['maxBooking'] > 0) {
            $used = SubscriptionUsage::countMonthlyBookings((int) $tenant->id);
            if ($used * 100 >= $quota['maxBooking'] * 80) {
                return [
                    'kind' => 'booking-limit', 'tone' => 'warning',
                    'message' => 'Booking bulan ini sudah '.$used.' dari '.$quota['maxBooking'].'. Naikkan paket agar booking baru tetap diterima.',
                    'action' => $canRenew ? ['label' => 'Lihat paket', 'url' => route('owner.subscription')] : null,
                    'note' => null,
                ];
            }
        }

        return null;
    }
}
