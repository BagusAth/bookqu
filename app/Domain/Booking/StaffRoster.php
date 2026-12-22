<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Domain\Subscription\EntitlementRules;
use App\Models\Booking;
use App\Models\Staff;
use App\Models\Subscription;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Who can serve a slot of a service (D-032 points 9 and 13). A staff member serves one booking at a time across
 * all services; the busy times come from BookingRules, the one home of the occupancy rule (INV-BOOK-03).
 *
 * A service without linked staff needs nobody and behaves as before. A service with linked staff is bookable
 * only while one of them is active, inside the plan limit, at work and free.
 */
final class StaffRoster
{
    /**
     * @param  list<Staff>  $members
     * @param  array<int, array<string, list<array{0: Carbon, 1: Carbon, 2: int}>>>  $busy
     */
    private function __construct(
        public readonly bool $required,
        public readonly array $members,
        private readonly array $busy,
    ) {}

    /** @param ?int $staffId only this person, when the customer or the team chose one */
    public static function forService(int $tenantId, int $serviceId, string $firstDate, string $lastDate, ?int $excludeBookingId = null, ?int $staffId = null): self
    {
        return self::forServices($tenantId, [$serviceId], $firstDate, $lastDate, $excludeBookingId, $staffId)[$serviceId];
    }

    /**
     * The rosters of several services with one read of the staff and their bookings.
     *
     * @param  list<int>  $serviceIds
     * @return array<int, self> keyed by service id
     */
    public static function forServices(int $tenantId, array $serviceIds, string $firstDate, string $lastDate, ?int $excludeBookingId = null, ?int $staffId = null): array
    {
        $linked = [];
        foreach (DB::table('service_staff')->join('staff', 'staff.id', '=', 'service_staff.idstaff')
            ->whereIn('service_staff.idservice', $serviceIds)->where('staff.idtenant', $tenantId)
            ->get(['service_staff.idservice', 'staff.id']) as $link) {
            $linked[(int) $link->idservice][] = (int) $link->id;
        }

        $bookable = $linked === [] ? [] : array_values(array_filter(self::bookable($tenantId),
            fn (Staff $staff): bool => $staffId === null || (int) $staff->id === $staffId));
        $ids = array_values(array_intersect(array_map(fn (Staff $staff): int => (int) $staff->id, $bookable), array_merge(...array_values($linked))));
        $busy = BookingRules::staffBusyRanges($tenantId, $ids, $firstDate, $lastDate, $excludeBookingId);

        $rosters = [];
        foreach ($serviceIds as $serviceId) {
            $rosters[$serviceId] = isset($linked[$serviceId])
                ? new self(true, array_values(array_filter($bookable, fn (Staff $staff): bool => in_array((int) $staff->id, $linked[$serviceId], true))), $busy)
                : new self($staffId !== null, [], []);
        }

        return $rosters;
    }

    /**
     * Who can serve an existing booking on another slot: its own staff member, also when that person is no
     * longer offered to new customers, or anyone when the booking has none yet.
     */
    public static function forBooking(Booking $booking, string $firstDate, string $lastDate): self
    {
        $tenantId = (int) $booking->idtenant;
        if ($booking->idstaff === null) {
            return self::forService($tenantId, (int) $booking->idlayanan, $firstDate, $lastDate, (int) $booking->id);
        }
        $staff = app(TenantContext::class)->run($tenantId, fn (): array => array_values(Staff::query()
            ->where('idtenant', $tenantId)->whereKey($booking->idstaff)->get()->all()));

        return self::withBusy($tenantId, $staff, $firstDate, $lastDate, (int) $booking->id);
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
            // No schedule is left out: a second booking on the same slot also needs this person.
            if (self::worksAt($staff->working_hours, $date, $start, $end)
                && ! BookingRules::slotHitsBusyUnit($this->busy[(int) $staff->id] ?? [], 0, $date, $start, $end)) {
                $free[] = (int) $staff->id;
            }
        }

        return $free;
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
        $day = $hours[Carbon::parse($date)->dayOfWeekIso] ?? null;
        if ($day === null) {
            return false;
        }
        $slot = BookingTimeRange::forSlot($date, $start, $end);
        // Read as a slot too, so 23:59 means midnight.
        $shift = BookingTimeRange::forSlot($date, $day['start'], $day['end']);

        return $slot->start->gte($shift->start) && $slot->end !== null && $shift->end !== null && $slot->end->lte($shift->end);
    }

    /** @param list<Staff> $members */
    private static function withBusy(int $tenantId, array $members, string $firstDate, string $lastDate, ?int $excludeBookingId): self
    {
        $ids = array_map(fn (Staff $staff): int => (int) $staff->id, $members);

        return new self(true, $members, BookingRules::staffBusyRanges($tenantId, $ids, $firstDate, $lastDate, $excludeBookingId));
    }
}
