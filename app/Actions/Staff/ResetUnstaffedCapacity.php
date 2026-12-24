<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Domain\Booking\BookingMode;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\ServiceCache;
use Illuminate\Support\Facades\DB;

/**
 * A private service takes parallel bookings only through its staff (BQ-194): when the last one is unlinked, a slot
 * holds one booking again. Call it inside the transaction that holds the tenant lock.
 */
final class ResetUnstaffedCapacity
{
    /** @param  array<int, int|string>  $serviceIds  services that just lost a staff member */
    public function execute(Tenant $tenant, array $serviceIds): void
    {
        $services = Service::where('idtenant', $tenant->id)->whereIn('id', $serviceIds)
            ->where('booking_mode', BookingMode::Private)->where('kapasitas', '>', 1)->whereDoesntHave('staff')->get();

        foreach ($services as $service) {
            $service->update(['kapasitas' => BookingMode::capacityFor(BookingMode::Private, null, false)]);
            DB::afterCommit(fn () => ServiceCache::forget((int) $tenant->id, (int) $service->id));
        }
    }
}
