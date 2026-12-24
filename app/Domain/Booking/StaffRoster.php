<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Domain\Subscription\EntitlementRules;
use App\Models\Booking;
use App\Models\Staff;
use App\Models\Subscription;
use App\Support\TenantContext;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Who can serve a slot of a service (D-032 points 9 and 13). A staff member serves one booking at a time across
 * all services; the busy times come from BookingRules, the one home of the occupancy rule (INV-BOOK-03).
 *
 * A service without linked staff needs nobody and behaves as before. A service with linked staff is bookable
 * only while one of them is active, inside the plan limit, at work and free. A booking made before the business
 * had staff has nobody: a person that such a booking still needs is not free for another one (BQ-190).
 */
final class StaffRoster
{
    /**
     * @param  list<Staff>  $members
     * @param  array<int, array<string, list<array{0: Carbon, 1: Carbon, 2: int}>>>  $busy
     * @param  list<array{start: CarbonImmutable, end: CarbonImmutable, candidates: list<int>}>  $waiting  bookings without a person, with who could serve them
     */
    private function __construct(
        public readonly bool $required,
        public readonly array $members,
        private readonly array $busy,
        private readonly array $waiting = [],
    ) {}

    /** @param ?int $staffId only this person, when the customer or the team chose one */
    public static function forService(int $tenantId, int $serviceId, string $firstDate, string $lastDate, int|array|null $excludeBookingId = null, ?int $staffId = null): self
    {
        return self::forServices($tenantId, [$serviceId], $firstDate, $lastDate, $excludeBookingId, $staffId)[$serviceId];
    }

    /**
     * The rosters of several services with one read of the staff and their bookings.
     *
     * @param  list<int>  $serviceIds
     * @return array<int, self> keyed by service id
     */
    public static function forServices(int $tenantId, array $serviceIds, string $firstDate, string $lastDate, int|array|null $excludeBookingId = null, ?int $staffId = null): array
    {
        [$linked, $offered, $busy, $waiting] = self::load($tenantId, $serviceIds, $firstDate, $lastDate, $excludeBookingId);

        $rosters = [];
        foreach ($serviceIds as $serviceId) {
            $rosters[$serviceId] = isset($linked[$serviceId])
                ? new self(true, array_values(array_filter($offered, fn (Staff $staff): bool => in_array((int) $staff->id, $linked[$serviceId], true)
                    && ($staffId === null || (int) $staff->id === $staffId))), $busy, $waiting)
                : new self($staffId !== null, [], []);
        }

        return $rosters;
    }

    /**
     * Staff ids per service, the staff on offer, their busy times and the bookings that still wait for a person.
     * Everything stays empty when none of `$serviceIds` has staff.
     *
     * @param  list<int>  $serviceIds
     * @return array{0: array<int, list<int>>, 1: list<Staff>, 2: array<int, array<string, list<array{0: Carbon, 1: Carbon, 2: int}>>>, 3: list<array{start: CarbonImmutable, end: CarbonImmutable, candidates: list<int>}>}
     */
    private static function load(int $tenantId, array $serviceIds, string $firstDate, string $lastDate, int|array|null $excludeBookingId): array
    {
        $linked = [];
        foreach (DB::table('service_staff')->join('staff', 'staff.id', '=', 'service_staff.idstaff')
            ->where('staff.idtenant', $tenantId)->get(['service_staff.idservice', 'staff.id']) as $link) {
            $linked[(int) $link->idservice][] = (int) $link->id;
        }
        if (array_intersect($serviceIds, array_keys($linked)) === []) {
            return [[], [], [], []];
        }

        $offered = self::bookable($tenantId);
        $busy = BookingRules::staffBusyRanges($tenantId, array_map(fn (Staff $staff): int => (int) $staff->id, $offered), $firstDate, $lastDate, $excludeBookingId);

        $waiting = [];
        foreach (BookingRules::bookingsWithoutStaff($tenantId, array_keys($linked), $firstDate, $lastDate, $excludeBookingId) as $booking) {
            $candidates = [];
            foreach ($offered as $staff) {
                if (in_array((int) $staff->id, $linked[$booking['service']], true) && self::isFree($staff, $busy, $booking['date'], $booking['start'], $booking['end'])) {
                    $candidates[] = (int) $staff->id;
                }
            }
            if ($candidates !== []) {
                $range = BookingTimeRange::forSlot($booking['date'], $booking['start'], $booking['end']);
                $waiting[] = ['start' => $range->start, 'end' => $range->end ?? $range->start, 'candidates' => $candidates];
            }
        }

        return [$linked, $offered, $busy, $waiting];
    }

    /**
     * Who can serve an existing booking on another slot: its own staff member, also when that person is no
     * longer offered to new customers, or anyone when the booking has none yet.
     *
     * @param  int|list<int>|null  $excludeBookingId  every booking that moves along; null means only this one
     */
    public static function forBooking(Booking $booking, string $firstDate, string $lastDate, int|array|null $excludeBookingId = null): self
    {
        $tenantId = (int) $booking->idtenant;
        $excludeBookingId ??= (int) $booking->id;
        if ($booking->idstaff === null) {
            return self::forService($tenantId, (int) $booking->idlayanan, $firstDate, $lastDate, $excludeBookingId);
        }
        $staff = app(TenantContext::class)->run($tenantId, fn (): array => array_values(Staff::query()
            ->where('idtenant', $tenantId)->whereKey($booking->idstaff)->get()->all()));

        $waiting = self::load($tenantId, [(int) $booking->idlayanan], $firstDate, $lastDate, $excludeBookingId)[3];

        return new self(true, $staff, BookingRules::staffBusyRanges($tenantId, [(int) $booking->idstaff], $firstDate, $lastDate, $excludeBookingId), $waiting);
    }

