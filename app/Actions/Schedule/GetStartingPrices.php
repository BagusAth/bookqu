<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Domain\Schedule\PriceRules;
use App\Domain\Schedule\SlotPricing;
use App\Models\Service;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The lowest price of each service and whether a slot can cost more, for the public pages that name a
 * price before the customer chooses a day (FR-SCHEDULE-012).
 */
final class GetStartingPrices
{
    /**
     * @param  iterable<Service>  $services
     * @return array<int, array{price: int, varies: bool}>
     */
    public function execute(Tenant $tenant, iterable $services): array
    {
        $rules = PriceRules::forTenant($tenant);
        $ownPrices = DB::table('schedules')
            ->where('idtenant', $tenant->id)
            ->where('status', 'tersedia')
            ->where('tanggal', '>=', Carbon::today('Asia/Jakarta')->toDateString())
            ->whereNotNull('harga_override')
            ->groupBy('idlayanan')
            ->selectRaw('idlayanan, MIN(harga_override) AS lowest, MAX(harga_override) AS highest')
            ->get()->keyBy('idlayanan');

        $prices = [];
        foreach ($services as $service) {
            $own = $ownPrices->get($service->id);
            $prices[(int) $service->id] = SlotPricing::starting($service, $rules, $own === null ? [] : [(float) $own->lowest, (float) $own->highest]);
        }

        return $prices;
    }
}
