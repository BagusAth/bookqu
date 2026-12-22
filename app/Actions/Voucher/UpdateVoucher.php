<?php

declare(strict_types=1);

namespace App\Actions\Voucher;

use App\Actions\Booking\BookingPricingReservations;
use App\Actions\Schedule\ClaimSlots;
use App\Models\Tenant;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateVoucher
{
    public function __construct(private BookingPricingReservations $reservations) {}

    /**
     * Update a promo of the tenant under the tenant lock. The discount cap, services and quiet hours
     * keep their stored value when the form leaves them out.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException when the quota is below the uses plus the active orders
     */
    public function execute(Tenant $tenant, int $voucherId, array $data): Voucher
    {
        $voucher = Voucher::where('idtenant', $tenant->id)->findOrFail($voucherId);

        DB::transaction(function () use ($tenant, $voucher, $data): void {
            ClaimSlots::lockTenant((int) $tenant->id);
            $voucher->refresh();
            $held = $this->reservations->held('voucher_id', $voucher->id);
            if (isset($data['usage_limit']) && (int) $data['usage_limit'] < $voucher->used_count + $held) {
                throw ValidationException::withMessages(['usage_limit' => 'Kuota lebih kecil dari pemakaian dan pesanan aktif.']);
            }
            $quietHours = array_key_exists('valid_days', $data) || array_key_exists('valid_from_time', $data)
                ? CreateVoucher::quietHours($data) : [];
            $voucher->update($quietHours + [
                'code' => strtoupper($data['code']),
                'discount_type' => $data['discount_type'],
                'discount_value' => $data['discount_value'],
                'min_spending' => $data['min_order_amount'] ?? 0,
                'max_discount' => array_key_exists('max_discount_amount', $data)
                    ? $data['max_discount_amount']
                    : $voucher->max_discount,
                'usage_limit' => $data['usage_limit'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'applicable_services' => array_key_exists('applicable_services', $data)
                    ? CreateVoucher::applicableServices($data)
                    : $voucher->applicable_services,
                'is_active' => (bool) $data['is_active'],
            ]);
        });

        return $voucher;
    }
}
