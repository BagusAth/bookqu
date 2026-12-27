<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Domain\Customer\CustomerIdentity;
use App\Models\Customer;
use App\Models\Tenant;
use App\Support\TenantContext;

class SaveCustomerNote
{
    /**
     * Save the owner's internal note about a customer of this business.
     */
    public function execute(Tenant $tenant, string $customerIdentifier, ?string $notes): Customer
    {
        app(TenantContext::class)->setTenantId($tenant->id);

        $customer = Customer::query()->where('idtenant', $tenant->id)
            ->where('identity', CustomerIdentity::normalize($customerIdentifier))->whereHas('bookings')->first();
        if ($customer === null) {
            abort(403, 'Akses tidak diizinkan.');
        }
        $customer->update(['notes' => $notes ?? '']);

        return $customer;
    }
}
