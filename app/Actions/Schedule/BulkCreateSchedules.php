<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Domain\Schedule\ScheduleConflictRules;
use App\Domain\Schedule\ShiftHours;
use App\Models\OwnerBlockedDate;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BulkCreateSchedules
{
    /**
     * Longest `rentang` span, in days after the start date (BQ-107, NFR-PERF-002).
     */
    public const MAX_RANGE_DAYS = 90;

    /**
     * Bulk create schedule slots for a tenant service.
     *
     * @param array{
     *     jenisslot: string,
     *     idlayanan: int,
     *     tanggal?: string|null,
     *     tanggalmulai?: string|null,
     *     tanggalselesai?: string|null,
     *     jammulai: string,
     *     jamselesai: string,
     *     intervalslot: int,
     *     slot_sejak?: string|null
     * } $data
     *   `slot_sejak` skips slots that start before this date (OpenAutomaticSlots).
     * @return array{
     *     success: bool,
     *     created_count: int,
     *     days_count: int,
     *     error?: string,
     *     error_field?: string
     * }
     */
    public function execute(Tenant $tenant, array $data): array
    {
        $plan = $this->plan($tenant, $data);
        if (isset($plan['error'])) {
            return ['success' => false, 'created_count' => 0, 'days_count' => 0, 'error' => $plan['error'], 'error_field' => $plan['error_field']];
        }

        $createdCount = DB::transaction(function () use ($plan, $tenant) {
            ClaimSlots::lockTenant((int) $tenant->id);

            $count = 0;
            $timestamp = now();
            // Read inside the lock, so a concurrent writer cannot cause a duplicate (AC-JBH-01).
            $existingSlots = $this->existingSlots($tenant, $plan);
            foreach ($plan['dates'] as $dateStr) {
                // Prices are not stored: SlotPricing applies the tenant's rules when read (FR-SCHEDULE-012).
                $rows = array_map(
                    fn (array $slot): array => (new Schedule([
                        'idtenant' => $tenant->id,
                        'idlayanan' => $plan['service']->id,
                        'tanggal' => $slot['tanggal'],
                        'jam_mulai' => $slot['jam_mulai'],
                        'jam_selesai' => $slot['jam_selesai'],
                        'harga_override' => null,
                        'status' => 'tersedia',
                    ]))->getAttributes() + ['created_at' => $timestamp, 'updated_at' => $timestamp],
                    $this->slotsOn($plan, $dateStr, $existingSlots)['new'],
                );

                if ($rows !== []) {
                    Schedule::insert($rows);
                    $count += count($rows);
                }
            }

            return $count;
        });

        return [
            'success' => true,
            'created_count' => $createdCount,
            'days_count' => count($plan['dates']),
        ];
    }

    /**
     * How many slots a bulk request would create and how many already exist, without saving
     * (FR-SCHEDULE-014, AC-JBH-01).
     *
     * @param  array<string, mixed>  $data  same shape as execute()
     * @return array{success: bool, to_create: int, already_exist: int, days_count: int, error?: string, error_field?: string}
     */
    public function preview(Tenant $tenant, array $data): array
    {
        $plan = $this->plan($tenant, $data);
        if (isset($plan['error'])) {
            return ['success' => false, 'to_create' => 0, 'already_exist' => 0, 'days_count' => 0, 'error' => $plan['error'], 'error_field' => $plan['error_field']];
        }

        $toCreate = 0;
        $existing = 0;
        $existingSlots = $this->existingSlots($tenant, $plan);
        foreach ($plan['dates'] as $dateStr) {
            $day = $this->slotsOn($plan, $dateStr, $existingSlots);
            $toCreate += count($day['new']);
            $existing += $day['existing'];
        }

        return ['success' => true, 'to_create' => $toCreate, 'already_exist' => $existing, 'days_count' => count($plan['dates'])];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{service: Service, dates: list<string>, interval: int, start: string, end: string, closed: list<string>, from: ?string, until: ?string}|array{error: string, error_field: string}
     */
    private function plan(Tenant $tenant, array $data): array
    {
        $service = app(TenantContext::class)->run((int) $tenant->id, fn (): ?Service => Service::find($data['idlayanan']));
        if (! $service) {
            return ['error' => 'Program tidak ditemukan.', 'error_field' => 'idlayanan'];
        }

        $dates = [];
        if ($data['jenisslot'] === 'harian') {
            if (! empty($data['tanggal'])) {
                $dates[] = Carbon::parse($data['tanggal'])->format('Y-m-d');
            }
        } else {
            $cursor = Carbon::parse($data['tanggalmulai']);
            $end = Carbon::parse($data['tanggalselesai']);
            while ($cursor->lte($end)) {
                $dates[] = $cursor->format('Y-m-d');
                $cursor->addDay();
            }
        }

        // How far ahead slots may be opened (FR-SCHEDULE-011)
        $limit = null;
        if ($tenant->slot_open_days_ahead !== null && $dates !== []) {
            $limit = Carbon::today('Asia/Jakarta')->addDays((int) $tenant->slot_open_days_ahead)->toDateString();
            if (max($dates) > $limit) {
                return [
                    'error' => 'Slot hanya bisa dibuka sampai '.$tenant->slot_open_days_ahead.' hari ke depan.',
                    'error_field' => $data['jenisslot'] === 'harian' ? 'tanggal' : 'tanggalselesai',
                ];
            }
        }

        // The day after the last date too: a shift past midnight ends there.
        // Compared by day: some drivers store the date with a time part.
        $blocked = $dates === [] ? [] : app(TenantContext::class)->run((int) $tenant->id, fn (): array => OwnerBlockedDate::query()
            ->where('idtenant', $tenant->id)
            ->whereBetween('tanggal', [min($dates), Carbon::parse(max($dates))->addDay()->toDateString().' 23:59:59'])
            ->pluck('tanggal')
            ->map(fn ($t) => Carbon::parse($t)->format('Y-m-d'))
            ->toArray());

        return [
            'service' => $service,
            'dates' => array_values(array_filter($dates, fn ($t) => ! in_array($t, $blocked, true))),
            'interval' => (int) $data['intervalslot'],
            'start' => (string) $data['jammulai'],
            'end' => (string) $data['jamselesai'],
            'closed' => array_values($blocked),
            'from' => $data['slot_sejak'] ?? null,
            'until' => $limit,
        ];
    }

    /**
     * Candidate slots of the shift that opens on a date, split into new ones and ones that overlap an existing
     * slot. A slot belongs to the date on which it starts, so a shift past midnight also fills the next date.
     *
     * @param  array{service: Service, dates: list<string>, interval: int, start: string, end: string, closed: list<string>, from: ?string, until: ?string}  $plan
     * @param  array<string, list<array{0: int, 1: int}>>  $existingSlots
     * @return array{new: list<array{tanggal: string, jam_mulai: string, jam_selesai: string}>, existing: int}
     */
    private function slotsOn(array $plan, string $dateStr, array $existingSlots): array
    {
        $new = [];
        $existing = 0;
        [$cursor, $closes] = ShiftHours::on($dateStr, $plan['start'], $plan['end']) ?? [null, null];

        while ($cursor !== null && ($end = $cursor->addMinutes($plan['interval']))->lte($closes)) {
            $start = $cursor;
            $cursor = $end;
            $date = $start->toDateString();
            if (in_array($date, $plan['closed'], true)
                || ($plan['from'] !== null && $date < $plan['from']) || ($plan['until'] !== null && $date > $plan['until'])) {
                continue;
            }

            if (ScheduleConflictRules::overlapsAny($existingSlots, $start, $end)) {
                $existing++;
            } else {
                // Inclusive end: one minute before the next slot starts (e.g. 11:00:00 - 11:59:00)
                $new[] = ['tanggal' => $date, 'jam_mulai' => $start->format('H:i:s'), 'jam_selesai' => $end->subMinute()->format('H:i:s')];
            }
        }

        return ['new' => $new, 'existing' => $existing];
    }

    /**
     * One read of the existing slots around the planned dates (BQ-107).
     *
     * @param  array{service: Service, dates: list<string>}  $plan
     * @return array<string, list<array{0: int, 1: int}>>
     */
    private function existingSlots(Tenant $tenant, array $plan): array
    {
        return $plan['dates'] === [] ? [] : ScheduleConflictRules::slotRanges(
            (int) $tenant->id, (int) $plan['service']->id, min($plan['dates']), max($plan['dates']),
        );
    }
}
