<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingTimeRange;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\DateIs;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Slot tab of Jam Buka & Harga (owner-portal §8.8): the slots of one service over seven days, one column per day.
 * Occupancy follows BookingRules (INV-BOOK-03) and prices follow PriceSlots.
 */
class GetSlotWeek
{
    public function __construct(private PriceSlots $prices) {}

    /**
     * @param  Collection<int, Service>  $services  all services of the tenant
     * @return array{serviceId: int, serviceName: string, label: string, from: string, isNow: bool, previous: string, next: string, total: int, firstDay: int, days: list<array<string, mixed>>, slots: array<int, array<string, mixed>>}
     */
    public function execute(Tenant $tenant, Collection $services, int $serviceId, ?CarbonImmutable $from = null): array
    {
        $now = CarbonImmutable::now('Asia/Jakarta');
        $from ??= $now->startOfDay();
        $to = $from->addDays(6);
        // Without a valid choice: the first active service that has slots in these days.
        $service = $services->firstWhere('id', $serviceId) ?? $services->where('is_active', true)->whereIn('id', $this->withSlots($tenant, $from, $to))->first() ?? $services->firstWhere('is_active', true) ?? $services->first();

        $slots = Schedule::query()->where('idtenant', $tenant->id)->where('idlayanan', $service?->id)
            ->where(DateIs::from('tanggal', $from->toDateString()))->where(DateIs::until('tanggal', $to->toDateString()))
            ->with('layanan')
            ->withExists(['bookings as occupied' => fn (Builder $query) => BookingRules::applyOccupiesSlotCondition($query)])
            ->with(['bookings' => fn ($query) => BookingRules::applyOccupiesSlotCondition($query->getQuery())->select(['id', 'idschedule', 'namapelanggan'])])
            ->orderBy('tanggal')->orderBy('jam_mulai')->get();
        $prices = $this->prices->explain($tenant, $slots);
        $closed = $tenant->blockedDates()
            ->where(DateIs::from('tanggal', $from->toDateString()))->where(DateIs::until('tanggal', $to->toDateString()))->get()
            ->mapWithKeys(fn (Model $blocked): array => [CarbonImmutable::parse($blocked->getAttribute('tanggal'))->toDateString() => (string) ($blocked->getAttribute('alasan') ?: 'Tanpa alasan')])->all();

        $view = [];
        $byDate = [];
        foreach ($slots as $slot) {
            $date = CarbonImmutable::parse($slot->tanggal)->toDateString();
            $day = CarbonImmutable::parse($date);
            $range = BookingTimeRange::forSlot($date, (string) $slot->jam_mulai, (string) $slot->jam_selesai);
            $time = $range->displayLabel();
            $bookings = $slot->bookings->map(fn (Model $booking): array => ['customer' => (string) $booking->getAttribute('namapelanggan'), 'url' => route('owner.bookings.panel', $booking->getKey()), 'statusLabel' => ''])->values()->all();
            $state = match (true) {
                (bool) $slot->getAttribute('occupied') => 'booked',
                $range->end?->lte($now) ?? false => 'past',
                $slot->status !== 'tersedia' => 'closed',
                default => 'open',
            };
            $price = $prices[$slot->id]['price'] ?? null;
            $special = $slot->harga_override !== null;
            $view[(int) $slot->id] = [
                'id' => (int) $slot->id,
                'start' => str_replace(':', '.', substr((string) $slot->jam_mulai, 0, 5)),
                'time' => $time,
                'state' => $state,
                'label' => match ($state) {
                    'booked' => count($bookings) > 1 ? count($bookings).' booking' : ($bookings[0]['customer'] ?? 'Terisi'),
                    'past' => 'Lewat',
                    'closed' => 'Ditutup',
                    default => $special ? 'Harga khusus' : 'Kosong',
                },
                'price' => $price === null ? null : Rupiah::format($price),
                'amount' => $price,
                'note' => $prices[$slot->id]['note'] ?? null,
                'bookings' => $bookings,
                // Same shape as the calendar's slot, so both pages use one dock (owner/calendar/partials/slot-dock).
                'dock' => [
                    'id' => (int) $slot->id,
                    'picture' => $service?->picture_url,
                    'service' => (string) $service?->namalayanan,
                    'time' => $time,
                    'dateLabel' => $day->locale('id')->translatedFormat('l, j F'),
                    'state' => match ($state) {
                        'booked' => 'Terisi', 'past' => 'Terlewat', 'closed' => 'Ditutup', default => 'Tersedia',
                    },
                    'price' => $price === null ? null : Rupiah::format($price),
                    'capacity' => null,
                    'bookings' => $bookings,
                    'walkIn' => $state === 'open' && $service?->is_active && ! isset($closed[$date]),
                    'walkInUrl' => route('owner.bookings.create', ['slot' => $slot->id, 'layanan' => $slot->idlayanan, 'tanggal' => $date]),
                    'edit' => in_array($state, ['open', 'closed'], true) && ! isset($closed[$date]),
                    'closed' => $state === 'closed',
                    'override' => $special ? (int) $slot->harga_override : null,
                    'updateUrl' => route('owner.schedule.slots.update', $slot),
                ],
            ];
            $byDate[$date][] = (int) $slot->id;
        }

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $from->addDays($i);
            $date = $day->toDateString();
            $ids = $byDate[$date] ?? [];
            // The price most slots of the day have; a slot only names its own price when it is another one.
            $amounts = array_filter(array_map(fn (int $id): mixed => $view[$id]['amount'], $ids), fn (mixed $amount): bool => $amount !== null);
            $usual = $amounts === [] ? null : collect($amounts)->countBy(fn (mixed $amount): string => Rupiah::format($amount))->sortDesc()->keys()->first();
            $states = array_count_values(array_map(fn (int $id): string => $view[$id]['state'], $ids));
            $days[] = [
                'date' => $date,
                'label' => $day->locale('id')->translatedFormat('D j'),
                'full' => $day->locale('id')->translatedFormat('l, j F'),
                'today' => $day->isSameDay($now),
                'closed' => $closed[$date] ?? null,
                'weekday' => $day->locale('id')->translatedFormat('D'),
                'number' => $day->day,
                'price' => $usual,
                'open' => $states['open'] ?? 0,
                'booked' => $states['booked'] ?? 0,
                'slots' => $ids,
                'free' => array_values(array_filter($ids, fn (int $id): bool => in_array($view[$id]['state'], ['open', 'closed'], true))),
            ];
        }

        return [
            'serviceId' => (int) ($service->id ?? 0),
            'serviceName' => (string) ($service->namalayanan ?? ''),
            'label' => ($from->month === $to->month ? $from->format('j') : $from->locale('id')->translatedFormat('j M')).' sampai '.$to->locale('id')->translatedFormat('j M'),
            'from' => $from->toDateString(),
            'isNow' => $from->isSameDay($now),
            'previous' => $from->subWeek()->toDateString(),
            'next' => $from->addWeek()->toDateString(),
            'total' => count($view),
            // The day a phone shows first: the first one with a free slot, or the first one.
            'firstDay' => collect($days)->search(fn (array $day): bool => $day['open'] > 0) ?: 0,
            'days' => $days,
            'slots' => $view,
        ];
    }

    /** @return list<int> services of the tenant with at least one slot between the dates */
    private function withSlots(Tenant $tenant, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return Schedule::query()->where('idtenant', $tenant->id)
            ->where(DateIs::from('tanggal', $from->toDateString()))->where(DateIs::until('tanggal', $to->toDateString()))
            ->distinct()->pluck('idlayanan')->map(fn ($id): int => (int) $id)->values()->all();
    }
}
