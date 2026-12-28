<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Actions\Booking\GetBookingBadges;
use App\Actions\Booking\ListWalkInSlots;
use App\Actions\Customer\GetCustomerPanel;
use App\Actions\Schedule\GetDayOccupancy;
use App\Actions\Schedule\GetSlotRunway;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Booking\BookingTimeRange;
use App\Domain\Booking\LapsedBooking;
use App\Domain\Team\TenantPermission;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\DateIs;
use App\Support\ServiceArtwork;
use App\Support\ShortName;
use App\Support\StatusBadge;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/**
 * The sessions Beranda lists: the bookings and free slots of today, tomorrow, and the next booking when
 * today is empty.
 */
final class GetDashboardAgenda
{
    private const BOARD_ROWS = 6;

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

        $badges = $bookings->isEmpty() ? [] : app(GetBookingBadges::class)->execute((int) $bookings->first()->idtenant, $bookings->toBase());
        $lapsed = $bookings->isEmpty() ? [] : LapsedBooking::ids((int) $bookings->first()->idtenant, $bookings->toBase());

        return $bookings->map(function (Booking $booking) use ($badges, $lapsed, $ranges, $now, $canComplete, $canNoShow, $paymentGroups): array {
            $range = $ranges[(int) $booking->id] ?? null;
            $start = $range?->startTime() ?? substr((string) $booking->jam, 0, 5);
            $end = $range?->endTime();
            $payment = $booking->payment;
            $hasActions = $booking->status === BookingState::STATUS_PAID
                && ($booking->idpayment === null || $payment instanceof Payment && BookingRules::onlinePaymentHoldEnd($booking, $payment) === null);
            $group = $paymentGroups[$booking->idpayment] ?? [$booking];
            $statusUrl = route('owner.bookings.status', $booking->id);
            // Never paid and no longer held: the customer is not coming, so it is not a booking of today.
            $isLapsed = in_array((int) $booking->id, $lapsed, true);

            return [
                'id' => (int) $booking->id,
                'code' => (string) ($booking->booking_code ?: 'BKQ-'.$booking->id),
                'time' => self::dotted($range?->label() ?? $start),
                'start' => $start,
                'end' => $end,
                'service_id' => (int) $booking->idlayanan,
                'picture' => $booking->layanan->picture_url ?? ServiceArtwork::urlFor(null),
                'customer' => (string) $booking->namapelanggan,
                'short' => ShortName::of((string) $booking->namapelanggan),
                'chat' => GetCustomerPanel::whatsAppUrl((string) $booking->nomorhp),
                'staff' => $booking->staffName(),
                'service' => (string) ($booking->layanan->namalayanan ?? '-'),
                'status' => array_combine(['label', 'tone'], $badges[(int) $booking->id]),
                'lapsed' => $isLapsed,
                'payment' => $booking->payment instanceof Payment
                    ? array_combine(['label', 'tone'], StatusBadge::for('payment', (string) $booking->payment->status))
                    : ['label' => 'Tanpa pembayaran online', 'tone' => 'neutral'],
                'in_progress' => ! $isLapsed && $end !== null && $start <= $now->format('H:i') && $now->format('H:i') < $end
                    && in_array($booking->status, [BookingState::STATUS_PAID, BookingState::STATUS_PENDING], true),
                // The same rule as "Perlu tindakan" on Booking: paid, over and not marked yet.
                'to_close' => $booking->status === BookingState::STATUS_PAID && $range !== null && BookingRules::sessionHasEnded([$booking], $now),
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
        if (! TenantPermission::allowsRole($role, 'bookings.walkin')) {
            return [];
        }

        $picker = app(ListWalkInSlots::class)->picker($tenant, $today->toDateString());
        $occupiedSchedules = $todayBookings->pluck('idschedule')->all();

        return collect($picker['slots'])->where('available', true)->whereNotIn('id', $occupiedSchedules)
            ->map(fn (array $slot): array => [
                'id' => $slot['id'], 'service_id' => $slot['service'],
                'date' => $today->toDateString(), 'start' => $slot['start'], 'end' => $slot['end'], 'label' => self::dotted($slot['label']),
                'url' => route('owner.bookings.create', ['slot' => $slot['id'], 'layanan' => $slot['service'], 'tanggal' => $today->toDateString()]),
            ])->values()->all();
    }

    /** The first day after today with a slot customers can book, in words, or null when none is open. */
    public function nextOpenDay(Tenant $tenant, Carbon $today): ?string
    {
        $next = collect(app(GetSlotRunway::class)->execute($tenant))->pluck('next_open')->filter()
            ->filter(fn (string $date): bool => $date > $today->toDateString())->min();

        return match (true) {
            $next === null => null,
            $next === $today->copy()->addDay()->toDateString() => 'besok',
            default => Carbon::parse($next)->locale('id')->translatedFormat('l, j M'),
        };
    }

    /**
     * The three days after today with their number of bookings and how full they are, for a day without bookings.
     *
     * @return list<array{label: string, bookings: int, occupancy: int, note: string|null, url: string}>
     */
    public function ahead(Tenant $tenant): array
    {
        $from = CarbonImmutable::tomorrow('Asia/Jakarta');
        $bookings = LapsedBooking::exclude(Booking::where('idtenant', $tenant->id)->where('status', '!=', BookingState::STATUS_CANCELLED))
            ->whereBetween('tanggalbooking', [$from->toDateString(), $from->addDays(2)->endOfDay()->toDateTimeString()])
            ->toBase()->pluck('tanggalbooking')->countBy(fn (string $date): string => substr($date, 0, 10));

        return collect(app(GetDayOccupancy::class)->execute($tenant, $from, 3))
            ->map(fn (array $day, string $date): array => [
                'label' => $date === $from->toDateString() ? 'Besok' : $day['label'],
                'bookings' => (int) $bookings->get($date, 0),
                'occupancy' => $day['occupancy'],
                'note' => $day['closed'] ?? ($day['total'] === 0 ? 'Belum ada slot' : null),
                'url' => route('owner.calendar', ['date' => $date]),
            ])->values()->all();
    }

    /**
     * The board of today: one row per service with bookings or slots, and the hours they span (minutes from
     * midnight, whole hours). Services with bookings come first; the rest are counted when there are many.
     *
     * @param  Collection<int, Booking>  $bookings
     * @param  array<int, BookingTimeRange>  $ranges
     * @return array{from: int, to: int, services: list<array{id: int, name: string, picture: string, duration: string}>, hidden: int}
     */
    public function board(Tenant $tenant, Collection $bookings, array $ranges, Carbon $today): array
    {
        $schedules = Schedule::where('idtenant', $tenant->id)->where(DateIs::on('tanggal', $today))->toBase()
            ->get(['idlayanan', 'jam_mulai', 'jam_selesai']);
        $minutes = static fn (string $time): int => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
        $starts = $schedules->map(fn (object $slot): int => $minutes((string) $slot->jam_mulai))->all();
        $ends = $schedules->map(fn (object $slot): int => $minutes((string) $slot->jam_selesai))->all();
        foreach ($bookings as $booking) {
            $starts[] = $minutes($ranges[(int) $booking->id]->startTime());
            $ends[] = $minutes($ranges[(int) $booking->id]->endTime());
        }
        // A session that ends at or after midnight fills the row to the end of the day.
        $overnight = array_filter($ends, fn (int $end, int $index): bool => $end <= $starts[$index], ARRAY_FILTER_USE_BOTH) !== [];

        $booked = $bookings->countBy('idlayanan');
        $services = Service::where('idtenant', $tenant->id)
            ->whereIn('id', $schedules->pluck('idlayanan')->merge($bookings->pluck('idlayanan'))->unique()->values())
            ->orderBy('namalayanan')->get()
            ->sortByDesc(fn (Service $service): bool => $booked->has($service->id))->values();
        $shown = $services->take(max(self::BOARD_ROWS, $booked->count()));

        return [
            'from' => $starts === [] ? 0 : intdiv(min($starts), 60) * 60,
            'to' => $ends === [] ? 0 : ($overnight ? 1440 : (int) ceil(max($ends) / 60) * 60),
            'services' => $shown->map(fn (Service $service): array => [
                'id' => (int) $service->id, 'name' => $service->namalayanan, 'picture' => $service->picture_url, 'duration' => (int) $service->durasi.' menit',
            ])->values()->all(),
            'hidden' => $services->count() - $shown->count(),
        ];
    }

    /**
     * @return array{count: int, first_time: string|null, first_customer: string|null, date: string, bookings: list<array<string, mixed>>}
     */
    public function tomorrow(Tenant $tenant): array
    {
        $date = Carbon::tomorrow('Asia/Jakarta');
        $bookings = LapsedBooking::exclude(Booking::where('idtenant', $tenant->id))
            ->where(DateIs::on('tanggalbooking', $date))
            ->where('status', '!=', BookingState::STATUS_CANCELLED)
            ->with('layanan:id,namalayanan,image_url')
            ->orderBy('jam')
            ->get(['id', 'idlayanan', 'jam', 'namapelanggan', 'status']);
        $first = $bookings->first();

        return [
            'count' => $bookings->count(),
            'first_time' => $first ? self::dotted(substr((string) $first->jam, 0, 5)) : null,
            'first_customer' => $first ? (string) $first->namapelanggan : null,
            'date' => $date->locale('id')->translatedFormat('l, j M'),
            'bookings' => $bookings->take(4)->map(fn (Booking $booking): array => [
                'customer' => $booking->namapelanggan,
                'service' => $booking->layanan->namalayanan ?? 'Layanan dihapus',
                'picture' => $booking->layanan->picture_url ?? ServiceArtwork::urlFor(null),
                'time' => self::dotted(substr((string) $booking->jam, 0, 5)),
                'status' => BookingState::formatLabel($booking->status), 'paid' => $booking->status === BookingState::STATUS_PAID,
                'url' => route('owner.bookings.panel', $booking->id),
            ])->values()->all(),
        ];
    }

    /**
     * The next booking after today: the hero when nothing is left today, and the empty-day message.
     *
     * @return array{date: string, day: string, time: string, customer: string, service: string, picture: string, chat: string|null, panel_url: string}|null
     */
    public function nextBooking(Tenant $tenant): ?array
    {
        $next = LapsedBooking::exclude(Booking::where('idtenant', $tenant->id))
            ->where(DateIs::after('tanggalbooking', Carbon::today()))
            ->where('status', '!=', BookingState::STATUS_CANCELLED)
            ->orderBy('tanggalbooking')
            ->orderBy('jam')
            ->with('layanan:id,namalayanan,image_url')
            ->first(['id', 'idlayanan', 'tanggalbooking', 'jam', 'namapelanggan', 'nomorhp']);
        $date = $next === null ? null : Carbon::parse((string) $next->tanggalbooking)->locale('id');

        return $next === null ? null : [
            'date' => $date->translatedFormat('l, j M'),
            'day' => $date->isTomorrow() ? 'Besok' : $date->translatedFormat('D j M'),
            'time' => self::dotted(substr((string) $next->jam, 0, 5)),
            'customer' => (string) $next->namapelanggan,
            'service' => $next->layanan->namalayanan ?? 'Layanan dihapus',
            'picture' => $next->layanan->picture_url ?? ServiceArtwork::urlFor(null),
            'chat' => GetCustomerPanel::whatsAppUrl((string) $next->nomorhp),
            'panel_url' => route('owner.bookings.panel', $next->id),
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
