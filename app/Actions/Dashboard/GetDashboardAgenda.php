<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Actions\Booking\ListWalkInSlots;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Booking\BookingTimeRange;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Team\TenantPermission;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Tenant;
use App\Support\StatusBadge;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/**
 * The sessions Beranda lists: the bookings and free slots of today, tomorrow, and the next booking when
 * today is empty.
 */
final class GetDashboardAgenda
{
    /**
     * @param  Collection<int, Booking>  $bookings
     * @param  array<int, BookingTimeRange>  $ranges
     * @param  array<int|string, list<Booking>>  $paymentGroups
     * @return list<array<string, mixed>>
     */
    public function todayRows(Collection $bookings, array $ranges, array $paymentGroups, string $role, Carbon $now): array
    {
        $canComplete = TenantPermission::allowsRole($role, 'bookings.complete');
        $canNoShow = TenantPermission::allowsRole($role, 'bookings.no_show');

        return $bookings->map(function (Booking $booking) use ($ranges, $now, $canComplete, $canNoShow, $paymentGroups): array {
            $range = $ranges[(int) $booking->id] ?? null;
            $start = $range?->startTime() ?? substr((string) $booking->jam, 0, 5);
            $end = $range?->endTime();
            $payment = $booking->payment;
            $hasActions = $booking->status === BookingState::STATUS_PAID
                && ($booking->idpayment === null || $payment instanceof Payment && BookingRules::onlinePaymentHoldEnd($booking, $payment) === null);
            $group = $paymentGroups[$booking->idpayment] ?? [$booking];
            $statusUrl = route('owner.bookings.status', $booking->id);

            return [
                'id' => (int) $booking->id,
                'code' => (string) ($booking->booking_code ?: 'BKQ-'.$booking->id),
                'time' => self::dotted($range?->label() ?? $start),
                'start' => $start,
                'customer' => (string) $booking->namapelanggan,
                'service' => (string) ($booking->layanan->namalayanan ?? '-'),
                'status' => array_combine(['label', 'tone'], StatusBadge::for('booking', (string) $booking->status)),
                'payment' => $booking->payment instanceof Payment
                    ? array_combine(['label', 'tone'], StatusBadge::for('payment', (string) $booking->payment->status))
                    : ['label' => 'Tanpa pembayaran online', 'tone' => 'neutral'],
                'in_progress' => $end !== null && $start <= $now->format('H:i') && $now->format('H:i') < $end
                    && in_array($booking->status, [BookingState::STATUS_PAID, BookingState::STATUS_PENDING], true),
                'panel_url' => Route::has('owner.bookings.panel') ? route('owner.bookings.panel', $booking->id) : null,
                'href' => route('owner.bookings', ['katakunci' => $booking->booking_code ?: $booking->id]),
                'complete_url' => $hasActions && $canComplete && $range !== null && BookingRules::sessionHasStarted($range, $now)
                    ? $statusUrl : null,
                'no_show_url' => $hasActions && $canNoShow
                    && array_all($group, fn (Booking $row): bool => BookingState::canTransition($row->status, BookingState::STATUS_NO_SHOW))
                    && BookingRules::sessionHasEnded($group, $now) ? $statusUrl : null,
            ];
        })->values()->all();
    }

    /**
     * Slots of today that can still be recorded as a walk-in, for the open rows between the bookings.
     *
     * @param  Collection<int, Booking>  $todayBookings
     * @return list<array<string, mixed>>
     */
    public function emptySlots(Tenant $tenant, string $role, Collection $todayBookings, Carbon $today): array
    {
        if (! TenantPermission::allowsRole($role, 'bookings.walkin') || ! EntitlementRules::hasEffectivePlan($tenant->subscription()->with('plan')->first())) {
            return [];
        }

        $picker = app(ListWalkInSlots::class)->picker($tenant, $today->toDateString());
        $occupiedSchedules = $todayBookings->pluck('idschedule')->all();

        return collect($picker['slots'])->where('available', true)->whereNotIn('id', $occupiedSchedules)
            ->map(fn (array $slot): array => [
                'id' => $slot['id'], 'service_id' => $slot['service'],
                'date' => $today->toDateString(), 'start' => $slot['start'], 'label' => self::dotted($slot['label']),
            ])->values()->all();
    }

    /**
     * @return array{count: int, first_time: string|null, first_customer: string|null, date: string, bookings: list<array<string, mixed>>}
     */
    public function tomorrow(Tenant $tenant): array
    {
        $date = Carbon::tomorrow('Asia/Jakarta');
        $bookings = Booking::where('idtenant', $tenant->id)
            ->whereDate('tanggalbooking', $date)
            ->where('status', '!=', BookingState::STATUS_CANCELLED)
            ->orderBy('jam')
            ->get(['id', 'jam', 'namapelanggan', 'status']);
        $first = $bookings->first();

        return [
            'count' => $bookings->count(),
            'first_time' => $first ? self::dotted(substr((string) $first->jam, 0, 5)) : null,
            'first_customer' => $first ? (string) $first->namapelanggan : null,
            'date' => $date->locale('id')->translatedFormat('l, j M'),
            'bookings' => $bookings->take(5)->map(fn (Booking $booking): array => [
                'customer' => $booking->namapelanggan,
                'time' => self::dotted(substr((string) $booking->jam, 0, 5)),
                'status' => BookingState::formatLabel($booking->status),
                'url' => route('owner.bookings.panel', $booking->id),
            ])->values()->all(),
        ];
    }

    /**
     * The next booking after today, for the empty-day message.
     *
     * @return array{date: string, time: string, customer: string}|null
     */
    public function nextBooking(Tenant $tenant): ?array
    {
        $next = Booking::where('idtenant', $tenant->id)
            ->whereDate('tanggalbooking', '>', Carbon::today())
            ->where('status', '!=', BookingState::STATUS_CANCELLED)
            ->orderBy('tanggalbooking')
            ->orderBy('jam')
            ->first(['id', 'tanggalbooking', 'jam', 'namapelanggan']);

        return $next === null ? null : [
            'date' => Carbon::parse((string) $next->tanggalbooking)->locale('id')->translatedFormat('l, j M'),
            'time' => self::dotted(substr((string) $next->jam, 0, 5)),
            'customer' => (string) $next->namapelanggan,
        ];
    }

    /**
     * Clock times as the owner portal shows them, "08.00 – 09.00" (Papan Jadwal prototype, T-20).
     * Only display strings go through here; `start` keeps "H:i" for the rail's own arithmetic.
     */
    private static function dotted(string $text): string
    {
        return (string) preg_replace('/\b(\d{2}):(\d{2})\b/', '$1.$2', $text);
    }
}
