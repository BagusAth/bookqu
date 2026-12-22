<?php

declare(strict_types=1);

namespace App\Domain\Subscription;

use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Models\Booking;
use App\Models\Service;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

final class SubscriptionUsage
{
    /**
     * Calculate percentage safely (0 - 100).
     */
    public static function calculatePercentage(int $used, int $limit, bool $isUnlimited = false): int
    {
        if ($isUnlimited || $limit <= 0) {
            return 0;
        }

        return (int) min(100, round(($used / $limit) * 100));
    }

    /**
     * Count services currently active or belonging to the tenant.
     */
    public static function countServices(int $tenantId): int
    {
        return app(TenantContext::class)->run($tenantId, fn (): int => Service::count());
    }

    /**
     * Online bookings created in the current calendar month that count toward the quota (ADR-0025 decision 5):
     * paid, completed and no-show. Walk-ins and cancelled bookings never count.
     *
     * @param  bool  $withHolds  also count unpaid bookings that still hold their slot, used when a customer books
     */
    public static function countOnlineBookings(int $tenantId, bool $withHolds = false): int
    {
        $month = Carbon::now('Asia/Jakarta')->startOfMonth()->setTimezone((string) config('app.timezone'));

        return app(TenantContext::class)->run($tenantId, fn (): int => Booking::query()
            ->where('created_at', '>=', $month)
            ->whereDoesntHave('payment', fn (Builder $payment) => $payment->where('order_id', 'like', 'WLK-%'))
            ->where(fn (Builder $query) => $query
                ->whereIn('status', [BookingState::STATUS_PAID, BookingState::STATUS_COMPLETED, BookingState::STATUS_NO_SHOW])
                ->when($withHolds, fn (Builder $open) => $open->orWhere(fn (Builder $hold) => BookingRules::applyOccupiesSlotCondition($hold->where('status', BookingState::STATUS_PENDING)))))
            ->count());
    }
}
