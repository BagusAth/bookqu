<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingTimeRange;
use App\Domain\Booking\StaffRoster;
use App\Domain\Schedule\AvailabilityRules;
use App\Domain\Schedule\PriceRules;
use App\Domain\Schedule\SlotPricing;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\DateIs;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection as BaseCollection;

/**
 * Slots as the owner sees them on the Slot tab (owner-portal §8.8), for the board of one service and for all services
 * side by side. Occupancy follows BookingRules (INV-BOOK-03), free follows AvailabilityRules (INV-SCH-01) and prices
 * follow SlotPricing.
 */
final class DescribeOwnerSlots
{
    /**
     * @param  BaseCollection<int, Service>  $services  the services to read, of this tenant
     * @return Collection<int, Schedule> their slots between the dates, with `layanan` and `seats_taken`
     */
    public function read(Tenant $tenant, BaseCollection $services, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        [$taken, $bindings] = BookingRules::seatsTakenSql();
        $byId = $services->keyBy('id');

        return Schedule::query()->where('idtenant', $tenant->id)->whereIn('idlayanan', $byId->keys()->all())
            ->where(DateIs::from('tanggal', $from->toDateString()))->where(DateIs::until('tanggal', $to->toDateString()))
            ->select('schedules.*')->selectRaw($taken.' AS seats_taken', $bindings)
            ->orderBy('tanggal')->orderBy('jam_mulai')->get()
            ->each(fn (Schedule $slot): Schedule => $slot->setRelation('layanan', $byId->get($slot->idlayanan)));
    }

    /** @return array<string, string> closed date => reason */
    public function closedDates(Tenant $tenant, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $tenant->blockedDates()
            ->where(DateIs::from('tanggal', $from->toDateString()))->where(DateIs::until('tanggal', $to->toDateString()))->get()
            ->mapWithKeys(fn (Model $blocked): array => [CarbonImmutable::parse($blocked->getAttribute('tanggal'))->toDateString() => (string) ($blocked->getAttribute('alasan') ?: 'Tanpa alasan')])->all();
    }

    /**
     * What each slot is now: booked (full), partial (some of its seats are taken), past, closed, open, or blocked with the reason nobody can book it.
     *
     * @param  Collection<int, Schedule>  $slots  from read()
     * @param  array<string, string>  $closed  from closedDates()
     * @return array<int, array{state: 'booked'|'partial'|'past'|'closed'|'blocked'|'open', reason: ?string, bookable: bool}> by schedule id
     */
    public function states(Tenant $tenant, Collection $slots, array $closed): array
    {
        if ($slots->isEmpty()) {
            return [];
        }

        $dates = $slots->map(fn (Schedule $slot): string => CarbonImmutable::parse($slot->tanggal)->toDateString());
        $services = $slots->map(fn (Schedule $slot): int => (int) $slot->idlayanan)->unique()->values()->all();
        $bounds = [(string) $dates->min(), (string) $dates->max()];
        $unitBusy = BookingRules::unitBusyRangesByService((int) $tenant->id, $services, ...$bounds);
        $staff = StaffRoster::forServices((int) $tenant->id, $services, ...$bounds);

        $states = [];
        foreach ($slots as $slot) {
            $date = CarbonImmutable::parse($slot->tanggal)->toDateString();
            $seats = (int) $slot->getAttribute('seats_taken');
            $past = AvailabilityRules::isSlotPast($date, (string) $slot->jam_mulai);
            $refusal = $past || $slot->status !== 'tersedia' ? null
                : AvailabilityRules::refusal($slot, seatsTaken: $seats, unitBusy: $unitBusy[$slot->idlayanan] ?? [], dateBlocked: isset($closed[$date]), staff: $staff[$slot->idlayanan]);
            $states[(int) $slot->id] = [
                'state' => match (true) {
                    $seats > 0 => BookingRules::hasRoomFor((int) $slot->id, 1, null, $seats, BookingRules::capacityFrom($slot->layanan?->getAttribute('kapasitas'))) ? 'partial' : 'booked',
                    $past => 'past',
                    $slot->status !== 'tersedia' => 'closed',
                    $refusal !== null => 'blocked',
                    default => 'open',
                },
                'reason' => $seats > 0 ? null : $refusal?->ownerLabel(),
                'bookable' => ! $past && $slot->status === 'tersedia' && $refusal === null,
            ];
        }

        return $states;
    }

