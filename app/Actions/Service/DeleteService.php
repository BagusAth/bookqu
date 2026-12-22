<?php

declare(strict_types=1);

namespace App\Actions\Service;

use App\Actions\Schedule\ClaimSlots;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\ServiceCache;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteService
{
    /**
     * Delete a service that has never been booked.
     *
     * @return string Name of the deleted service
     *
     * @throws ValidationException
     */
    public function execute(Tenant $tenant, Service|int|string $service): string
    {
        app(TenantContext::class)->setTenantId($tenant->id);

        $targetId = $service instanceof Service ? $service->id : (int) $service;
        $layanan = Service::query()
            ->where('idtenant', $tenant->id)
            ->findOrFail($targetId);
        $namalayanan = $layanan->namalayanan;

        DB::transaction(function () use ($tenant, $layanan, $namalayanan) {
            ClaimSlots::lockTenant((int) $tenant->id);

            // FR-SERVICE-006, AC-LYN-02: any booking, cancelled ones included, is history the service must keep.
            // Read after the lock, so a checkout that was still being committed counts too.
            if ($layanan->bookings()->exists()) {
                throw ValidationException::withMessages([
                    'error' => 'Layanan "'.$namalayanan.'" sudah pernah dibooking, jadi tidak bisa dihapus. Nonaktifkan layanan ini agar tidak bisa dibooking lagi; riwayatnya tetap tersimpan.',
                ]);
            }

            $layanan->additionalItems()->detach();
            $layanan->delete();
        });

        ServiceCache::forget($tenant->id, $targetId);

        return $namalayanan;
    }
}
