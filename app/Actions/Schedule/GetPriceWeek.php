<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Domain\Schedule\PriceRules;
use App\Domain\Schedule\SlotPricing;
use App\Models\OpeningHour;
use App\Models\PeakHourRule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\Rupiah;
use Illuminate\Support\Collection;

/**
 * Harga tab of Jam Buka & Harga (owner-portal §8.8): what a customer pays for one service on each of the coming seven
 * days. Every amount comes from SlotPricing (FR-SCHEDULE-012); this class only compares and labels them.
 */
class GetPriceWeek
{
    public function __construct(private DescribeOwnerSlots $describe) {}

    /**
     * @return array{service: Service, days: list<array<string, mixed>>, own: array{count: int, text: ?string}}
     */
    public function execute(Tenant $tenant, Service $service): array
    {
        $period = SlotPeriod::from(null);
        $slots = $this->describe->read($tenant, collect([$service]), $period->from, $period->to);
        $closed = $this->describe->closedDates($tenant, $period->from, $period->to);
        $view = collect($this->describe->execute($tenant, $slots, $closed, $this->describe->states($tenant, $slots, $closed)));
        $rules = PriceRules::forTenant($tenant, $period->from->toDateString(), $period->to->toDateString());
        $dayRules = new PriceRules($rules->weekendType, $rules->weekendValue, [], $rules->specialPrices);
        $openDays = OpeningHour::where('idtenant', $tenant->id)->distinct()->pluck('day_of_week')->all();
        $withSlots = $view->where('state', 'open')->pluck('date')->unique()->all();

        $days = array_map(function (array $day) use ($service, $rules, $dayRules, $closed, $openDays, $withSlots): array {
            $price = SlotPricing::price($service, $day['date'], '00:00', null, $dayRules);
            // The dearest hour of the day always starts where one of the peak rules starts.
            $highest = max([$price['price'], ...array_map(fn (array $rule): int => SlotPricing::price($service, $day['date'], $rule['starts_at'], null, $rules)['price'], $rules->peakRules)]);
            $weekday = (int) date('N', (int) strtotime($day['date']));

            return $day + [
                'closed' => $closed[$day['date']] ?? ($openDays !== [] && ! in_array($weekday, $openDays) && ! in_array($day['date'], $withSlots, true) ? 'Tidak buka' : null),
                'price' => $price['price'],
                'priceLabel' => Rupiah::format($price['price']),
                'short' => self::short($price['price']),
                'change' => self::change((int) round($price['base']), $price['price']),
                'raised' => $price['price'] > (int) round($price['base']),
                'reason' => match ($price['source']) {
                    'special_date' => 'Tanggal khusus', 'weekend' => 'Akhir pekan', default => null,
                },
                'highest' => $highest > $price['price'] ? $highest : null,
                'highestShort' => self::short($highest),
                'highestLabel' => $highest > $price['price'] ? Rupiah::format($highest) : null,
            ];
        }, $period->days());

        return ['service' => $service, 'days' => self::withHeights($days, (int) round((float) $service->harga)), 'own' => self::ownPrices($view->where('special', true)->where('state', 'open'))];
    }

    /**
     * The weekend rule that is in force. A stored rule that SlotPricing does not apply (a value of 0) reads as no rule,
     * so the card, the form and the price say the same.
     *
     * @return array{type: 'none'|'multiplier'|'fixed', value: ?float}
     */
    public static function weekendRule(Tenant $tenant): array
    {
        $type = $tenant->weekend_price_type;
        $value = $tenant->weekend_price_value === null ? null : (float) $tenant->weekend_price_value;

        return in_array($type, ['multiplier', 'fixed'], true) && SlotPricing::weekendPrice(0.0, $type, $value) !== null
            ? ['type' => $type, 'value' => $value] : ['type' => 'none', 'value' => null];
    }

