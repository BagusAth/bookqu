<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Schedule\GetAvailableSchedules;
use App\Domain\Booking\BookingMode;
use App\Domain\Booking\BookingTimeRange;
use App\Domain\Booking\StaffRoster;
use App\Domain\Schedule\PriceRules;
use App\Domain\Schedule\SlotPricing;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\TenantContext;
use Carbon\Carbon;

/**
 * Free slots of every active service on one date, for the "+ Booking" walk-in form (BQ-128,
 * owner-portal.md §4.2). Availability comes from the single availability rule (INV-SCH-01).
 */
final class ListWalkInSlots
{
    public function __construct(private GetAvailableSchedules $availability) {}

    /**
     * @return list<array{id: int, label: string, add_ons?: list<array{id: int, name: string}>}>
     */
    public function execute(Tenant $tenant, string $date): array
    {
        return collect($this->picker($tenant, $date)['slots'])
            ->where('available', true)
            ->map(fn (array $slot): array => ['id' => $slot['id'], 'label' => $slot['label']]
                + ($slot['add_ons'] === [] ? [] : ['add_ons' => $slot['add_ons']]))
            ->values()->all();
    }

    /**
     * The first day after `$date` on which each service still has a free slot, for a day without any.
     *
     * @return array<int, array{date: string, label: string}> keyed by service id; a service without such a day is left out
     */
    public function nextOpenDays(Tenant $tenant, string $date): array
    {
        $services = app(TenantContext::class)->run((int) $tenant->id, fn () => Service::query()->where('idtenant', $tenant->id)->where('is_active', true)->pluck('id'));
        $from = max(Carbon::parse($date)->addDay()->toDateString(), Carbon::today('Asia/Jakarta')->toDateString());

        $next = [];
        foreach ($this->availability->getDateAvailabilityByService($tenant, $services->map(fn (mixed $id): int => (int) $id)->values()->all(), Carbon::parse($from, 'Asia/Jakarta')) as $serviceId => $days) {
            $open = collect($days)->where('available_slots', '>', 0)->sortBy('date')->first();
            if ($open !== null) {
                $next[$serviceId] = ['date' => $open['date'], 'label' => Carbon::parse($open['date'])->locale('id')->translatedFormat('l, j M')];
            }
        }

        return $next;
    }

    /**
     * The nearest free times for one refused slot; several slots have no single replacement.
     *
     * @param  non-empty-list<int>  $ids
     * @return list<array{id: int, start: string}>
     */
    public function alternatives(Tenant $tenant, array $ids, int $participants): array
    {
        $id = $ids[0];
        $slot = count($ids) === 1 ? Schedule::where('idtenant', $tenant->id)->find($id) : null;
        if (! $slot) {
            return [];
        }

        $date = Carbon::parse($slot->tanggal)->toDateString();
        $start = substr((string) $slot->jam_mulai, 0, 5);
        $minutes = static fn (string $time): int => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);

        return collect($this->picker($tenant, $date, (int) $slot->idlayanan)['slots'])
            ->filter(fn (array $option): bool => $option['available'] && $option['id'] !== $id && $option['seats_left'] >= $participants)
            ->sortBy(fn (array $option): int => abs($minutes($option['start']) - $minutes($start)))
            ->take(2)->map(fn (array $option): array => ['id' => $option['id'], 'start' => $option['start']])
            ->values()->all();
    }

    /**
     * @return array{
     *     services: list<array{id: int, name: string, capacity: int, picture: string}>,
     *     slots: list<array{id: int, service: int, label: string, start: string, end: ?string, available: bool, reason: ?string, seats_left: int, price: int, add_ons: list<array{id: int, name: string}>, staff: list<array{id: int, name: string}>}>
     * }
     */
    public function picker(Tenant $tenant, string $date, ?int $serviceId = null): array
    {
        $services = app(TenantContext::class)->run((int) $tenant->id, fn () => Service::query()->where('idtenant', $tenant->id)->where('is_active', true)
            ->when($serviceId !== null, fn ($query) => $query->whereKey($serviceId))
            ->orderBy('namalayanan')->get());

        $addOns = app(GetBookingAddOnOptions::class)->execute($tenant, $services->modelKeys());
        $names = [];
        foreach (StaffRoster::bookable((int) $tenant->id) as $staff) {
            $names[(int) $staff->id] = $staff->name;
        }
        $prices = PriceRules::forTenant($tenant, $date, $date);
        $slots = [];
        foreach ($services as $service) {
            foreach ($this->availability->getSlotsForReschedule($tenant, (int) $service->id, $date) as $slot) {
                $range = BookingTimeRange::forSlot($date, (string) $slot['schedule']->jam_mulai, (string) $slot['schedule']->jam_selesai);
                $slots[] = [
                    'id' => (int) $slot['id'],
                    'service' => (int) $service->id,
                    'label' => $service->namalayanan.' · '.$range->displayLabel(),
                    'start' => $range->startTime(),
                    'end' => $range->endTime(),
                    'available' => $slot['is_available'],
                    'reason' => $slot['reason'],
                    'seats_left' => $slot['seats_left'],
                    'price' => SlotPricing::price($service, $date, $range->startTime(), $slot['schedule']->harga_override, $prices)['price'],
                    'add_ons' => $addOns[$service->id] ?? [],
                    'staff' => array_map(fn (int $id): array => ['id' => $id, 'name' => $names[$id] ?? ''], $slot['staff_ids']),
                ];
            }
        }

        usort($slots, fn (array $a, array $b): int => [$a['start'], $a['label']] <=> [$b['start'], $b['label']]);

        return [
            'services' => $services->map(fn (Service $service): array => ['id' => (int) $service->id, 'name' => $service->namalayanan, 'capacity' => BookingMode::participantLimit($service->booking_mode, $service->kapasitas), 'picture' => $service->picture_url])->values()->all(),
            'slots' => $slots,
        ];
    }
}
