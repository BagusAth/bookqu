<?php

declare(strict_types=1);

namespace App\Actions\Voucher;

use App\Actions\Booking\BookingPricingReservations;
use App\Actions\Schedule\ClaimSlots;
use App\Models\Tenant;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteVoucher
{
    public function __construct(private BookingPricingReservations $reservations) {}

    /**
     * Delete a promo of the tenant that no active payment holds.
     *
     * @return string Code of the deleted promo
     *
     * @throws ValidationException when an active payment holds the promo
     */
    public function execute(Tenant $tenant, int $voucherId): string
    {
        $voucher = Voucher::where('idtenant', $tenant->id)->findOrFail($voucherId);
        $code = $voucher->code;

        DB::transaction(function () use ($tenant, $voucher): void {
            ClaimSlots::lockTenant((int) $tenant->id);
            if ($this->reservations->held('voucher_id', $voucher->id) > 0) {
                throw ValidationException::withMessages(['voucher' => 'Promo masih dipesan oleh pembayaran aktif.']);
            }
            $voucher->delete();
        });

        return $code;
    }
}
