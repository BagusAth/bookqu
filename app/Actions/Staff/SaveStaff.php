<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Actions\Schedule\ClaimSlots;
use App\Domain\Subscription\EntitlementRules;
use App\Models\Asset;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates or edits a bookable staff member (D-032 point 9). The tenant lock makes two people being switched on at
 * once count each other against the plan limit. Existing bookings are never changed.
 */
final class SaveStaff
{
    /**
     * @param  array{name: string, image_asset_id: ?int, is_active: bool, service_ids: list<int>, working_hours: ?array<int, array{start: string, end: string}>}  $data
     *
     * @throws ValidationException
     */
    public function execute(Tenant $tenant, array $data, ?Staff $staff = null): Staff
    {
        abort_if($staff !== null && (int) $staff->idtenant !== (int) $tenant->id, 404);
        if ($data['working_hours'] === []) {
            throw ValidationException::withMessages(['hours' => 'Pilih minimal satu hari kerja.']);
        }

        return DB::transaction(function () use ($tenant, $data, $staff): Staff {
            ClaimSlots::lockTenant((int) $tenant->id);
            $staff?->refresh();

            if ($data['is_active'] && ! $staff?->is_active) {
                $subscription = Subscription::with('plan')->where('idtenant', $tenant->id)->latest('id')->first();
                $decision = EntitlementRules::canActivateStaff($subscription, Staff::where('idtenant', $tenant->id)->where('is_active', true)->count());
                if (! $decision['allowed']) {
                    throw ValidationException::withMessages(['is_active' => (string) $decision['message']]);
                }
            }
            if (Service::where('idtenant', $tenant->id)->whereIn('id', $data['service_ids'])->count() !== count($data['service_ids'])) {
                throw ValidationException::withMessages(['service_ids' => 'Layanan yang dipilih tidak tersedia. Muat ulang halaman dan coba lagi.']);
            }
            $asset = $data['image_asset_id'] === null ? null : Asset::where('idtenant', $tenant->id)->find($data['image_asset_id']);
            if ($data['image_asset_id'] !== null && $asset === null) {
                throw ValidationException::withMessages(['image_asset_id' => 'Pilih gambar dari galeri bisnis Anda.']);
            }

            $staff ??= new Staff(['idtenant' => $tenant->id, 'position' => 1 + (int) Staff::where('idtenant', $tenant->id)->max('position')]);
            $staff->fill([
                'name' => $data['name'],
                'image_path' => $asset?->file_path,
                'is_active' => $data['is_active'],
                'working_hours' => $data['working_hours'],
            ])->save();
            $changes = $staff->services()->sync($data['service_ids']);
            app(ResetUnstaffedCapacity::class)->execute($tenant, $changes['detached']);

            return $staff;
        });
    }
}
