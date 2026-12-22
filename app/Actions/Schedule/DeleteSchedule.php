<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Actions\Booking\EvictStalePendingBookings;
use App\Domain\Booking\BookingRules;
use App\Domain\Schedule\ScheduleConflictRules;
use App\Models\Schedule;
use App\Models\Tenant;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DeleteSchedule
{
    public function __construct(
        protected EvictStalePendingBookings $evictStalePendingBookings,
    ) {}

    /**
     * Delete a schedule slot for a tenant.
     *
     * @return array{success: bool, error?: string, code?: int}
     */
    public function execute(Tenant $tenant, Schedule|int|string $schedule): array
    {
        return app(TenantContext::class)->run((int) $tenant->id, fn (): array => $this->deleteForTenant($tenant, $schedule));
    }

    /** @return array{success: bool, error?: string, code?: int} */
    private function deleteForTenant(Tenant $tenant, Schedule|int|string $schedule): array
    {
        $slot = $schedule instanceof Schedule
            ? $schedule
            : Schedule::findOrFail((int) $schedule);

        if ((int) $slot->idtenant !== (int) $tenant->id) {
            return [
                'success' => false,
                'error' => 'Slot tidak ditemukan untuk tenant ini.',
                'code' => 404,
            ];
        }

        $idlayanan = (int) $slot->idlayanan;
        $tanggal = $slot->tanggal instanceof Carbon
            ? $slot->tanggal->format('Y-m-d')
            : Carbon::parse($slot->tanggal)->format('Y-m-d');

        // Check and delete under the tenant lock so a concurrent claim cannot slip in between
        $refusal = null;
        try {
            $deleted = DB::transaction(function () use ($tenant, $slot, &$refusal): bool {
                ClaimSlots::lockTenant((int) $tenant->id);
                if (BookingRules::isSlotOccupied((int) $slot->id)) {
                    return false;
                }

                // Pending bookings that no longer hold the slot expire through the Payment
                // lifecycle first, so their payment is closed before the slot goes (BQ-107).
                $this->evictStalePendingBookings->execute((int) $slot->id);
                if (! ScheduleConflictRules::canDeleteSchedule($slot)) {
                    $refusal = [
                        'success' => false,
                        'error' => 'Slot ini punya riwayat pembayaran atau refund, jadi tidak bisa dihapus. Tutup slot ini agar tidak bisa dibooking lagi; riwayatnya tetap tersimpan.',
                        'code' => 422,
                    ];

                    return false;
                }
                $slot->delete();

                return true;
            });
        } catch (SlotClaimRefused) {
            $deleted = false;
        }

        if (! $deleted) {
            return $refusal ?? [
                'success' => false,
                'error' => 'Slot memiliki booking aktif.',
                'code' => 403,
            ];
        }

        return [
            'success' => true,
        ];
    }
}
