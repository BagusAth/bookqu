<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Domain\Booking\BookingRules;
use App\Domain\Booking\StaffRoster;
use App\Domain\Booking\UnitUtilisation;
use App\Models\Schedule;
use App\Models\Staff;
use App\Support\ReportPeriod;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

/**
 * Completed bookings, net revenue and occupancy per staff member (D-032 point 6), with the definitions of
 * GetReport. Occupancy is the time a person is booked over the time they could be booked: the open slots of the
 * services they do now, inside their working hours. Work without a person is one row, so the money adds up.
 */
final class GetReportStaff
{
    public const NONE = 'Tanpa staf';

    public function __construct(private GetReportBookings $bookings, private GetReportRevenue $revenue) {}

    /**
     * @param  Collection<int, Schedule>  $slots
     * @return list<array{name: string, completed: int, revenue: float, usedMinutes: int, offeredMinutes: int, rate: ?float}>
     */
    public function execute(int $tenantId, ReportPeriod $period, Collection $slots): array
    {
        $completed = $this->bookings->completedPerStaff($tenantId, $period);
        $revenue = $this->revenue->netPerStaff($tenantId, $period);
        $staff = Staff::where('idtenant', $tenantId)->with('services:id')->orderBy('position')->orderBy('id')->get();
        $busy = BookingRules::staffBusyRanges($tenantId, array_map('intval', $staff->modelKeys()), $period->start->format('Y-m-d'), $period->end->format('Y-m-d'));

        $rows = [];
        foreach ($staff as $member) {
            $id = (int) $member->id;
            $time = $this->utilisation($member, $slots, $busy[$id] ?? []);
            $row = ['name' => $member->name, 'completed' => $completed[$id] ?? 0, 'revenue' => $revenue[$id] ?? 0.0] + $time;
            // Someone who no longer works here appears only for the periods they worked in.
            if ($member->is_active || $row['completed'] > 0 || $row['revenue'] != 0.0 || $row['usedMinutes'] > 0) {
                $rows[] = $row;
            }
        }
        // Most completed sessions first, then money; equal people keep the order of the Staf tab.
        usort($rows, fn (array $a, array $b): int => [$b['completed'], $b['revenue']] <=> [$a['completed'], $a['revenue']]);
        if (($completed[0] ?? 0) > 0 || ($revenue[0] ?? 0.0) != 0.0) {
            $rows[] = ['name' => self::NONE, 'completed' => $completed[0] ?? 0, 'revenue' => $revenue[0] ?? 0.0, 'usedMinutes' => 0, 'offeredMinutes' => 0, 'rate' => null];
        }

        return $rows;
    }

    /**
     * @param  Collection<int, Schedule>  $slots
     * @param  array<string, list<array{0: Carbon, 1: Carbon, 2: int}>>  $busy
     * @return array{usedMinutes: int, offeredMinutes: int, rate: ?float}
     */
    private function utilisation(Staff $member, Collection $slots, array $busy): array
    {
        $held = [];
        foreach ($busy as $ranges) {
            foreach ($ranges as $range) {
                $held[$range[2]] = true;
            }
        }
        $services = array_fill_keys(array_map('intval', $member->services->modelKeys()), true);

        $own = [];
        foreach ($slots as $slot) {
            $isHeld = isset($held[(int) $slot->id]);
            if ($isHeld || ($member->is_active && isset($services[(int) $slot->idlayanan])
                && StaffRoster::worksAt($member->working_hours, Carbon::parse($slot->tanggal)->toDateString(), (string) $slot->jam_mulai, (string) $slot->jam_selesai))) {
                $own[] = (clone $slot)->setAttribute('seats_taken', $isHeld ? 1 : 0);
            }
        }
        $time = UnitUtilisation::forSlots($own);

        return ['usedMinutes' => $time['usedMinutes'], 'offeredMinutes' => $time['offeredMinutes'], 'rate' => $time['offeredMinutes'] > 0 ? $time['rate'] : null];
    }
}
