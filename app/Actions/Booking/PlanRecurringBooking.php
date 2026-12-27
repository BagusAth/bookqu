<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingTimeRange;
use App\Domain\Booking\StaffRoster;
use App\Domain\Schedule\AvailabilityRules;
use App\Domain\Schedule\ScheduleConflictRules;
use App\Domain\Schedule\SlotRefusal;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\DateIs;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * The meetings of a weekly booking: the slots of the first meeting, repeated every seven days. It only reads. The
 * preview shows this plan and CreateRecurringBooking makes it again under the tenant lock.
 *
 * @phpstan-type Meeting array{date: string, label: string, time: string, status: string, reason: ?string, slots: list<Schedule>, end: Carbon}
 */
final class PlanRecurringBooking
{
    public const MIN_WEEKS = 2;

    public const MAX_WEEKS = 12;

    public const READY = 'ready';

    /** The business has no slot at that time yet; it is opened when the booking is saved. */
    public const WILL_OPEN = 'will_open';

    public const CONFLICT = 'conflict';

    /**
     * @param  array<string, mixed>  $data  walk-in fields plus `weeks`, which counts the first meeting
     * @return list<Meeting> `slots` holds unsaved schedules where the slot still has to be opened
     */
    public function execute(Tenant $tenant, array $data): array
    {
        return app(TenantContext::class)->run((int) $tenant->id, fn (): array => $this->plan($tenant, $data));
    }

