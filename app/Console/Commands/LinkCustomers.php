<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Customer\CustomerDirectory;
use App\Domain\Customer\CustomerIdentity;
use App\Models\Booking;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Repairs what the previous release wrote after a rollback: bookings without a customer and notes in the former table. */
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

        DB::table('customer_notes')->orderBy('id')->each(function (object $note): void {
            DB::table('customers')->where('idtenant', $note->idtenant)->where('identity', CustomerIdentity::normalize((string) $note->customer_identifier))
                ->whereNull('notes')->update(['notes' => $note->notes]);
        });
        $this->info("{$linked} booking dikaitkan ke pelanggannya.");

        return self::SUCCESS;
    }
}
