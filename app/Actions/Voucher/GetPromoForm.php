<?php

declare(strict_types=1);

namespace App\Actions\Voucher;

use App\Actions\Report\GetReportOccupancy;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\Voucher;
use Carbon\Carbon;

/** Prepares the page that creates or changes one promo (owner-portal.md §8.10). */
class GetPromoForm
{
    public function __construct(private GetVouchersPage $page) {}

    /**
     * @param  bool  $quiet  start from the quietest day and hour of the last 30 days (D-026)
     * @return array{promo: ?Voucher, values: array<string, mixed>, scope: string, services: list<array{id: int, name: string, price: int}>, quiet: ?array{day: string, dayName: string, hour: string}}
     */
    public function execute(Tenant $tenant, ?Voucher $promo = null, bool $quiet = false): array
    {
        $values = $promo === null ? [
            'code' => '', 'discount_type' => 'percentage', 'discount_value' => '', 'min_order_amount' => '', 'max_discount_amount' => '',
            'usage_limit' => '', 'start_date' => '', 'end_date' => '', 'is_active' => '1', 'applicable_services' => [], 'valid_days' => [],
            'valid_from_time' => '', 'valid_until_time' => '',
        ] : [
            'code' => (string) $promo->code,
            'discount_type' => (string) $promo->discount_type,
            'discount_value' => self::number($promo->discount_value),
            'min_order_amount' => self::number($promo->min_spending),
            'max_discount_amount' => self::number($promo->max_discount),
            'usage_limit' => $promo->usage_limit > 0 ? (string) $promo->usage_limit : '',
            'start_date' => $promo->start_date ? Carbon::parse($promo->start_date)->toDateString() : '',
            'end_date' => $promo->end_date ? Carbon::parse($promo->end_date)->toDateString() : '',
            'is_active' => $promo->is_active ? '1' : '0',
            'applicable_services' => self::ids($promo->applicable_services),
            'valid_days' => self::ids($promo->valid_days),
            'valid_from_time' => substr((string) $promo->valid_from_time, 0, 5),
            'valid_until_time' => substr((string) $promo->valid_until_time, 0, 5),
        ];

        $suggestion = $quiet && $promo === null ? $this->page->quietest($tenant) : null;
        if ($suggestion !== null) {
            $hour = (int) $suggestion['hour'];
            $values = array_replace($values, [
                'valid_days' => [(string) array_search($suggestion['day'], GetReportOccupancy::DAYS, true)],
                'valid_from_time' => sprintf('%02d:00', $hour),
                'valid_until_time' => $hour >= 22 ? '23:55' : sprintf('%02d:00', $hour + 2),
            ]);
        }

        return [
            'promo' => $promo,
            'values' => $values,
            // A promo for services that are all gone stays one for chosen services, so saving asks for a choice.
            'scope' => $values['applicable_services'] === [] ? 'all' : 'some',
            'services' => Service::where('idtenant', $tenant->id)->orderBy('namalayanan')->get(['id', 'namalayanan', 'harga'])
                ->map(fn (Service $service): array => ['id' => (int) $service->id, 'name' => (string) $service->namalayanan, 'price' => (int) $service->harga])->values()->all(),
            'quiet' => $suggestion,
        ];
    }

    private static function number(mixed $value): string
    {
        return $value === null || (float) $value === 0.0 ? '' : rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }

    /** @return list<string> */
    private static function ids(mixed $value): array
    {
        return $value === null || $value === '' || $value === 'all' ? [] : array_values(array_map(strval(...), is_array($value) ? $value : explode(',', (string) $value)));
    }
}
