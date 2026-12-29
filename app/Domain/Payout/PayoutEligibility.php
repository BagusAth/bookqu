<?php

declare(strict_types=1);

namespace App\Domain\Payout;

use App\Models\OwnerPayout;
use App\Models\Tenant;
use App\Models\TenantPayoutAccount;
use App\Models\User;
use App\Support\TenantContext;

class PayoutEligibility
{
    public const REASON_NO_BALANCE = 'Saldo belum tersedia untuk dicairkan.';

    public const REASON_NO_ACCOUNT = 'Tambahkan rekening pencairan terlebih dahulu.';

    public const REASON_IN_PROGRESS = 'Masih ada pengajuan pencairan yang sedang diproses. Tunggu sampai selesai sebelum mengajukan lagi.';

    /**
     * Compute all eligibility rejection reasons in strict priority order.
     *
     * @return array<int, string>
     */
    public static function reasons(Tenant $tenant, ?User $user = null): array
    {
        $reasons = [];
        $owner = $user ?? ($tenant->user instanceof User ? $tenant->user : null);

        // 1. Email verification
        if ($owner && ! $owner->hasVerifiedEmail()) {
            $reasons[] = 'Verifikasi email Anda terlebih dahulu.';
        }

        // 2. Business profile completeness (namabisnis, slug, jenisbisnis, nomorhp)
        $isProfileComplete = (bool) (
            ! empty($tenant->namabisnis) &&
            ! empty($tenant->slug) &&
            ! empty($tenant->jenisbisnis) &&
            ! empty($tenant->nomorhp)
        );
        if (! $isProfileComplete) {
            $reasons[] = 'Lengkapi profil bisnis terlebih dahulu.';
        }

        // 3. Payment mode
        if (($tenant->payment_mode ?? 'platform') !== 'platform') {
            $reasons[] = 'Pencairan hanya tersedia untuk mode pembayaran platform.';
        }

        // 4. Available balance
        if ((float) $tenant->saldo_platform <= 0) {
            $reasons[] = self::REASON_NO_BALANCE;
        }

        // 5. Open in-flight payouts (pending + approved) >= max_open
        $maxOpen = config('payouts.max_open');
        if ($maxOpen !== null && is_numeric($maxOpen)) {
            $openCount = app(TenantContext::class)->run((int) $tenant->id, fn (): int => OwnerPayout::query()
                ->where('idtenant', $tenant->id)
                ->whereIn('status', ['pending', 'approved'])
                ->count());
            if ($openCount >= (int) $maxOpen) {
                $reasons[] = self::REASON_IN_PROGRESS;
            }
        }

        // 6. Saved payout accounts exist
        $accountCount = app(TenantContext::class)->run((int) $tenant->id, fn (): int => TenantPayoutAccount::query()
            ->where('idtenant', $tenant->id)
            ->whereNull('deleted_at')
            ->count());
        if ($accountCount === 0) {
            $reasons[] = self::REASON_NO_ACCOUNT;
        }

        return $reasons;
    }

    public static function isEligible(Tenant $tenant, ?User $user = null): bool
    {
        return empty(self::reasons($tenant, $user));
    }
}
