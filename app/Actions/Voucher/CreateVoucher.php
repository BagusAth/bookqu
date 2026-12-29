<?php

declare(strict_types=1);

namespace App\Actions\Voucher;

use App\Models\Tenant;
use App\Models\Voucher;

class CreateVoucher
{
    /**
     * Create a promo of the tenant. An absent `is_active` means active; an empty one means inactive.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(Tenant $tenant, array $data): Voucher
    {
        return Voucher::create(self::quietHours($data) + [
            'idtenant' => $tenant->id,
            'code' => strtoupper($data['code']),
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'min_spending' => $data['min_order_amount'] ?? 0,
            'max_discount' => $data['max_discount_amount'] ?? null,
            'usage_limit' => $data['usage_limit'] ?? null,
            'used_count' => 0,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'applicable_services' => self::applicableServices($data),
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
        ]);
    }

    /**
     * Stored form of the promo's services: comma-separated ids, or "all".
     *
     * @param  array<string, mixed>  $data
     */
    public static function applicableServices(array $data): string
    {
        return ($data['service_scope'] ?? null) !== 'all' && ! empty($data['applicable_services']) ? implode(',', $data['applicable_services']) : 'all';
    }

    /**
     * Stored form of the optional day and time limits (FR-VOUCHER-006).
     *
     * @param  array<string, mixed>  $data
     * @return array{valid_days: ?string, valid_from_time: ?string, valid_until_time: ?string}
     */
    public static function quietHours(array $data): array
    {
        $days = array_values(array_unique(array_map('intval', $data['valid_days'] ?? [])));
        sort($days);

        return [
            'valid_days' => $days === [] ? null : implode(',', $days),
            'valid_from_time' => $data['valid_from_time'] ?? null,
            'valid_until_time' => $data['valid_until_time'] ?? null,
        ];
    }
}
