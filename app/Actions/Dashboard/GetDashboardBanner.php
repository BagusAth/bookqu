<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Domain\Subscription\EntitlementRules;
use App\Domain\Subscription\SubscriptionState;
use App\Domain\Subscription\SubscriptionUsage;
use App\Domain\Team\TenantPermission;
use App\Models\Subscription;
use App\Models\Tenant;

/**
 * The one status banner of Beranda, about the plan only (owner-portal.md §8.1, AC-BRD-01). Missing slots and a missing
 * payout account are items of "Perlu Anda" (GetDashboardActions).
 */
final class GetDashboardBanner
{
    /** The status banner, in priority order; only the first that applies is shown (AC-BRD-01). */
    public const BANNERS = ['booking-quota-full', 'plan-ended', 'trial-ending', 'plan-ending', 'booking-limit'];

    /**
     * @return array<string, mixed>|null
     */
    public function execute(Tenant $tenant, ?Subscription $subscription, string $role): ?array
    {
        $canRenew = TenantPermission::allowsRole($role, 'subscription.manage');

        $quota = EntitlementRules::canCreateBooking($subscription, 0, 0);
        $used = $quota['isUnlimited'] ? 0 : SubscriptionUsage::countOnlineBookings((int) $tenant->id);
        if (! $quota['isUnlimited'] && $used >= $quota['maxBooking']) {
            return [
                'kind' => 'booking-quota-full', 'tone' => 'danger', 'used' => $used, 'max' => $quota['maxBooking'],
                'message' => 'Kuota '.$quota['maxBooking'].' booking online bulan ini sudah habis. Halaman booking mengarahkan pelanggan ke WhatsApp Anda sampai tanggal 1.',
                'action' => $canRenew ? ['label' => 'Upgrade ke Basic+', 'url' => route('owner.subscription')] : null,
                'note' => $canRenew ? null : 'Hubungi Pemilik bisnis untuk menaikkan paket.',
            ];
        }

        $endedAt = $subscription !== null && ! EntitlementRules::hasPaidPlan($subscription) ? SubscriptionState::periodEnd($subscription) : null;
        if ($endedAt !== null && $endedAt->isPast() && $endedAt->greaterThan(now()->subDays(14))) {
            return [
                'kind' => 'plan-ended', 'tone' => 'warning',
                'message' => 'Masa '.($subscription->status === SubscriptionState::STATUS_TRIAL || $subscription->langganan_mulai === null ? 'uji coba' : 'paket').' berakhir. Bisnis Anda sekarang memakai paket Basic; semua data dan pengaturan tetap tersimpan.',
                'action' => $canRenew ? ['label' => 'Lihat paket', 'url' => route('owner.subscription')] : null,
                'note' => null,
            ];
        }

        // D-032 point 12: from 7 days before the end, for a trial and for a paid plan.
        $end = EntitlementRules::hasPaidPlan($subscription) ? SubscriptionState::periodEnd($subscription) : null;
        $daysLeft = $end === null ? null : (int) now()->startOfDay()->diffInDays($end->copy()->startOfDay(), false);
        if ($daysLeft !== null && $daysLeft <= 7) {
            $isTrial = $subscription->status === SubscriptionState::STATUS_TRIAL;
            $when = $daysLeft <= 0 ? 'hari ini' : 'dalam '.$daysLeft.' hari';

            return [
                'kind' => $isTrial ? 'trial-ending' : 'plan-ending', 'tone' => 'warning',
                'message' => ($isTrial ? 'Masa uji coba' : 'Paket '.EntitlementRules::planLabel($subscription)).' berakhir '.$when
                    .'. Setelah itu bisnis Anda memakai paket Basic; semua data tetap tersimpan.',
                'action' => $canRenew ? ['label' => $isTrial ? 'Pilih paket' : 'Perpanjang paket', 'url' => route('owner.subscription')] : null,
                'note' => null,
            ];
        }

        if (! $quota['isUnlimited'] && $used * 100 >= $quota['maxBooking'] * 80) {
            return [
                'kind' => 'booking-limit', 'tone' => 'warning',
                'message' => 'Booking online bulan ini sudah '.$used.' dari '.$quota['maxBooking'].'. Naikkan paket agar tidak ada batas.',
                'action' => $canRenew ? ['label' => 'Lihat paket', 'url' => route('owner.subscription')] : null,
                'note' => null,
            ];
        }

        return null;
    }
}
