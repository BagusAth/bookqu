<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Domain\Subscription\EntitlementRules;
use App\Domain\Subscription\SubscriptionUsage;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\BookingQuotaNotification;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Tells the Pemilik once per month when 80% and when all of the online booking quota is used (D-032 point 16).
 * Called after a booking is confirmed; a failure never affects the booking.
 */
final class NotifyBookingQuota
{
    public function __construct(private TenantContext $tenantContext) {}

    public function execute(Tenant $tenant): void
    {
        try {
            $this->tenantContext->run((int) $tenant->id, fn () => $this->notify($tenant));
        } catch (\Throwable $exception) {
            Log::warning('Booking quota notice failed', ['tenant_id' => $tenant->id, 'exception_type' => $exception::class]);
        }
    }

    private function notify(Tenant $tenant): void
    {
        $quota = EntitlementRules::canCreateBooking(Subscription::with('plan')->latest('id')->first(), 0);
        $owner = $tenant->user;
        if ($quota['isUnlimited'] || ! $owner instanceof User) {
            return;
        }
        $limit = $quota['maxBooking'];
        $used = SubscriptionUsage::countOnlineBookings((int) $tenant->id);
        $level = match (true) {
            $used >= $limit => 'full',
            $used * 100 >= $limit * 80 => 'near',
            default => null,
        };
        if ($level === null) {
            return;
        }

        $first = DB::table('booking_quota_notices')->insertOrIgnore([
            'idtenant' => $tenant->id, 'month' => now('Asia/Jakarta')->format('Y-m'), 'level' => $level, 'created_at' => now(),
        ]);
        if ($first === 1) {
            $owner->notify(new BookingQuotaNotification($used, $limit));
        }
    }
}
