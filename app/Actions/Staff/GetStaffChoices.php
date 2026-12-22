<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Actions\Subscription\TenantHasFeature;
use App\Domain\Booking\StaffRoster;
use App\Models\Asset;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Tenant;
use App\Support\TenantContext;
use Carbon\Carbon;

/**
 * The staff a customer may choose for a service: only on a plan with `choose-staff` (D-032 point 5). Every
 * submitted staff id is checked against this list, so a person of another business, another service, outside the
 * plan limit or switched off is refused the same way.
 */
final class GetStaffChoices
{
    public function __construct(private TenantHasFeature $hasFeature, private TenantContext $tenantContext) {}

    /** @return list<array{id: int, name: string, image_url: ?string}> */
    public function execute(Tenant $tenant, Service $service): array
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $members = StaffRoster::forService((int) $tenant->id, (int) $service->id, $today, $today)->members;
        if ($members === [] || ! $this->hasFeature->execute($tenant, 'choose-staff')) {
            return [];
        }
        $images = $this->tenantContext->run((int) $tenant->id, fn () => Asset::where('idtenant', $tenant->id)
            ->whereIn('file_path', array_filter(array_map(fn (Staff $staff): ?string => $staff->image_path, $members)))->get()->keyBy('file_path'));

        return array_map(fn (Staff $staff): array => [
            'id' => (int) $staff->id,
            'name' => $staff->name,
            'image_url' => $images->get((string) $staff->image_path)?->url,
        ], $members);
    }

    /** The chosen person when the customer may choose them, or null for anyone. */
    public function accept(Tenant $tenant, Service $service, mixed $staffId): ?int
    {
        $id = is_scalar($staffId) ? (int) $staffId : 0;

        return $id > 0 && in_array($id, array_column($this->execute($tenant, $service), 'id'), true) ? $id : null;
    }
}
