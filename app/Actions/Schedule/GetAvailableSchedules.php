<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Actions\Booking\QuoteReschedule;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingTimeRange;
use App\Domain\Booking\SlotRun;
use App\Domain\Booking\StaffRoster;
use App\Domain\Schedule\AvailabilityRules;
use App\Domain\Schedule\PriceRules;
use App\Domain\Schedule\SlotPricing;
use App\Domain\Schedule\SlotRefusal;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\DateIs;
use App\Support\Rupiah;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GetAvailableSchedules
{
    /**
     * Get 30-day availability payload for date selection.
     *
     * @return array<int, array{date: string, total_slots: int, available_slots: int, is_blocked: bool}>
     */
    public function getDateAvailability(
        Tenant $tenant,
        Service $service,
        ?Carbon $minDate = null,
        ?Carbon $maxDate = null,
        ?int $staffId = null,
    ): array {
        return $this->getDateAvailabilityByService($tenant, [(int) $service->id], $minDate, $maxDate, $staffId)[(int) $service->id];
    }

    /**
     * `getDateAvailability` of several services. The number of queries does not grow with the services, except for
     * a business with a buffer between bookings.
     *
     * @param  list<int>  $serviceIds
     * @return array<int, list<array{date: string, total_slots: int, available_slots: int, is_blocked: bool, first_open: ?string}>> keyed by service id; `first_open` is the first free start (H:i)
     */
    public function getDateAvailabilityByService(Tenant $tenant, array $serviceIds, ?Carbon $minDate = null, ?Carbon $maxDate = null, ?int $staffId = null): array
    {
        if ($serviceIds === []) {
            return [];
        }

        $wib = 'Asia/Jakarta';
        $nowWib = Carbon::now($wib);
        $tenantId = (int) $tenant->id;
        $first = ($minDate ? $minDate->copy()->setTimezone($wib) : Carbon::today($wib))->toDateString();
        $last = ($maxDate ? $maxDate->copy()->setTimezone($wib) : Carbon::today($wib)->addDays(BookingRules::maximumAdvanceDays($tenant)))->toDateString();
        $openSlots = fn (array $ids): Builder => DB::table('schedules')
            ->where('schedules.idtenant', $tenantId)
            ->whereIn('schedules.idlayanan', $ids)
            ->where('schedules.status', 'tersedia')
            ->whereBetween('schedules.tanggal', [$first, $last]);

        $blockedDates = DB::table('owner_blocked_dates')
            ->where('idtenant', $tenantId)
            ->whereBetween('tanggal', [$first, $last])
            ->pluck('tanggal')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->all();

        // Booking policy, shared units and staff need each slot evaluated; the counts come from the same
        // rules the time selection uses.
        $hasPolicy = BookingRules::hasSlotPolicy($tenant);
        $unitBusy = BookingRules::unitBusyRangesByService($tenantId, $serviceIds, $first, $last);
        $staff = StaffRoster::forServices($tenantId, $serviceIds, $first, $last, staffId: $staffId);
        $perSlot = array_values(array_filter($serviceIds, fn (int $id): bool => $hasPolicy || isset($unitBusy[$id]) || $staff[$id]->required));
        $counts = [];
        $firstOpen = [];
        if ($perSlot !== []) {
            $occupied = [];
            foreach ($tenant->booking_buffer_minutes > 0 ? $perSlot : [] as $id) {
                $occupied[$id] = BookingRules::occupiedRanges($tenant, $id, $first, $last);
            }
            [$hasRoom, $roomBindings] = BookingRules::hasRoomSql();
            $slots = $openSlots($perSlot)->whereRaw($hasRoom, $roomBindings)->get(['id', 'idlayanan', 'tanggal', 'jam_mulai', 'jam_selesai']);
            foreach ($slots as $slot) {
                $id = (int) $slot->idlayanan;
                $date = substr((string) $slot->tanggal, 0, 10);
                [$start, $end] = [(string) $slot->jam_mulai, (string) $slot->jam_selesai];
                if (! in_array($date, $blockedDates, true)
                    && Carbon::parse($date.' '.$start, $wib)->gt($nowWib)
                    && (! $hasPolicy || BookingRules::slotAllowedByPolicy($tenant, $date, $start, $end, $nowWib, $occupied[$id] ?? [], (int) $slot->id))
                    && ! BookingRules::slotHitsBusyUnit($unitBusy[$id] ?? [], (int) $slot->id, $date, $start, $end)
                    && $staff[$id]->canServe($date, $start, $end)) {
                    $counts[$id][$date] = ($counts[$id][$date] ?? 0) + 1;
                    $firstOpen[$id][$date] = min($firstOpen[$id][$date] ?? '99:99', substr($start, 0, 5));
                }
            }
        }

        $result = array_fill_keys($serviceIds, []);
        foreach ($this->countPerDate($openSlots($serviceIds), BookingRules::hasRoomSql(), $nowWib) as $row) {
            $id = (int) $row->idlayanan;
            $date = substr((string) $row->tanggal, 0, 10);
            $isBlocked = in_array($date, $blockedDates, true);
            $result[$id][] = [
                'date' => $date,
                'total_slots' => (int) $row->total_slots,
                'available_slots' => match (true) {
                    $isBlocked => 0,
                    in_array($id, $perSlot, true) => $counts[$id][$date] ?? 0,
                    default => (int) $row->available_slots,
                },
                'is_blocked' => $isBlocked,
                'first_open' => match (true) {
                    $isBlocked => null,
                    in_array($id, $perSlot, true) => $firstOpen[$id][$date] ?? null,
                    default => $row->first_open === null ? null : (string) $row->first_open,
                },
            ];
        }

        return $result;
    }

    /**
     * Count available slots on a specific date for a service.
     *
     * @param  string  $date  (Y-m-d)
     */
    public function countAvailableSlotsOnDate(Tenant $tenant, Service $service, string $date, ?int $staffId = null): int
    {
        if (BookingRules::hasSlotPolicy($tenant) || BookingRules::activeUnitIds((int) $tenant->id, (int) $service->id) !== []
            || StaffRoster::forService((int) $tenant->id, (int) $service->id, $date, $date, staffId: $staffId)->required) {
            return count(array_filter($this->getTimeSlots($tenant, $service, $date, $staffId), fn (array $slot) => $slot['is_available']));
        }

        $wib = 'Asia/Jakarta';
        $nowWib = Carbon::now($wib);
        $isToday = Carbon::parse($date, $wib)->isSameDay($nowWib);

        [$hasRoom, $roomBindings] = BookingRules::hasRoomSql();
        $query = DB::table('schedules')
            ->where('schedules.idtenant', $tenant->id)
            ->where('schedules.idlayanan', $service->id)
            ->where('schedules.status', 'tersedia')
            ->where(DateIs::on('schedules.tanggal', $date))
            ->whereRaw($hasRoom, $roomBindings);

        if ($isToday) {
            $nowTimeStr = $nowWib->format('H:i');
            $query->whereRaw('substr(schedules.jam_mulai, 1, 5) > ?', [$nowTimeStr]);
        }

        return $query->count();
    }

    /**
     * Get time slots payload for customer time selection on a specific date.
     *
     * @param  string  $date  (Y-m-d)
     * @param  ?int  $staffId  only times this person is free; null means anyone (D-032 point 5)
     */
    public function getTimeSlots(Tenant $tenant, Service $service, string $date, ?int $staffId = null): array
    {
        $dateStr = Carbon::parse($date)->toDateString();
        [$seatsTaken, $seatBindings] = BookingRules::seatsTakenSql();
        $scheduleRows = DB::table('schedules')
            ->join('services', 'services.id', '=', 'schedules.idlayanan')
            ->where('schedules.idtenant', $tenant->id)
            ->where('schedules.idlayanan', $service->id)
            ->where('schedules.status', 'tersedia')
            ->where(DateIs::on('schedules.tanggal', $dateStr))
            ->orderBy('schedules.jam_mulai')
            ->select([
                'schedules.id',
                'schedules.jam_mulai',
                'schedules.jam_selesai',
                'schedules.tanggal',
                'schedules.harga_override',
                'services.kapasitas',
            ])
            ->selectRaw("{$seatsTaken} as seats_taken", $seatBindings)
            ->get()
            ->map(function ($row) {
                return [
                    'id' => (int) $row->id,
                    'jam_mulai' => $row->jam_mulai,
                    'jam_selesai' => $row->jam_selesai,
                    'tanggal' => $row->tanggal,
                    'harga_override' => $row->harga_override !== null ? (float) $row->harga_override : null,
                    'seats_left' => max(0, BookingRules::capacityFrom($row->kapasitas) - (int) $row->seats_taken),
                ];
            })
            ->all();

        $wib = 'Asia/Jakarta';
        $nowWib = Carbon::now($wib);
        $selectedDateCarbon = Carbon::parse($dateStr, $wib);
        $isToday = $selectedDateCarbon->isSameDay($nowWib);
        $isPastDate = $selectedDateCarbon->lt($nowWib->copy()->startOfDay());

        $occupied = $tenant->booking_buffer_minutes > 0
            ? BookingRules::occupiedRanges($tenant, $service->id, $dateStr, $dateStr) : [];

        $priceRules = PriceRules::forTenant($tenant, $dateStr, $dateStr);
        $unitBusy = BookingRules::unitBusyRanges((int) $tenant->id, (int) $service->id, $dateStr, $dateStr);
        $staff = StaffRoster::forService((int) $tenant->id, (int) $service->id, $dateStr, $dateStr, staffId: $staffId);

        return collect($scheduleRows)->map(function (array $row) use ($isToday, $isPastDate, $nowWib, $dateStr, $wib, $service, $tenant, $occupied, $priceRules, $unitBusy, $staff) {
            $slotDateTime = Carbon::parse($dateStr.' '.$row['jam_mulai'], $wib);
            $hour = (int) $slotDateTime->format('H');
            $session = 'evening';

            if ($hour >= 5 && $hour <= 11) {
                $session = 'morning';
            } elseif ($hour >= 12 && $hour <= 17) {
                $session = 'afternoon';
            }

            $isPast = $isPastDate || ($isToday && $slotDateTime->lessThanOrEqualTo($nowWib));
            $isBooked = $row['seats_left'] < 1
                || BookingRules::slotHitsBusyUnit($unitBusy, $row['id'], $dateStr, (string) $row['jam_mulai'], (string) $row['jam_selesai']);
            $isAvailable = ! $isPast && ! $isBooked
                && $staff->canServe($dateStr, (string) $row['jam_mulai'], (string) $row['jam_selesai'])
                && (! BookingRules::hasSlotPolicy($tenant)
                    || BookingRules::slotAllowedByPolicy($tenant, $dateStr, $row['jam_mulai'], $row['jam_selesai'], $nowWib, $occupied, (int) $row['id']));
            $slotPrice = SlotPricing::price($service, $dateStr, (string) $row['jam_mulai'], $row['harga_override'], $priceRules)['price'];
            // BQ-114: the slot's own end, not the service's current duration
            $slotRange = BookingTimeRange::forSlot($dateStr, (string) $row['jam_mulai'], (string) $row['jam_selesai']);
            $timeRangeLabel = $slotRange->label();

            return [
                'id' => $row['id'],
                'time' => $slotDateTime->format('H:i'),
                'label' => $timeRangeLabel,
                'start_time' => $slotDateTime->format('H:i'),
                'end_time' => $slotRange->endTime(),
                'duration_minutes' => $slotRange->durationMinutes(),
                'range_label' => $timeRangeLabel,
                'time_range' => $timeRangeLabel,
                'display_time' => $slotRange->displayLabel(),
                'period' => 'WIB',
                'session' => $session,
                'price' => $slotPrice,
                'price_label' => Rupiah::format($slotPrice),
                'detail' => match (true) {
                    $isBooked => 'Penuh',
                    ! $isAvailable => 'Tidak tersedia',
                    (int) $service->kapasitas > 1 && ! $staff->required => 'Sisa '.$row['seats_left'].' tempat',
                    default => null,
                },
                'is_available' => $isAvailable,
                'is_disabled' => ! $isAvailable,
                'is_booked' => $isBooked,
                'is_past' => $isPast,
                'seats_left' => $isBooked ? 0 : $row['seats_left'],
            ];
        })->values()->all();
    }

    /**
     * Get available slots for reschedule / owner booking.
     *
     * @param  string  $date  (Y-m-d)
     */
    public function getSlotsForReschedule(
        Tenant $tenant,
        int $serviceId,
        string $date,
        int|array|null $excludeBookingId = null,
        int $participants = 1,
        ?StaffRoster $staff = null,
    ): Collection {
        [$seatsTaken, $bindings] = BookingRules::seatsTakenSql(excludeBookingId: $excludeBookingId);
        $slots = app(TenantContext::class)->run((int) $tenant->id, fn (): Collection => Schedule::with('layanan')
            ->select('schedules.*')->selectRaw($seatsTaken.' AS seats_taken', $bindings)
            ->withExists(['bookings as current_booking' => fn ($query) => $query->whereIn('id', (array) $excludeBookingId)])
            ->where('idtenant', $tenant->id)
            ->where('idlayanan', $serviceId)
            ->where(DateIs::on('tanggal', $date))
            ->where('status', 'tersedia')
            ->orderBy('jam_mulai')
            ->get());

        $unitBusy = BookingRules::unitBusyRanges((int) $tenant->id, $serviceId, $date, $date, $excludeBookingId);
        $staff ??= StaffRoster::forService((int) $tenant->id, $serviceId, $date, $date, $excludeBookingId);
        $dateBlocked = AvailabilityRules::isDateBlocked((int) $tenant->id, $date);

        return $slots->map(function ($slot) use ($excludeBookingId, $participants, $unitBusy, $dateBlocked, $staff) {
            $service = $slot->layanan;
            $refusal = AvailabilityRules::refusal($slot, excludeBookingId: $excludeBookingId, participants: $participants,
                seatsTaken: (int) $slot->getAttribute('seats_taken'), unitBusy: $unitBusy, dateBlocked: $dateBlocked, staff: $staff);
            $isAvailable = $refusal === null;
            $isCurrentSlot = (bool) $slot->getAttribute('current_booking');

            return [
                'id' => $slot->id,
                'schedule' => $slot,
                'jam_mulai' => substr($slot->jam_mulai, 0, 5),
                'jam_selesai' => substr($slot->jam_selesai, 0, 5),
                'is_available' => $isAvailable,
                'reason' => $refusal?->ownerLabel(),
                'is_current' => $isCurrentSlot,
                'staff_ids' => $isAvailable ? $staff->freeFor(Carbon::parse($slot->tanggal)->toDateString(), (string) $slot->jam_mulai, (string) $slot->jam_selesai) : [],
                'seats_left' => max(0, BookingRules::capacityFrom($service instanceof Service ? $service->kapasitas : null) - (int) $slot->getAttribute('seats_taken')),
            ];
        });
    }

    /** @return array{slots: list<array{id: int, jam_mulai: string, jam_selesai: string, is_available: bool, is_booked: bool, is_past: bool}>, message: ?string} */
    public function getCustomerRescheduleSlots(Booking $booking, Tenant $tenant, Service $service, string $date): array
    {
        $days = $this->customerRescheduleDays($booking, $tenant, $service, $date, $date);
        $day = $days[$date] ?? null;

        return [
            'slots' => $day['slots'] ?? [],
            'message' => ($day['hasHigherPrice'] ?? false) ? 'Ada sesi dengan harga lebih tinggi. Hubungi pemilik.' : null,
        ];
    }

    /** @return array<string, mixed> */
    public function getCustomerRescheduleCalendar(Booking $booking): array
    {
        $today = Carbon::today('Asia/Jakarta');
        $minDate = $today->toDateString();
        $maxDate = $today->addDays(30)->toDateString();
        $tenant = $booking->tenant;
        $service = $booking->layanan;
        $days = $tenant instanceof Tenant && $service instanceof Service
            ? $this->customerRescheduleDays($booking, $tenant, $service, $minDate, $maxDate)
            : [];

        $availabilityPayload = [];
        foreach ($days as $date => $day) {
            $availabilityPayload[] = [
                'date' => $date,
                'total_slots' => $day['total'],
                'available_slots' => count(array_filter($day['slots'], fn (array $slot): bool => $slot['is_available'])),
            ];
        }

        $dates = [];
        $availableOnDate = array_column($availabilityPayload, 'available_slots', 'date');
        for ($date = Carbon::parse($minDate); $date->toDateString() <= $maxDate; $date->addDay()) {
            $iso = $date->toDateString();
            $dates[] = [
                'date' => $iso,
                'label' => $date->locale('id')->translatedFormat('D, j M'),
                'full_label' => $date->locale('id')->translatedFormat('l, j M Y'),
                'is_available' => ($availableOnDate[$iso] ?? 0) > 0,
            ];
        }

        return compact('availabilityPayload', 'minDate', 'maxDate', 'dates') + [
            'pricePolicy' => 'Pilih sesi dengan harga yang sama atau lebih rendah. Selisih ke harga yang lebih rendah tidak dikembalikan. Untuk jadwal yang lebih mahal, hubungi bisnis.',
        ];
    }

    /** @return array<string, array{slots: list<array{id: int, jam_mulai: string, jam_selesai: string, is_available: bool, is_booked: bool, is_past: bool}>, total: int, hasHigherPrice: bool}> */
    private function customerRescheduleDays(Booking $booking, Tenant $tenant, Service $service, string $from, string $through): array
    {
        $group = $booking->paymentGroup();
        if (! BookingRules::canMoveTogether($group)) {
            return [];
        }
        $groupIds = $group->map(fn (Booking $row): int => (int) $row->id)->values()->all();
        $currentStart = (int) $group->firstOrFail()->idschedule;
        $tenantId = (int) $tenant->id;
        $serviceId = (int) $service->id;
        $participants = max(1, (int) $booking->peserta);
        [$seatsTaken, $bindings] = BookingRules::seatsTakenSql(excludeBookingId: $groupIds);

        $schedules = app(TenantContext::class)->run($tenantId, fn (): Collection => Schedule::query()
            ->where('schedules.idtenant', $tenantId)
            ->where('schedules.idlayanan', $serviceId)
            ->where('schedules.status', 'tersedia')
            ->where(DateIs::from('schedules.tanggal', $from))
            ->where(DateIs::until('schedules.tanggal', $through))
            ->whereNotExists(function ($closed) use ($tenantId) {
                $closed->selectRaw('1')->from('owner_blocked_dates')
                    ->where('owner_blocked_dates.idtenant', $tenantId)
                    ->whereRaw('substr(owner_blocked_dates.tanggal, 1, 10) = substr(schedules.tanggal, 1, 10)');
            })
            ->orderBy('schedules.tanggal')->orderBy('schedules.jam_mulai')
            ->select('schedules.*')->selectRaw($seatsTaken.' AS seats_taken', $bindings)
            ->get());

        $runs = SlotRun::all($schedules, $group->count(), SlotRun::minutes($group->map(fn (Booking $row) => $row->schedule)));
        unset($runs[$currentStart]);
        if ($runs === []) {
            return [];
        }

        $prices = app(QuoteReschedule::class)->execute($group, $tenant, $service, $from, $runs, $through);
        $unitBusy = BookingRules::unitBusyRanges($tenantId, $serviceId, $from, $through, $groupIds);
        $staff = StaffRoster::forBooking($booking, $from, $through, $groupIds);
        $now = Carbon::now('Asia/Jakarta');
        $hasPolicy = BookingRules::hasSlotPolicy($tenant);
        $occupied = $hasPolicy && $tenant->booking_buffer_minutes > 0
            ? BookingRules::occupiedRanges($tenant, $serviceId, $from, $through, $groupIds) : [];
        $refusalOf = function (Schedule $schedule) use ($tenant, $service, $groupIds, $participants, $unitBusy, $staff, $now, $hasPolicy, $occupied): ?SlotRefusal {
            $schedule->setRelation('layanan', $service);
            $refusal = AvailabilityRules::refusal($schedule, $now, $groupIds, participants: $participants,
                seatsTaken: (int) $schedule->getAttribute('seats_taken'), unitBusy: $unitBusy, dateBlocked: false, staff: $staff);

            return $refusal === null && $hasPolicy
                && ! BookingRules::slotAllowedByPolicy($tenant, substr((string) $schedule->tanggal, 0, 10), (string) $schedule->jam_mulai, (string) $schedule->jam_selesai, $now, $occupied, (int) $schedule->id, newBooking: false)
                ? SlotRefusal::BookingPolicy : $refusal;
        };
        $refusals = [];
        $days = [];

        foreach ($runs as $run) {
            $schedule = $run[0];
            $date = substr((string) $schedule->tanggal, 0, 10);
            $days[$date] ??= ['slots' => [], 'total' => 0, 'hasHigherPrice' => false];
            $days[$date]['total']++;

            $refusal = null;
            foreach ($run as $part) {
                $partId = (int) $part->id;
                if (! array_key_exists($partId, $refusals)) {
                    $refusals[$partId] = $refusalOf($part);
                }
                $refusal ??= $refusals[$partId];
            }
            // One person serves the whole group.
            if ($refusal === null && count($run) > 1 && $staff->required && $staff->pick($run) === null) {
                $refusal = SlotRefusal::StaffBusy;
            }
            if (($prices[$schedule->id]['price_difference'] ?? 0) > 0) {
                $days[$date]['hasHigherPrice'] = true;

                continue;
            }

            $range = SlotRun::rangeOf($run);
            $days[$date]['slots'][] = [
                'id' => (int) $schedule->id,
                'jam_mulai' => $range->startTime(),
                'jam_selesai' => $range->endTime() ?? '',
                'display_time' => $range->displayLabel(),
                'detail' => match ($refusal) {
                    SlotRefusal::Occupied, SlotRefusal::NotEnoughRoom, SlotRefusal::UnitBusy => 'Penuh',
                    null => count($run) > 1 ? 'Sampai '.str_replace(':', '.', (string) $range->endTime()) : null,
                    default => 'Tidak tersedia',
                },
                'is_available' => $refusal === null,
                'is_booked' => $refusal !== null && $refusal !== SlotRefusal::Past,
                'is_past' => $refusal === SlotRefusal::Past,
            ];
        }

        return $days;
    }

    /**
     * Total and bookable slots per service and date. Room is evaluated per slot in a derived table, then
     * grouped: MariaDB refuses the correlated seat sum inside an aggregate.
     *
     * @param  array{0: string, 1: list<mixed>}  $hasRoom  from BookingRules::hasRoomSql()
     * @return Collection<int, \stdClass> rows of `idlayanan`, `tanggal`, `total_slots`, `available_slots`, `first_open`
     */
    private function countPerDate(Builder $slots, array $hasRoom, Carbon $now): Collection
    {
        [$roomSql, $roomBindings] = $hasRoom;
        $today = $now->toDateString();
        $isOpen = 'slots.has_room = 1 and (substr(slots.tanggal, 1, 10) > ? or (substr(slots.tanggal, 1, 10) = ? and substr(slots.jam_mulai, 1, 5) > ?))';
        $bindings = [$today, $today, $now->format('H:i')];
        $slots->select(['schedules.idlayanan', 'schedules.tanggal', 'schedules.jam_mulai'])
            ->selectRaw("case when {$roomSql} then 1 else 0 end as has_room", $roomBindings);

        return DB::query()->fromSub($slots, 'slots')
            ->groupBy('slots.idlayanan', 'slots.tanggal')
            ->orderBy('slots.tanggal')
            ->select(['slots.idlayanan', 'slots.tanggal', DB::raw('count(*) as total_slots')])
            ->selectRaw("sum(case when {$isOpen} then 1 else 0 end) as available_slots", $bindings)
            ->selectRaw("min(case when {$isOpen} then substr(slots.jam_mulai, 1, 5) end) as first_open", $bindings)
            ->get();
    }
}