    /**
     * The staff customers can book now: active, in the owner's order, up to the plan limit. Nothing is written
     * when a plan ends, so an upgrade brings everyone back (ADR-0025 decision 4).
     *
     * @return list<Staff>
     */
    public static function bookable(int $tenantId): array
    {
        return app(TenantContext::class)->run($tenantId, function () use ($tenantId): array {
            $active = Staff::query()->where('idtenant', $tenantId)->where('is_active', true)->orderBy('position')->orderBy('id')->get()->all();
            $subscription = Subscription::with('plan')->where('idtenant', $tenantId)->latest('id')->first();

            return array_slice(array_values($active), 0, EntitlementRules::bookableStaff($subscription, count($active)));
        });
    }

    /** @return list<int> staff ids free for the whole slot, in the owner's order */
    public function freeFor(string $date, string $start, string $end): array
    {
        $free = [];
        foreach ($this->members as $staff) {
            if (self::isFree($staff, $this->busy, $date, $start, $end)) {
                $free[] = (int) $staff->id;
            }
        }
        if ($free === [] || $this->waiting === []) {
            return $free;
        }

        $range = BookingTimeRange::forSlot($date, $start, $end);
        $waiting = array_column(array_filter($this->waiting, fn (array $booking): bool => $booking['start']->lt($range->end ?? $range->start) && $booking['end']->gt($range->start)), 'candidates');
        $served = self::served($waiting);

        return array_values(array_filter($free, fn (int $id): bool => self::served($waiting, without: $id) === $served));
    }

    /**
     * How many of these bookings can each get a person of their own (augmenting paths).
     *
     * @param  list<list<int>>  $bookings  staff ids that can serve each booking
     */
    private static function served(array $bookings, ?int $without = null): int
    {
        $holder = [];
        $place = function (int $booking, array &$tried) use (&$place, &$holder, $bookings, $without): bool {
            foreach ($bookings[$booking] as $id) {
                if ($id === $without || isset($tried[$id])) {
                    continue;
                }
                $tried[$id] = true;
                if (! isset($holder[$id]) || $place($holder[$id], $tried)) {
                    $holder[$id] = $booking;

                    return true;
                }
            }

            return false;
        };
        foreach (array_keys($bookings) as $booking) {
            $tried = [];
            $place($booking, $tried);
        }

        return count($holder);
    }

    /**
     * At work and without a booking at that time. No schedule is left out: a second booking on the same slot also
     * needs this person.
     *
     * @param  array<int, array<string, list<array{0: Carbon, 1: Carbon, 2: int}>>>  $busy
     */
    private static function isFree(Staff $staff, array $busy, string $date, string $start, string $end): bool
    {
        return self::worksAt($staff->working_hours, $date, $start, $end)
            && ! BookingRules::slotHitsBusyUnit($busy[(int) $staff->id] ?? [], 0, $date, $start, $end);
    }

    public function canServe(string $date, string $start, string $end): bool
    {
        return ! $this->required || $this->freeFor($date, $start, $end) !== [];
    }

    /**
     * One person who is free for every slot, or null: the one with the fewest bookings that day, then the
     * owner's order.
     *
     * @param  iterable<object>  $schedules
     */
    public function pick(iterable $schedules): ?int
    {
        $candidates = array_map(fn (Staff $staff): int => (int) $staff->id, $this->members);
        $load = [];
        foreach ($schedules as $schedule) {
            $date = Carbon::parse($schedule->tanggal)->toDateString();
            $candidates = array_values(array_intersect($candidates, $this->freeFor($date, (string) $schedule->jam_mulai, (string) $schedule->jam_selesai)));
            foreach ($candidates as $id) {
                $load[$id] = count($this->busy[$id][$date] ?? []);
            }
        }
        usort($candidates, fn (int $a, int $b): int => ($load[$a] ?? 0) <=> ($load[$b] ?? 0));

        return $candidates[0] ?? null;
    }

    /** @param array<int|string, array{start: string, end: string}>|null $hours null follows every open slot */
    public static function worksAt(?array $hours, string $date, string $start, string $end): bool
    {
        if ($hours === null) {
            return true;
        }
        $slot = BookingTimeRange::forSlot($date, $start, $end);
        // Yesterday's shift too: it may end after midnight.
        foreach ([$date, Carbon::parse($date)->subDay()->toDateString()] as $shiftDate) {
            $day = $hours[Carbon::parse($shiftDate)->dayOfWeekIso] ?? null;
            if ($day === null) {
                continue;
            }
            // Read as a slot too, so 23:59 means midnight.
            $shift = BookingTimeRange::forSlot($shiftDate, $day['start'], $day['end']);
            if ($slot->start->gte($shift->start) && $slot->end !== null && $shift->end !== null && $slot->end->lte($shift->end)) {
                return true;
            }
        }

        return false;
    }
}
