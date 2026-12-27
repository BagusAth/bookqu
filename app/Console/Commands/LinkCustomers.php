<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Customer\CustomerDirectory;
use App\Models\Booking;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Repairs bookings that a release from before the customers table wrote after a rollback. */
class LinkCustomers extends Command
{
    protected $signature = 'customers:link';

    protected $description = 'Link bookings without a customer to their customer row; safe to run again.';

    public function handle(TenantContext $context): int
    {
        $linked = 0;
        foreach (DB::table('bookings')->whereNull('idcustomer')->select(['id', 'idtenant'])->lazyById(500) as $row) {
            $context->run((int) $row->idtenant, fn () => DB::transaction(fn () => CustomerDirectory::link(Booking::query()->findOrFail($row->id))));
            $linked++;
        }

        $this->info("{$linked} booking dikaitkan ke pelanggannya.");

        return self::SUCCESS;
    }
}
