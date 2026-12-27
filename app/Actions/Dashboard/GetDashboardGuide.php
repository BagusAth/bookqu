<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Actions\Schedule\GetAvailableSchedules;
use App\Actions\Schedule\GetSlotRunway;
use App\Models\Booking;
use App\Models\OpeningHour;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;

/**
 * The new owner guide of Beranda, shown in place of the day until it is done (AC-BRD-05).
 */
final class GetDashboardGuide
{
    public function __construct(private GetAvailableSchedules $availability) {}

    /**
     * The new owner guide (AC-BRD-05): null once all four steps were true, recorded so it never returns.
     *
     * @return array<string, mixed>|null
     */
    public function execute(Tenant $tenant, User $user): ?array
    {
        if ($tenant->owner_guide_completed_at !== null) {
            return null;
        }

        // The guide is for a new owner. A business that already has a booking would otherwise lose its
        // daily view to it, e.g. a tenant from before opening hours existed (T-04, approved by the Tech
        // Lead on 21 Nov 2026), so its guide counts as done.
        if (Booking::where('idtenant', $tenant->id)->exists()) {
            $tenant->forceFill(['owner_guide_completed_at' => Carbon::now()])->save();

            return null;
        }

        $profileDone = collect(['namabisnis', 'jenisbisnis', 'nomorhp', 'alamat'])
            ->every(fn (string $field): bool => trim((string) $tenant->{$field}) !== '');
        $serviceDone = Service::where('idtenant', $tenant->id)->exists();
        $slotsDone = OpeningHour::where('idtenant', $tenant->id)->exists() && $this->hasFreeSlotThisWeek($tenant);
        $linkDone = $tenant->booking_link_shared_at !== null;

        if ($profileDone && $serviceDone && $slotsDone && $linkDone) {
            $tenant->forceFill(['owner_guide_completed_at' => Carbon::now()])->save();

            return null;
        }

        // Only the owner of the business completes its profile (FR-TEAM-003); a member sees the step without a button.
        $ownsBusiness = (int) $tenant->iduser === (int) $user->id;
        $steps = [
            ['key' => 'profile', 'label' => 'Lengkapi profil bisnis', 'hint' => 'Nama bisnis, jenis bisnis, nomor HP dan alamat.', 'done' => $profileDone, 'event' => $ownsBusiness ? 'open-complete-profile' : null, 'url' => null],
            ['key' => 'service', 'label' => 'Tambah layanan pertama', 'hint' => 'Apa yang dipesan pelanggan, dengan harga dan durasinya.', 'done' => $serviceDone, 'event' => null, 'url' => route('owner.services.create')],
            ['key' => 'slots', 'label' => 'Atur jam buka dan buka slot', 'hint' => 'Pelanggan hanya bisa memilih slot yang terbuka.', 'done' => $slotsDone, 'event' => null, 'url' => route('owner.schedule')],
            ['key' => 'link', 'label' => 'Bagikan link booking', 'hint' => 'Salin atau bagikan link dari kartu di bawah.', 'done' => $linkDone, 'event' => null, 'url' => null],
        ];

        return ['steps' => $steps, 'done' => count(array_filter(array_column($steps, 'done')))];
    }

    /** The same seven days as the slot warning (GetSlotRunway): a slot nobody can book does not finish the step. */
    private function hasFreeSlotThisWeek(Tenant $tenant): bool
    {
        $today = Carbon::today('Asia/Jakarta');
        $services = Service::where('idtenant', $tenant->id)->where('is_active', true)->pluck('id')->map(fn (mixed $id): int => (int) $id)->values()->all();
        $days = $this->availability->getDateAvailabilityByService($tenant, $services, $today, $today->copy()->addDays(GetSlotRunway::WARNING_DAYS - 1));

        return array_any($days, fn (array $service): bool => array_any($service, fn (array $day): bool => $day['available_slots'] > 0));
    }
}