    /**
     * @param  list<Meeting>  $meetings
     * @return array{meetings: list<array{date: string, label: string, time: string, status: string, reason: ?string}>, ready: int, conflicts: int}
     */
    public static function summary(array $meetings): array
    {
        $conflicts = count(array_filter($meetings, fn (array $meeting): bool => $meeting['status'] === self::CONFLICT));

        return [
            'meetings' => array_map(fn (array $meeting): array => [
                'date' => $meeting['date'], 'label' => $meeting['label'], 'time' => $meeting['time'],
                'status' => $meeting['status'], 'reason' => $meeting['reason'],
            ], $meetings),
            'ready' => count($meetings) - $conflicts,
            'conflicts' => $conflicts,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<Meeting>
     */
    private function plan(Tenant $tenant, array $data): array
    {
        $first = $this->firstMeeting($tenant, $data);
        $service = $first->first()?->layanan;
        if (! $service instanceof Service) {
            throw ValidationException::withMessages(['schedule_ids' => 'Layanan untuk jam ini tidak ditemukan.']);
        }

        $tenantId = (int) $tenant->id;
        $serviceId = (int) $service->id;
        $participants = max(1, (int) ($data['peserta'] ?? 1));
        $start = Carbon::parse($first->first()->tanggal);
        $dates = array_map(fn (int $week): string => $start->copy()->addWeeks($week)->toDateString(), range(0, (int) $data['weeks'] - 1));
        [$firstDate, $lastDate] = [$dates[0], $dates[count($dates) - 1]];

        $roster = StaffRoster::forService($tenantId, $serviceId, $firstDate, $lastDate, staffId: isset($data['idstaff']) ? (int) $data['idstaff'] : null);
        $unitBusy = BookingRules::unitBusyRanges($tenantId, $serviceId, $firstDate, $lastDate);
        $now = Carbon::now('Asia/Jakarta');
        $hasPolicy = BookingRules::hasSlotPolicy($tenant);
        $occupied = $hasPolicy && $tenant->booking_buffer_minutes > 0 ? BookingRules::occupiedRanges($tenant, $serviceId, $firstDate, $lastDate) : [];

        $meetings = [];
        foreach ($dates as $date) {
            $slots = $date === $firstDate ? $first->all() : $this->slotsOn($tenantId, $service, $date, $first);
            $closed = AvailabilityRules::isDateBlocked($tenantId, $date);
            $reason = null;
            foreach ($slots as $slot) {
                $refusal = AvailabilityRules::refusal($slot, $now, tenantId: $tenantId, serviceId: $serviceId, date: $date, participants: $participants,
                    seatsTaken: $slot->exists ? null : 0, unitBusy: $unitBusy, dateBlocked: $closed, staff: $roster);
                // A new slot may not overlap another slot of the service, as when the owner opens slots
                $reason = match (true) {
                    $refusal !== null => self::reason($refusal),
                    ! $slot->exists && ScheduleConflictRules::hasScheduleConflict($tenantId, $serviceId, $date, (string) $slot->jam_mulai, (string) $slot->jam_selesai) => 'Bentrok dengan jadwal lain',
                    // The claim applies the booking window to walk-ins too (FR-BOOKING-022)
                    $hasPolicy && ! BookingRules::slotAllowedByPolicy($tenant, $date, (string) $slot->jam_mulai, (string) $slot->jam_selesai, $now, $occupied, (int) $slot->id, limitDaysAhead: false) => self::reason(SlotRefusal::BookingPolicy),
                    default => null,
                };
                if ($reason !== null) {
                    break;
                }
            }
            // One person serves the whole meeting
            if ($reason === null && $roster->required && $roster->pick($slots) === null) {
                $reason = self::reason(SlotRefusal::StaffBusy);
            }

            $range = BookingTimeRange::forSlots($date, $slots);
            $meetings[] = [
                'date' => $date,
                'label' => Carbon::parse($date)->locale('id')->translatedFormat('l, j M Y'),
                'time' => str_replace(':', '.', $range->label('–')),
                'status' => match (true) {
                    $reason !== null => self::CONFLICT,
                    array_any($slots, fn (Schedule $slot): bool => ! $slot->exists) => self::WILL_OPEN,
                    default => self::READY,
                },
                'reason' => $reason,
                'slots' => array_values($slots),
                'end' => Carbon::instance($range->end ?? $range->start),
            ];
        }

        return $meetings;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, Schedule> in time order
     */
    private function firstMeeting(Tenant $tenant, array $data): Collection
    {
        $ids = array_values(array_unique(array_map('intval', ($data['schedule_ids'] ?? null) ?: [$data['idschedule'] ?? 0])));
        $slots = Schedule::with('layanan')->where('idtenant', $tenant->id)->whereIn('id', $ids)->orderBy('jam_mulai')->get()->values();

        if ($slots->isEmpty() || $slots->count() !== count($ids)) {
            throw ValidationException::withMessages(['schedule_ids' => 'Jam yang dipilih tidak ditemukan.']);
        }
        if ($slots->unique(fn (Schedule $slot): string => $slot->idlayanan.'|'.Carbon::parse($slot->tanggal)->toDateString())->count() > 1
            || ! BookingRules::validateContiguousSlots($slots->all())) {
            throw ValidationException::withMessages(['schedule_ids' => 'Pilih jam yang berurutan tanpa jeda.']);
        }

        return $slots->toBase();
    }

    /**
     * The slots at the times of the first meeting on another date; one that does not exist yet is an unsaved schedule.
     *
     * @param  Collection<int, Schedule>  $first
     * @return list<Schedule>
     */
    private function slotsOn(int $tenantId, Service $service, string $date, Collection $first): array
    {
        $existing = Schedule::query()->where('idtenant', $tenantId)->where('idlayanan', $service->id)->where(DateIs::on('tanggal', $date))->orderBy('id')->get();

        return array_values($first->map(function (Schedule $template) use ($existing, $tenantId, $service, $date): Schedule {
            $wanted = BookingTimeRange::forSlot($date, (string) $template->jam_mulai, (string) $template->jam_selesai);
            $slot = $existing->first(function (Schedule $slot) use ($date, $wanted): bool {
                $range = BookingTimeRange::forSlot($date, (string) $slot->jam_mulai, (string) $slot->jam_selesai);

                return $range->start->equalTo($wanted->start) && $range->end?->equalTo($wanted->end) === true;
            }) ?? new Schedule([
                'idtenant' => $tenantId,
                'idlayanan' => $service->id,
                'tanggal' => $date,
                'jam_mulai' => $wanted->start->format('H:i:s'),
                // Inclusive end, as BulkCreateSchedules stores it
                'jam_selesai' => ($wanted->end ?? $wanted->start)->subMinute()->format('H:i:s'),
                'harga_override' => null,
                'status' => 'tersedia',
            ]);

            return $slot->setRelation('layanan', $service);
        })->all());
    }

    private static function reason(SlotRefusal $refusal): string
    {
        return match ($refusal) {
            SlotRefusal::Occupied, SlotRefusal::InconsistentGroup => 'Sudah terisi',
            SlotRefusal::NotEnoughRoom => 'Sisa tempat tidak cukup',
            SlotRefusal::DateClosed => 'Tanggal ditutup',
            SlotRefusal::UnitBusy => 'Bentrok dengan jadwal lain',
            SlotRefusal::StaffBusy => 'Staf tidak tersedia',
            SlotRefusal::Past => 'Waktu sudah lewat',
            SlotRefusal::BookingPolicy => 'Di luar batas waktu booking',
            SlotRefusal::ServiceUnavailable => 'Layanan tidak aktif',
            default => 'Slot ditutup',
        };
    }
}
