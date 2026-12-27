<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Domain\Schedule\PriceRules;
use App\Domain\Schedule\ShiftHours;
use App\Domain\Schedule\SlotPricing;
use App\Models\OpeningHour;
use App\Models\OwnerBlockedDate;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\DateIs;
use Carbon\Carbon;

/**
 * Price simulator (FR-SCHEDULE-012, AC-JBH-02): the price of each hour of a date for a service,
 * from the same rule the quote and the charge use. Hours follow the day's opening hours. A day off
 * has no prices, except those of the slots the owner opened on it by hand (BQ-191).
 */
class SimulateSlotPrices
{
    /** The business opens on this weekday. */
    public const STATUS_OPEN = 'open';

    /** A weekly day off; `hours` holds only the slots opened on that date. */
    public const STATUS_CLOSED = 'closed';

    /** The owner closed this date, so customers cannot book any slot of it. */
    public const STATUS_CLOSED_DATE = 'closed_date';

    /** No opening hours are filled in for any day; `hours` is the whole day. */
    public const STATUS_NO_HOURS = 'no_hours';

    /**
     * @return array{status: string, message: ?string, hours: list<array{time: string, price: int, source: string, peak: list<array{name: string, extra: float}>, rule_label: string}>}
     */
    public function execute(Tenant $tenant, Service $service, string $date): array
    {
        if ((int) $service->idtenant !== (int) $tenant->id) {
            abort(404);
        }

        $day = Carbon::parse($date)->toDateString();
        $closedDate = OwnerBlockedDate::query()->where('idtenant', $tenant->id)->where(DateIs::on('tanggal', $day))->first(['alasan']);
        if ($closedDate !== null) {
            $reason = trim((string) $closedDate->alasan, ' .');

            return ['status' => self::STATUS_CLOSED_DATE, 'message' => 'Tanggal ini Anda liburkan'.($reason === '' ? '.' : ': '.$reason.'.'), 'hours' => []];
        }

        $week = OpeningHour::query()->where('idtenant', $tenant->id)->orderBy('opens_at')->get(['day_of_week', 'opens_at', 'closes_at']);
        $isoDay = Carbon::parse($day)->dayOfWeekIso;
        $previousDay = Carbon::parse($day)->subDay()->dayOfWeekIso;
        $intervals = $week->whereIn('day_of_week', [$isoDay, $previousDay])->map(function (OpeningHour $interval) use ($isoDay): array {
            [$from, $to] = ShiftHours::minutes((string) $interval->opens_at, (string) $interval->closes_at) ?? [0, 0];

            // Of yesterday's hours only the part after midnight falls on this date.
            return $interval->day_of_week === $isoDay
                ? [$from, min($to, ShiftHours::DAY_MINUTES)] : [0, $to - ShiftHours::DAY_MINUTES];
        })->filter(fn (array $interval): bool => $interval[1] > $interval[0]);
        $slots = Schedule::where('idtenant', $tenant->id)->where('idlayanan', $service->id)->where(DateIs::on('tanggal', $day))
            ->orderBy('jam_mulai')->get(['jam_mulai', 'harga_override', 'status']);
        $weekday = Carbon::parse($day)->locale('id')->translatedFormat('l');
        $rules = PriceRules::forTenant($tenant, $day, $day);
        $overrides = $slots->whereNotNull('harga_override')
            ->mapWithKeys(fn (Schedule $slot): array => [self::startOf($slot) => $slot->harga_override])->all();

        if ($week->isNotEmpty() && $intervals->isEmpty()) {
            $times = $slots->where('status', 'tersedia')->map(self::startOf(...))->unique()->values()->all();

            return [
                'status' => self::STATUS_CLOSED,
                'message' => $times === [] ? 'Usaha Anda tidak buka setiap '.$weekday.'.' : 'Biasanya tutup setiap '.$weekday.'. Harga di bawah hanya untuk slot yang sudah Anda buka.',
                'hours' => $this->prices($service, $day, $times, $overrides, $rules),
            ];
        }

        $hours = $week->isEmpty() ? range(0, 23) : [];
        foreach ($intervals as [$from, $to]) {
            for ($hour = intdiv($from, 60); $hour * 60 < $to; $hour++) {
                $hours[] = $hour;
            }
        }
        $times = array_values(array_unique([...array_map(fn (int $hour): string => sprintf('%02d:00', $hour), $hours), ...array_keys($overrides)]));
        sort($times);

        return [
            'status' => $week->isEmpty() ? self::STATUS_NO_HOURS : self::STATUS_OPEN,
            'message' => $week->isEmpty() ? 'Jam buka belum diisi, jadi harga ditampilkan untuk 24 jam.' : null,
            'hours' => $this->prices($service, $day, $times, $overrides, $rules),
        ];
    }

    private static function startOf(Schedule $slot): string
    {
        return substr((string) $slot->jam_mulai, 0, 5);
    }

    /**
     * @param  list<string>  $times
     * @param  array<string, mixed>  $overrides  own price of a slot by its start time
     * @return list<array{time: string, price: int, source: string, peak: list<array{name: string, extra: float}>, rule_label: string}>
     */
    private function prices(Service $service, string $day, array $times, array $overrides, PriceRules $rules): array
    {
        $result = [];
        foreach ($times as $time) {
            $price = SlotPricing::price($service, $day, $time, $overrides[$time] ?? null, $rules);
            $rule = match ($price['source']) {
                'override' => 'Harga khusus slot',
                'special_date' => 'Harga tanggal khusus',
                'weekend' => 'Harga akhir pekan',
                'base' => 'Harga dasar',
            };
            if ($price['peak'] !== []) {
                $rule .= ' + jam ramai: '.implode(', ', array_column($price['peak'], 'name'));
            }
            $result[] = ['time' => $time, 'price' => $price['price'], 'source' => $price['source'], 'peak' => $price['peak'], 'rule_label' => $rule];
        }

        return $result;
    }
}
