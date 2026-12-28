<?php

declare(strict_types=1);

namespace App\Actions\Unit;

use App\Actions\Booking\GetBookingTimeRanges;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Booking\UnitUtilisation;
use App\Domain\Modules\ModuleRelease;
use App\Models\Asset;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\Unit;
use App\Support\DateIs;
use Carbon\Carbon;

/**
 * Units of a tenant with the services that use them, and the existing bookings that already
 * overlap on a unit (FR-UNIT-004, AC-UNT-02). Nothing is repaired automatically.
 */
class GetUnitsOverview
{
    /**
     * @return array<string, mixed>
     */
    public function execute(Tenant $tenant): array
    {
        $units = Unit::query()->where('idtenant', $tenant->id)
            ->with(['services' => fn ($query) => $query->where('services.idtenant', $tenant->id)->select('services.id', 'namalayanan', 'image_url')])
            ->orderBy('name')->get();
        [$seats, $bindings] = BookingRules::seatsTakenSql();
        $slotsByService = Schedule::where('idtenant', $tenant->id)
            ->whereIn('idlayanan', $units->flatMap(fn (Unit $unit) => $unit->services->modelKeys())->unique()->all())
            ->where(DateIs::on('tanggal', today()))->select('schedules.*')->selectRaw($seats.' AS seats_taken', $bindings)
            ->get()->groupBy('idlayanan');

        $assets = Asset::where('idtenant', $tenant->id)->latest('id')->get()->keyBy('file_path');
        $daySlots = $slotsByService->flatten(1);
        $axis = $daySlots->isEmpty() ? null : [$this->minutes((string) $daySlots->min('jam_mulai')), max(array_map(fn (Schedule $slot): int => $this->minutes((string) $slot->jam_selesai), $daySlots->all()))];
        $list = [];
        $conflicts = [];
        foreach ($units as $unit) {
            $serviceIds = $unit->services->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
            $image = $assets->get((string) $unit->image_path);
            $slots = $unit->services->flatMap(fn ($service) => $slotsByService->get($service->getKey(), []));
            $usage = $unit->is_active ? UnitUtilisation::forSlots($slots) : null;
            $blocks = $axis === null || ! $unit->is_active ? [] : $this->blocks($slots->all(), $axis);
            $list[] = [
                'image_asset_id' => $image?->id,
                'image_url' => $image?->url,
                'id' => (int) $unit->id,
                'name' => $unit->name,
                'type' => $unit->type,
                'kapasitas' => $unit->kapasitas,
                'lokasi' => $unit->lokasi,
                'is_active' => $unit->is_active,
                'service_ids' => $serviceIds,
                'service_names' => $unit->services->pluck('namalayanan')->all(),
                'services' => $unit->services->take(3)->map(fn ($service): array => ['name' => (string) $service->getAttribute('namalayanan'), 'picture' => (string) $service->getAttribute('picture_url')])->values()->all(),
                'usage_today' => $usage,
                'state' => $this->state($usage, $blocks),
                'today' => $axis === null || ! $unit->is_active ? null : [
                    'from' => $this->clock($axis[0]),
                    'to' => $this->clock($axis[1]),
                    'now' => $this->nowPosition($axis),
                    'blocks' => $blocks,
                ],
            ];
            if ($unit->is_active) {
                foreach (BookingRules::unitOverlaps((int) $tenant->id, $serviceIds) as $pair) {
                    $conflicts[] = ['unit_id' => (int) $unit->id, 'booking_ids' => $pair, 'unit_name' => $unit->name];
                }
            }
        }

        $bookings = Booking::where('idtenant', $tenant->id)->whereKey(array_merge(...array_column($conflicts, 'booking_ids')))->get()->keyBy('id');
        $timeRanges = $bookings->isEmpty() ? [] : app(GetBookingTimeRanges::class)->execute($bookings)['sessionRanges'];
        $bookingDetails = [];
        foreach ($bookings as $booking) {
            $bookingDetails[$booking->id] = [
                'url' => route('owner.bookings.panel', $booking->id),
                'code' => $booking->booking_code ?: 'BKQ-'.$booking->id,
                'customer' => $booking->namapelanggan,
                'session' => Carbon::parse($booking->tanggalbooking)->locale('id')->translatedFormat('j M Y').' · '.$timeRanges[$booking->id]->displayLabel().' WIB',
                'date_label' => Carbon::parse($booking->tanggalbooking)->locale('id')->translatedFormat('j M'),
                'time' => $timeRanges[$booking->id]->displayLabel(),
                'day_label' => Carbon::parse($booking->tanggalbooking)->locale('id')->translatedFormat('l, j F'),
                'start' => $timeRanges[$booking->id]->start->getTimestamp(),
                'pending' => $booking->status === BookingState::STATUS_PENDING,
                'end' => $timeRanges[$booking->id]->end?->getTimestamp() ?? $timeRanges[$booking->id]->start->getTimestamp() + 3600,
            ];
        }

        $now = Carbon::now('Asia/Jakarta');
        $upcomingConflicts = [];
        $pastConflicts = [];
        foreach ($conflicts as $conflict) {
            [$first, $second] = $conflict['booking_ids'];
            $firstEnd = $timeRanges[$first]->end ?? null;
            $secondEnd = $timeRanges[$second]->end ?? null;
            if (($firstEnd && $firstEnd->lte($now)) || ($secondEnd && $secondEnd->lte($now))) {
                $pastConflicts[] = $conflict + $this->clash($bookingDetails[$first], $bookingDetails[$second], $now);
            } else {
                $upcomingConflicts[] = $conflict + $this->clash($bookingDetails[$first], $bookingDetails[$second], $now);
            }
        }

        return [
            'units' => $list,
            'services' => Service::where('idtenant', $tenant->id)->orderBy('namalayanan')->get(['id', 'namalayanan', 'image_url'])
                ->map(fn (Service $service): array => ['id' => (int) $service->id, 'name' => (string) $service->namalayanan, 'picture' => $service->picture_url])->all(),
            'conflicts' => array_map(fn (array $conflict): array => [
                'unit_id' => $conflict['unit_id'],
                'booking_ids' => $conflict['booking_ids'],
            ], $conflicts),
            'upcomingConflicts' => $upcomingConflicts,
            'pastConflicts' => $pastConflicts,
            'bookingDetails' => $bookingDetails,
            'images' => $assets->map(fn (Asset $asset): array => [
                'id' => (int) $asset->id, 'url' => $asset->url, 'alt' => (string) $asset->title,
            ])->values()->all(),
            'galleryUrl' => ModuleRelease::state('booking-page') === 'released'
                ? route('owner.booking-page', ['section' => 'galeri']) : null,
        ];
    }

