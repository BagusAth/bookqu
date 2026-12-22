<?php

declare(strict_types=1);

namespace App\Actions\Report;

use Illuminate\Support\Facades\DB;

/**
 * Service names of one business by id, with the one label for money or bookings whose service is gone.
 */
final class ReportServiceNames
{
    public const NONE = 'Tanpa layanan';

    /**
     * @return array<int, string>
     */
    public function execute(int $tenantId): array
    {
        return DB::table('services')->where('idtenant', $tenantId)->pluck('namalayanan', 'id')
            ->mapWithKeys(fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }
}