    /**
     * Everything a slot shows, and its data for the dock it shares with the calendar (owner/calendar/partials/slot-dock).
     *
     * @param  Collection<int, Schedule>  $slots  from read()
     * @param  array<string, string>  $closed
     * @param  array<int, array{state: string, reason: ?string, bookable: bool}>  $states
     * @return array<int, array<string, mixed>> by schedule id
     */
    public function execute(Tenant $tenant, Collection $slots, array $closed, array $states): array
    {
        if ($slots->isEmpty()) {
            return [];
        }

        $slots->load(['bookings' => fn ($query) => BookingRules::applyOccupiesSlotCondition($query->getQuery())->select(['id', 'idschedule', 'namapelanggan'])]);
        $dates = $slots->map(fn (Schedule $slot): string => CarbonImmutable::parse($slot->tanggal)->toDateString());
        $rules = PriceRules::forTenant($tenant, (string) $dates->min(), (string) $dates->max());

        $view = [];
        foreach ($slots as $slot) {
            $service = $slot->layanan;
            if (! $service instanceof Service) {
                continue;
            }
            $date = CarbonImmutable::parse($slot->tanggal)->toDateString();
            $start = (string) $slot->jam_mulai;
            ['state' => $state, 'reason' => $reason, 'bookable' => $bookable] = $states[(int) $slot->id];
            $time = BookingTimeRange::forSlot($date, $start, (string) $slot->jam_selesai)->displayLabel();
            $bookings = $slot->bookings->map(fn (Model $booking): array => ['customer' => (string) $booking->getAttribute('namapelanggan'), 'url' => route('owner.bookings.panel', $booking->getKey()), 'statusLabel' => ''])->values()->all();
            $capacity = BookingRules::capacityFrom($service->kapasitas);
            $price = SlotPricing::price($service, $date, $start, $slot->harga_override, $rules);
            // An own price only counts as special when the rules would give another one.
            $special = $slot->harga_override !== null && $price['price'] !== SlotPricing::price($service, $date, $start, null, $rules)['price'];
            $label = Rupiah::format($price['price']);
            $view[(int) $slot->id] = [
                'id' => (int) $slot->id,
                'date' => $date,
                'start' => str_replace(':', '.', substr($start, 0, 5)),
                'time' => $time,
                'state' => $state,
                'past' => AvailabilityRules::isSlotPast($date, $start),
                'label' => match ($state) {
                    'booked', 'partial' => count($bookings) > 1 ? count($bookings).' booking' : ($bookings[0]['customer'] ?? 'Terisi'),
                    'past' => 'Lewat',
                    'closed' => 'Ditutup',
                    'blocked' => (string) $reason,
                    default => $special ? 'Harga khusus' : 'Kosong',
                },
                'price' => $label,
                'special' => $special && ! in_array($state, ['booked', 'partial'], true),
                'note' => match ($price['source']) {
                    'override' => 'Harga khusus slot', 'special_date' => 'Tanggal khusus', 'weekend' => 'Akhir pekan', default => null,
                },
                'capacity' => $capacity > 1 ? (int) $slot->getAttribute('seats_taken').'/'.$capacity : null,
                // Seats taken and on offer, for a class drawn seat by seat.
                'seats' => $capacity > 1 ? [(int) $slot->getAttribute('seats_taken'), $capacity] : null,
                // The share of its seats that is taken, for the thin line that means "how full".
                'filled' => $capacity > 1 ? min(1.0, (int) $slot->getAttribute('seats_taken') / $capacity) : (float) ($state === 'booked'),
                'bookings' => $bookings,
                // Closing and deleting in bulk is for slots without a booking that are still to come.
                'selectable' => in_array($state, ['open', 'closed', 'blocked'], true),
                'dock' => [
                    'id' => (int) $slot->id,
                    'picture' => $service->picture_url,
                    'service' => (string) $service->namalayanan,
                    'time' => $time,
                    'dateLabel' => CarbonImmutable::parse($date)->locale('id')->translatedFormat('l, j F'),
                    'state' => match ($state) {
                        'booked' => 'Terisi', 'partial' => 'Terisi sebagian', 'past' => 'Terlewat', 'closed' => 'Ditutup', 'blocked' => 'Tidak bisa dipesan', default => 'Tersedia',
                    },
                    'reason' => $reason,
                    'price' => $label,
                    'capacity' => $capacity > 1 ? (int) $slot->getAttribute('seats_taken').'/'.$capacity : null,
                    'bookings' => $bookings,
                    'walkIn' => $bookable,
                    'walkInUrl' => route('owner.bookings.create', ['slot' => $slot->id, 'layanan' => $slot->idlayanan, 'tanggal' => $date]),
                    'edit' => in_array($state, ['open', 'closed', 'blocked'], true) && ! isset($closed[$date]),
                    'closed' => $state === 'closed',
                    'override' => $slot->harga_override !== null ? (int) $slot->harga_override : null,
                    'updateUrl' => route('owner.schedule.slots.update', $slot),
                ],
            ];
        }

        return $view;
    }
}
