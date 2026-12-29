<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Models\Service;
use App\Models\Tenant;
use Carbon\CarbonImmutable;

/**
 * Slot tab of Jam Buka & Harga (owner-portal §8.8), one service: its slots over seven days, one column per day.
 */
class GetSlotWeek
{
    public function __construct(private DescribeOwnerSlots $describe) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(Tenant $tenant, Service $service, ?CarbonImmutable $from = null): array
    {
        $period = SlotPeriod::from($from);
        $slots = $this->describe->read($tenant, collect([$service]), $period->from, $period->to);
        $closed = $this->describe->closedDates($tenant, $period->from, $period->to);
        $view = $this->describe->execute($tenant, $slots, $closed, $this->describe->states($tenant, $slots, $closed));
        $byDate = collect($view)->groupBy('date', true);

        $days = array_map(function (array $day) use ($byDate, $closed): array {
            $slots = $byDate->get($day['date'], collect());
            $states = $slots->countBy('state');

            return $day + [
                'closed' => $closed[$day['date']] ?? null,
                // The price most slots of the day have; a slot only names its own price when it is another one.
                'price' => $slots->countBy('price')->sortDesc()->keys()->first(),
                'open' => (int) $states->get('open', 0),
                'partial' => (int) $states->get('partial', 0),
                'booked' => (int) $states->get('booked', 0),
                'filled' => (int) round((float) $slots->whereIn('state', ['open', 'partial', 'booked'])->avg('filled') * 100),
                'bookable' => $slots->contains(fn (array $slot): bool => $slot['dock']['walkIn']),
                'slots' => $slots->keys()->all(),
                'free' => $slots->where('selectable', true)->keys()->all(),
            ];
        }, $period->days());

        return $period->navigation() + [
            'serviceId' => (int) $service->id,
            'total' => count($view),
            // The day a phone shows first: the first one that can still be booked, or the first one.
            'firstDay' => collect($days)->search(fn (array $day): bool => $day['bookable']) ?: 0,
            'days' => $days,
            'slots' => $view,
        ];
    }
}
