<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Tenant;
use App\Support\DateIs;
use App\Support\Rupiah;
use Carbon\Carbon;

/**
 * The figures of today on Beranda; the amount only for roles that may see revenue (AC-BRD-02, AC-BRD-03).
 */
final class GetDashboardFigures
{
    /**
     * @return list<array<string, string|int>>
     */
    public function execute(Tenant $tenant, int $bookingsToday, bool $canViewRevenue, bool $fullDashboard = true): array
    {
        // Basic shows only the bookings of today (D-032 point 4).
        $figures = [['key' => 'bookings', 'label' => 'Booking hari ini', 'value' => (string) $bookingsToday, 'hint' => 'Online dan dicatat kasir']];
        if (! $fullDashboard) {
            return $figures;
        }

        $waiting = BookingRules::applyOccupiesSlotCondition(
            Booking::where('idtenant', $tenant->id)->where('status', BookingState::STATUS_PENDING),
        )->count();

        $slotsToday = Schedule::where('idtenant', $tenant->id)->where(DateIs::on('tanggal', Carbon::today()));
        $totalSlots = (clone $slotsToday)->count();
        $occupiedSlots = (clone $slotsToday)->whereExists(function ($bookings): void {
            $bookings->selectRaw('1')->from('bookings')->whereColumn('bookings.idschedule', 'schedules.id');
            BookingRules::applyOccupiesSlotCondition($bookings);
        })->count();

        $figures[] = ['key' => 'waiting', 'label' => 'Menunggu bayar, semua tanggal', 'value' => (string) $waiting, 'hint' => 'Booking yang slotnya masih ditahan'];

        if ($canViewRevenue) {
            // AC-BRD-02: successful booking payments created today, gross: what customers paid, walk-ins included.
            $revenueOf = fn (Carbon $day): string => Rupiah::format((float) Payment::where('idtenant', $tenant->id)
                ->where('tipe', 'booking')
                ->where('status', 'sukses')
                ->whereBetween('created_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
                ->sum('jumlah'));
            $figures[] = ['key' => 'revenue', 'label' => 'Pendapatan hari ini', 'value' => $revenueOf(Carbon::today()), 'hint' => 'Dibayar pelanggan, sebelum biaya', 'yesterday' => $revenueOf(Carbon::yesterday())];
        }

        $figures[] = [
            'key' => 'occupancy', 'label' => 'Slot terisi hari ini',
            'value' => $totalSlots > 0 ? (int) round($occupiedSlots / $totalSlots * 100).'%' : '–',
            'hint' => $totalSlots > 0 ? $occupiedSlots.' dari '.$totalSlots.' slot' : 'Belum ada slot hari ini',
            'taken' => $occupiedSlots, 'total' => $totalSlots,
        ];

        return $figures;
    }
}