    /**
     * Two bookings on one scale from the first start to the last end, with the part they share.
     *
     * @param  array<string, mixed>  $first
     * @param  array<string, mixed>  $second
     * @return array{day: string, is_today: bool, overlap: string, bars: list<array<string, mixed>>}
     */
    private function clash(array $first, array $second, Carbon $now): array
    {
        $pair = [$first, $second];
        usort($pair, fn (array $a, array $b): int => $a['start'] <=> $b['start']);
        $from = $pair[0]['start'];
        $length = max(1, max($pair[0]['end'], $pair[1]['end']) - $from);
        [$start, $end] = [$pair[1]['start'], max($pair[1]['start'], min($pair[0]['end'], $pair[1]['end']))];
        $percent = fn (int $seconds): float => round($seconds / $length * 100, 2);
        $clock = fn (int $time): string => Carbon::createFromTimestamp($time, 'Asia/Jakarta')->format('H.i');
        $today = Carbon::createFromTimestamp($from, 'Asia/Jakarta')->isSameDay($now);

        return [
            'day' => $today ? 'hari ini' : $pair[0]['day_label'],
            'is_today' => $today,
            'overlap' => $clock($start).'–'.$clock($end),
            'bars' => array_map(fn (array $booking): array => [
                'url' => $booking['url'],
                'customer' => $booking['customer'],
                'time' => $booking['time'],
                'pending' => $booking['pending'],
                'left' => $percent($booking['start'] - $from),
                'width' => $percent($booking['end'] - $booking['start']),
                'clash_left' => $percent($start - $from),
                'clash_width' => $percent($end - $start),
            ], $pair),
        ];
    }

    /**
     * What the unit is doing right now: switched off, without slots today, in use until a time, or free.
     *
     * @param  array{offeredMinutes: int, ...}|null  $usage
     * @param  list<array{state: string, until: string, ...}>  $blocks
     * @return array{key: string, label: string}
     */
    private function state(?array $usage, array $blocks): array
    {
        $running = array_column(array_filter($blocks, fn (array $block): bool => $block['state'] === 'now'), 'until');

        return match (true) {
            $usage === null => ['key' => 'inactive', 'label' => 'Nonaktif'],
            $running !== [] => ['key' => 'busy', 'label' => 'Dipakai sampai '.max($running)],
            $usage['offeredMinutes'] === 0 => ['key' => 'closed', 'label' => 'Tidak ada slot hari ini'],
            default => ['key' => 'free', 'label' => 'Kosong sekarang'],
        };
    }

    /**
     * Where the present stands on the day's line; null before the first and after the last slot.
     *
     * @param  array{int, int}  $axis
     */
    private function nowPosition(array $axis): ?float
    {
        $now = $this->minutes(Carbon::now('Asia/Jakarta')->format('H:i'));

        return $now < $axis[0] || $now > $axis[1] ? null : round(($now - $axis[0]) / max(1, $axis[1] - $axis[0]) * 100, 2);
    }

    /**
     * The booked slots of one unit today as positions on the day's line.
     *
     * @param  array<int, Schedule>  $slots
     * @param  array{int, int}  $axis
     * @return list<array{left: float, width: float, state: string, until: string, label: string}>
     */
    private function blocks(array $slots, array $axis): array
    {
        $now = $this->minutes(Carbon::now('Asia/Jakarta')->format('H:i'));
        $length = max(1, $axis[1] - $axis[0]);
        $blocks = [];
        foreach ($slots as $slot) {
            if ((int) $slot->getAttribute('seats_taken') === 0) {
                continue;
            }
            [$start, $end] = [$this->minutes((string) $slot->jam_mulai), $this->minutes((string) $slot->jam_selesai)];
            $end = $end <= $start ? $axis[1] : $end;
            $blocks[] = [
                'left' => round(($start - $axis[0]) / $length * 100, 2),
                'width' => round(max(1, $end - $start) / $length * 100, 2),
                'state' => match (true) {
                    $end <= $now => 'done',
                    $start <= $now => 'now',
                    default => 'later',
                },
                'until' => $this->clock($end),
                'label' => $this->clock($start).'–'.$this->clock($end),
            ];
        }

        return $blocks;
    }

    /** Minutes since midnight; a slot stored as ending at 10:59:59 ends at 11:00, and midnight ends the day. */
    private function minutes(string $time): int
    {
        [$hour, $minute, $second] = array_map(intval(...), explode(':', $time.':0'));

        return $hour * 60 + $minute + ($second === 59 || $minute % 5 === 4 ? 1 : 0);
    }

    private function clock(int $minutes): string
    {
        return sprintf('%02d.%02d', intdiv($minutes, 60) % 24, $minutes % 60);
    }
}
