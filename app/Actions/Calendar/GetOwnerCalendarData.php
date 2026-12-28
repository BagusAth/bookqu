<?php

declare(strict_types=1);

namespace App\Actions\Calendar;

use App\Actions\Booking\GetBookingAddOnOptions;
use App\Actions\Booking\GetBookingBadges;
use App\Actions\Schedule\GetDayOccupancy;
use App\Actions\Schedule\PriceSlots;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Booking\BookingTimeRange;
use App\Domain\Booking\StaffRoster;
use App\Domain\Modules\ModuleRelease;
use App\Domain\Schedule\AvailabilityRules;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Team\TenantPermission;
use App\Models\Booking;
use App\Models\OpeningHour;
use App\Models\OwnerBlockedDate;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\Unit;
use App\Support\Rupiah;
use App\Support\ServiceArtwork;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class GetOwnerCalendarData
{
    public function __construct(private ArrangeDayGrid $arrangeDayGrid, private ArrangeWeekGrid $arrangeWeekGrid, private SummarizeMonth $summarizeMonth, private GetBookingBadges $badges) {}

    /** @return array<string, mixed> */
    public function execute(Tenant $tenant, Request $request): array
    {
        $views = ['day' => 'Hari', 'week' => 'Minggu', 'month' => 'Bulan'];
        $text = static fn (string $key): string => is_string($value = $request->query($key)) ? $value : '';
        $view = $text('view');
        $view = isset($views[$view]) ? $view : 'day';
        $now = CarbonImmutable::now('Asia/Jakarta');
        $rawDate = $text('date');
        $validDate = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $rawDate, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
        $date = $validDate ? CarbonImmutable::parse($rawDate, 'Asia/Jakarta') : $now->startOfDay();
        $date = $date->locale('id');

        [$start, $end, $previous, $next, $dateLabel] = match ($view) {
            'month' => [$date->startOfMonth(), $date->endOfMonth(), $date->startOfMonth()->subMonth(), $date->startOfMonth()->addMonth(), $date->translatedFormat('F Y')],
            'week' => [$date->startOfWeek(), $date->endOfWeek(), $date->startOfWeek()->subWeek(), $date->startOfWeek()->addWeek(), ($date->startOfWeek()->month === $date->endOfWeek()->month ? $date->startOfWeek()->format('j') : $date->startOfWeek()->translatedFormat('j M')).'–'.$date->endOfWeek()->translatedFormat('j M Y')],
            default => [$date, $date, $date->subDay(), $date->addDay(), $date->translatedFormat('l, j M Y')],
        };
        $bounds = [$start->toDateString(), $end->toDateString()];
        $queryBounds = [$bounds[0], $end->endOfDay()->toDateTimeString()];
        $today = $now->toDateString();
        $subscription = $tenant->subscription()->with('plan')->first();
        $member = $request->attributes->get('tenant_member');
        $can = fn (string $ability): bool => $member instanceof TenantMember && TenantPermission::allowsRole($member->role, $ability);
        $canEdit = $can('schedule.manage');
        $canWalkIn = $can('bookings.walkin');

        $services = Service::where('idtenant', $tenant->id)->orderBy('namalayanan')->get();
        $canViewUnits = ModuleRelease::state('units') === 'released' && EntitlementRules::canAccessFeature($subscription, 'units')['allowed'];
        $units = $canViewUnits
            ? Unit::where('idtenant', $tenant->id)->orderBy('name')->get(['id', 'name', 'lokasi', 'is_active']) : collect();
        $unitMode = $view === 'day' && $canViewUnits && $request->query('kolom') === 'unit';
        if ($unitMode) {
            $services->load(['units' => fn ($query) => $query->where('units.idtenant', $tenant->id)->where('units.is_active', true)]);
        }
        $serviceId = $services->firstWhere('id', $request->integer('service_id'))?->id;
        $unitId = $units->firstWhere('id', $request->integer('unit_id'))?->id;

        $staff = Staff::where('idtenant', $tenant->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $staffId = $staff->firstWhere('id', $request->integer('staff_id'))?->id;

        $slotStatuses = ['available' => 'Kosong', 'filled' => 'Terisi', 'full' => 'Penuh', 'blocked' => 'Ditutup'];
        $statuses = $slotStatuses;
        $bookingStatuses = [
            BookingState::STATUS_PAID, BookingState::STATUS_PENDING, BookingState::STATUS_COMPLETED,
            BookingState::STATUS_NO_SHOW, BookingState::STATUS_CANCELLED,
        ];
        foreach ($bookingStatuses as $status) {
            $statuses[$status] = BookingState::formatLabel($status);
        }
        $status = $text('status');
        $status = isset($statuses[$status]) ? $status : '';
        $filters = array_filter(['service_id' => $serviceId, 'unit_id' => $unitId, 'staff_id' => $staffId, 'status' => $status, 'kolom' => $unitMode ? 'unit' : null]);

        $closedDates = OwnerBlockedDate::where('idtenant', $tenant->id)->whereBetween('tanggal', $queryBounds)->get(['alasan', 'tanggal'])
            ->mapWithKeys(fn (OwnerBlockedDate $blocked): array => [CarbonImmutable::parse($blocked->tanggal)->toDateString() => $blocked->alasan]);
        [$taken, $bindings] = BookingRules::seatsTakenSql();
        $schedules = Schedule::where('idtenant', $tenant->id)
            ->whereBetween('tanggal', $queryBounds)
            ->when($serviceId !== null, fn ($query) => $query->where('idlayanan', $serviceId))
            ->when($unitId !== null, fn ($query) => $query->whereHas('layanan.units', fn ($unitsQuery) => $unitsQuery->whereKey($unitId)))
            ->when($staffId !== null, fn ($query) => $query->whereHas('layanan.staff', fn ($staffQuery) => $staffQuery->whereKey($staffId)))
            ->with('layanan')->select('schedules.*')->selectRaw($taken.' AS seats_taken', $bindings)
            ->orderBy('tanggal')->orderBy('jam_mulai')->get();
        $bookings = Booking::where('idtenant', $tenant->id)->whereBetween('tanggalbooking', $queryBounds)
            ->when($serviceId !== null, fn ($query) => $query->where('idlayanan', $serviceId))
            ->when($unitId !== null, fn ($query) => $query->whereHas('layanan.units', fn ($unitsQuery) => $unitsQuery->whereKey($unitId)))
            ->when($staffId !== null, fn ($query) => $query->where('idstaff', $staffId))
            ->when(in_array($status, $bookingStatuses, true), fn ($query) => $query->where('status', $status))
            ->with(['layanan', 'staff', 'payment'])->orderBy('jam')->get();
        $badges = $this->badges->execute((int) $tenant->id, $bookings->toBase());

        $addOns = $canWalkIn ? app(GetBookingAddOnOptions::class)->execute($tenant, $schedules->pluck('idlayanan')->unique()->values()->all()) : [];
        $prices = app(PriceSlots::class)->execute($tenant, $schedules);
        // A cancelled booking frees its slot: it is listed under the day, not inside the slot, unless the owner filters on it.
        $fillsSlot = static fn (Booking $booking): bool => $booking->status !== BookingState::STATUS_CANCELLED
            || $status === BookingState::STATUS_CANCELLED;
        $bySlot = $bookings->whereNotNull('idschedule')->filter($fillsSlot)->groupBy('idschedule');
        $running = [];
        $ended = [];
        // Read once for all services, so a week or a month with many of them costs the same number of queries.
        $scheduledServices = $schedules->pluck('idlayanan')->map(fn ($id): int => (int) $id)->unique()->values()->all();
        $busyUnits = $schedules->isEmpty() ? [] : BookingRules::unitBusyRangesByService((int) $tenant->id, $scheduledServices, ...$bounds);
        $rosters = $schedules->isEmpty() ? [] : StaffRoster::forServices((int) $tenant->id, $scheduledServices, ...$bounds);
        $days = [];
        for ($day = $start->startOfDay(); $day->lte($end); $day = $day->addDay()) {
            $key = $day->toDateString();
            $days[$key] = ['label' => $day->translatedFormat('l, j M'), 'number' => $day->day, 'slots' => [], 'bookings' => [], 'weekBookings' => [], 'occupied' => 0, 'occupancy' => 0, 'booked' => 0, 'free' => 0,
                'closed' => $closedDates->has($key) ? ($closedDates->get($key) ?: 'Tutup') : null];
        }

        foreach ($schedules as $slot) {
            $key = CarbonImmutable::parse($slot->tanggal)->toDateString();
            $service = $slot->layanan;
            $range = BookingTimeRange::forSlot($key, (string) $slot->jam_mulai, (string) $slot->jam_selesai);
            $seats = (int) $slot->getAttribute('seats_taken');
            $capacity = $service instanceof Service ? max(1, (int) $service->kapasitas) : 1;
            $serviceName = $service instanceof Service ? $service->namalayanan : 'Layanan';
            $past = AvailabilityRules::isSlotPast($key, (string) $slot->jam_mulai);
            $closed = $slot->status !== 'tersedia' || $closedDates->has($key);
            $refusal = null;
            $available = false;
            if (! $closed && ! $past && $seats < $capacity && $service instanceof Service) {
                $refusal = AvailabilityRules::refusal($slot, seatsTaken: $seats, unitBusy: $busyUnits[$service->id] ?? [], dateBlocked: false, staff: $rosters[$service->id]);
                $available = $refusal === null;
            }
            $slotBookings = $bySlot->get($slot->id, collect());
            if (($status === 'available' && ! $available) || ($status === 'blocked' && ! $closed)
                || ($status === 'filled' && $seats === 0) || ($status === 'full' && $seats < $capacity)
                || ($staffId !== null && $seats > 0 && $slotBookings->isEmpty())
                || (in_array($status, $bookingStatuses, true) && $slotBookings->isEmpty())) {
                continue;
            }

            $running[$slot->id] = $range->start->lte($now) && $range->end->gt($now);
            $ended[$slot->id] = $range->end !== null && $range->end->lte($now);
            $days[$key]['occupied'] += (int) ($seats > 0);
            $days[$key]['free'] += (int) ($available && $seats === 0);
            $days[$key]['slots'][] = [
                'id' => $slot->id,
                'date' => $key,
                'service' => $serviceName,
                'service_id' => $slot->idlayanan,
                'picture' => $service instanceof Service ? $service->picture_url : ServiceArtwork::urlFor(null),
                'running' => $running[$slot->id],
                'time' => $range->label(),
                'start' => $range->startTime(),
                'startMinute' => $range->start->hour * 60 + $range->start->minute,
                'endMinute' => $range->start->hour * 60 + $range->start->minute + ($range->durationMinutes() ?? 0),
                'state' => match (true) {
                    $closed => 'Ditutup',
                    $seats > 0 => 'Terisi',
                    $past => 'Terlewat',
                    $available => 'Tersedia',
                    default => 'Tidak bisa dipesan',
                },
                'reason' => $refusal?->ownerLabel(),
                'price' => isset($prices[$slot->id]) ? Rupiah::format($prices[$slot->id]) : null,
                'capacity' => $capacity > 1 ? $seats.'/'.$capacity : null,
                'seatsLeft' => max(0, $capacity - $seats),
                'bookings' => $slotBookings->map(fn (Booking $booking): array => $this->bookingCard($booking, $badges[$booking->id][0], $ended[$slot->id]))->values()->all(),
                'walkIn' => $available && $canWalkIn,
                'addOns' => $addOns[$slot->idlayanan] ?? [],
                'walkInUrl' => route('owner.bookings.create', ['slot' => $slot->id, 'layanan' => $slot->idlayanan, 'tanggal' => $key, 'dari' => 'kalender']),
                'dateLabel' => $days[$key]['label'],
                'edit' => $canEdit && $seats === 0 && ! $past && ! $closedDates->has($key),
                'closed' => $closed,
                'override' => $slot->harga_override === null ? null : (int) $slot->harga_override,
                'updateUrl' => route('owner.schedule.slots.update', $slot),
            ];
        }

        $shownSlotIds = array_fill_keys($schedules->modelKeys(), true);
        foreach ($bookings as $booking) {
            $key = CarbonImmutable::parse($booking->tanggalbooking)->toDateString();
            if (! isset($days[$key])) {
                continue;
            }
            $days[$key]['booked'] += (int) $fillsSlot($booking);
            $card = $this->bookingCard($booking, $badges[$booking->id][0], $ended[$booking->idschedule] ?? $key < $today) + ['running' => $running[$booking->idschedule] ?? false];
            $days[$key]['weekBookings'][] = $card;
            if (! $fillsSlot($booking) || ! isset($shownSlotIds[$booking->idschedule])) {
                $days[$key]['bookings'][] = $card;
            }
        }

        foreach ($days as &$day) {
            $day['total'] = count($day['slots']);
            if ($day['slots'] !== []) {
                $day['occupancy'] = (int) round(100 * $day['occupied'] / count($day['slots']));
            }
        }
        unset($day);

        $todaySlots = $days[$bounds[0]]['slots'];
        $todayTime = $now->format('H:i');
        $columnOptions = ($serviceId === null ? $services : $services->where('id', $serviceId))
            ->map(fn (Service $service): array => ['id' => (int) $service->id, 'name' => $service->namalayanan, 'picture' => $service->picture_url, 'note' => ($service->durasi ?: 60).' '.($service->satuan_durasi ?: 'menit')])->values()->all();
        if ($unitMode) {
            $unitPictures = $services->flatMap(fn (Service $service) => $service->units->map(fn (Model $unit): array => ['id' => (int) $unit->getKey(), 'picture' => $service->picture_url]))->pluck('picture', 'id');
            $columnOptions = $units->where('is_active', true)
                ->when($unitId !== null, fn ($options) => $options->where('id', $unitId))
                ->map(fn (Unit $unit): array => ['id' => $unit->id, 'name' => $unit->name, 'picture' => $unitPictures[$unit->id] ?? ServiceArtwork::urlFor($unit->name), 'note' => (string) $unit->lokasi])->values()->all();
            $unitsByService = $services->mapWithKeys(fn (Service $service): array => [$service->id => $service->units->modelKeys()]);
            $todaySlots = collect($todaySlots)->flatMap(static fn (array $slot): array => array_map(
                static fn (int $id): array => $slot + ['column_id' => $id],
                $unitsByService->get($slot['service_id'], []),
            ))->values()->all();
        }
        $chosenColumns = array_map('intval', array_filter($request->array('columns'), fn ($value): bool => is_scalar($value)));
        $dayGrid = $view === 'day' ? $this->arrangeDayGrid->execute($columnOptions, $todaySlots, $chosenColumns, $bounds[0] === $today ? $todayTime : null,
            OpeningHour::where('idtenant', $tenant->id)->where('day_of_week', $date->dayOfWeekIso)->orderBy('opens_at')->get()
                ->map(fn (OpeningHour $hours): array => [(string) $hours->opens_at, (string) $hours->closes_at])->all()) : null;
        $weekGrid = $view === 'week' ? $this->arrangeWeekGrid->execute($days, $today, $todayTime, $status === 'blocked' ? 'Ditutup' : 'Tersedia') : null;
        $monthSummary = $view === 'month' ? $this->summarizeMonth->execute($days, $today, $status === '') : null;
        $hasEntries = array_any($days, fn (array $day): bool => $day['slots'] !== [] || $day['bookings'] !== [] || $day['closed'] !== null);
        $emptyPeriod = $hasEntries ? null : $this->emptyPeriod((int) $tenant->id, $days, $today);
        $strip = $view === 'day' ? app(GetDayOccupancy::class)->execute($tenant, $date->startOfWeek(), 7, $serviceId, $unitId) : [];
        $summary = $this->summary(collect($view === 'day' ? $strip : $days)->filter(fn (array $day): bool => $day['total'] > 0 && $day['closed'] === null));
        $monthOffset = $start->dayOfWeekIso - 1;
        $scheduleUrl = $canEdit ? route('owner.schedule') : null;
        $openSlotsUrl = $canEdit && ($monthSummary['empty']['from'] ?? null) !== null ? route('owner.schedule', ['tab' => 'slots', 'mulai' => $monthSummary['empty']['from']]) : null;

        return compact('views', 'view', 'date', 'dateLabel', 'previous', 'next', 'today', 'todayTime', 'monthOffset',
            'filters', 'services', 'units', 'staff', 'slotStatuses', 'statuses', 'unitMode', 'canViewUnits', 'days', 'dayGrid', 'weekGrid', 'monthSummary', 'hasEntries', 'emptyPeriod', 'scheduleUrl', 'openSlotsUrl', 'strip', 'summary');
    }

    /**
     * Why the shown period is empty: it has passed, its slots are not opened yet, or no opening hours exist.
     *
     * @param  array<string, array<string, mixed>>  $days
     * @return array{title: string, text: string, action: string}
     */
    private function emptyPeriod(int $tenantId, array $days, string $today): array
    {
        $lastOpened = DB::table('schedules')->where('idtenant', $tenantId)->max('tanggal');
        $hasHours = OpeningHour::where('idtenant', $tenantId)->exists();

        return match (true) {
            $lastOpened === null && ! $hasHours => [
                'title' => 'Belum ada jam buka',
                'text' => 'Atur jam buka sekali. Slot lalu terbuka otomatis setiap minggu dan pelanggan bisa memilih jamnya.',
                'action' => 'Atur jam buka',
            ],
            array_key_last($days) < $today => [
                'title' => 'Tidak ada slot di periode ini',
                'text' => 'Tanggal ini sudah lewat dan tidak punya slot atau booking.',
                'action' => 'Buka jadwal',
            ],
            default => [
                'title' => 'Slot di periode ini belum dibuka',
                'text' => $lastOpened !== null && substr((string) $lastOpened, 0, 10) >= $today
                    ? 'Slot baru terbuka sampai '.CarbonImmutable::parse((string) $lastOpened)->locale('id')->translatedFormat('l, j F Y').'.'
                    : 'Jam buka sudah diatur, tetapi belum ada slot yang bisa dipilih pelanggan.',
                'action' => 'Buka slot',
            ],
        };
    }

    /**
     * One sentence about the shown days: the busiest and the quietest, or that they are all alike.
     *
     * @param  Collection<covariant array-key, covariant array<string, mixed>>  $days
     */
    private function summary(Collection $days): string
    {
        $busiest = $days->sortByDesc('occupancy')->first();
        $quietest = $days->sortBy('occupancy')->first();
        if ($busiest === null || $busiest['occupancy'] === 0) {
            return 'Belum ada jam yang terisi di periode ini.';
        }
        $name = fn (array $day): string => str_replace(',', '', $day['label']);
        if ($days->count() > 1 && $quietest['occupancy'] === $busiest['occupancy']) {
            return 'Semua hari sama ramai, '.$busiest['occupancy'].'% terisi.';
        }
        $text = $name($busiest).' paling ramai, '.$busiest['occupancy'].'% terisi.';

        return $quietest['occupancy'] < $busiest['occupancy'] ? $text.' '.$name($quietest).' paling lengang, '.$quietest['occupancy'].'%.' : $text;
    }

    /** @return array{url: string, customer: string, service: string, staff: ?string, picture: string, status: string, statusLabel: string, toClose: bool, time: string} */
    private function bookingCard(Booking $booking, string $label, bool $ended): array
    {
        $service = $booking->layanan;
        $toClose = $ended && $booking->status === BookingState::STATUS_PAID;

        return [
            'url' => route('owner.bookings.panel', $booking->id),
            'customer' => $booking->namapelanggan,
            'service' => $service instanceof Service ? $service->namalayanan : 'Layanan',
            'staff' => $booking->staffName(),
            'picture' => $service instanceof Service ? $service->picture_url : ServiceArtwork::urlFor(null),
            'status' => $booking->status,
            'statusLabel' => $toClose ? 'Belum ditutup' : $label,
            'toClose' => $toClose,
            'time' => substr((string) $booking->jam, 0, 5),
        ];
    }
}