    /** What the weekend rule says now, in one line. */
    public static function weekendLabel(Tenant $tenant): string
    {
        ['type' => $type, 'value' => $value] = self::weekendRule($tenant);
        $percent = (int) round(((float) $value - 1) * 100);

        return match (true) {
            $type === 'fixed' => 'Sabtu dan Minggu '.Rupiah::format($value),
            $type === 'multiplier' && $percent !== 0 => 'Sabtu dan Minggu '.($percent > 0 ? 'naik ' : 'turun ').abs($percent).'%',
            default => 'Sabtu dan Minggu sama seperti hari lain',
        };
    }

    /**
     * The hours of a day the peak rules touch, as a small bar per hour. Without rules it is an example.
     *
     * @param  Collection<int, PeakHourRule>  $rules
     * @return array{example: bool, from: int, hours: list<bool>}
     */
    public static function peakHours(Collection $rules): array
    {
        $minutes = fn (string $time): int => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
        $ranges = $rules->isEmpty() ? [[16 * 60, 19 * 60]]
            : $rules->map(fn (PeakHourRule $rule): array => [$minutes((string) $rule->starts_at), $minutes((string) $rule->ends_at)])->all();
        $from = intdiv(min(9 * 60, ...array_column($ranges, 0)), 60);
        $to = (int) ceil(max(20 * 60, ...array_column($ranges, 1)) / 60);

        return [
            'example' => $rules->isEmpty(),
            'from' => $from,
            'hours' => array_map(fn (int $hour): bool => array_any($ranges, fn (array $range): bool => $range[0] < ($hour + 1) * 60 && $range[1] > $hour * 60), range($from, $to - 1)),
        ];
    }

    /** For the narrow bars of a phone: 200rb, 1,25jt. */
    private static function short(int $price): string
    {
        [$amount, $unit] = $price >= 1_000_000 ? [$price / 1_000_000, 'jt'] : ($price >= 1000 ? [$price / 1000, 'rb'] : [$price, '']);

        return rtrim(rtrim(number_format($amount, 2, ',', '.'), '0'), ',').$unit;
    }

    private static function change(int $base, int $price): ?string
    {
        if ($price === $base) {
            return null;
        }
        $percent = $base > 0 ? (int) round(($price - $base) / $base * 100) : 0;

        return $percent === 0 || abs($percent) > 999 ? ($price > $base ? '+' : '−').Rupiah::format(abs($price - $base)) : ($percent > 0 ? '+' : '−').abs($percent).'%';
    }

    /**
     * Heights in percent. The bars start at half of the lowest price, so a rise of ten percent can still be seen.
     *
     * @param  list<array<string, mixed>>  $days
     * @return list<array<string, mixed>>
     */
    private static function withHeights(array $days, int $base): array
    {
        $prices = [$base];
        foreach ($days as $day) {
            array_push($prices, $day['price'], $day['highest'] ?? $day['price']);
        }
        [$low, $high] = [min($prices), max($prices)];
        $height = fn (int $price): int => $high === $low ? 70 : (int) round(($price - $low / 2) / ($high - $low / 2) * 100);

        return array_map(fn (array $day): array => $day + [
            'height' => $height($day['highest'] ?? $day['price']),
            'peakPart' => $height($day['highest'] ?? $day['price']) - $height($day['price']),
            'risePart' => max(0, $height($day['price']) - $height($base)),
        ], $days);
    }

    /**
     * Free slots with a price of their own: the rules leave them alone, so the owner should know.
     *
     * @param  Collection<int, array<string, mixed>>  $slots
     * @return array{count: int, text: ?string}
     */
    private static function ownPrices(Collection $slots): array
    {
        $first = $slots->first();
        $when = fn (array $slot): string => $slot['dock']['dateLabel'].' pukul '.$slot['start'];

        return ['count' => $slots->count(), 'text' => match (true) {
            $first === null => null,
            $slots->count() === 1 => 'Slot '.$when($first).' memakai harga khusus '.$first['price'].', jadi tidak ikut aturan harga.',
            default => $slots->count().' slot kosong memakai harga khusus, jadi tidak ikut aturan harga. Terdekat '.$when($first).', '.$first['price'].'.',
        }];
    }
}
