<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Domain\Schedule\ScheduleConflictRules;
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
     *     intervalslot: int
     * } $data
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
            foreach ($plan['dates'] as $dateStr) {
                // Read inside the lock, so a concurrent writer cannot cause a duplicate (AC-JBH-01).
                // Prices are not stored: SlotPricing applies the tenant's rules when read (FR-SCHEDULE-012).
                $rows = array_map(
                    fn (array $slot): array => self::row((int) $tenant->id, (int) $plan['service']->id, $dateStr, $slot, $timestamp),
                    $this->slotsOn($tenant, $plan, $dateStr)['new'],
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
     * Open the missing slots of one service on many days at once, each day with its own hours
     * (FR-SCHEDULE-015). One lock, one read of the existing slots and batched inserts, so an owner's
     * request stays short (BQ-191). Closed dates and slots that overlap an existing one are skipped.
     *
     * @param  array<string, list<array{start: string, end: string}>>  $days  opening intervals (H:i) by date
     * @return int number of slots created
     */
    public function openDays(Tenant $tenant, Service $service, array $days, int $interval): int
    {
        if ((int) $service->idtenant !== (int) $tenant->id) {
            abort(404);
        }
        if ($days === []) {
            return 0;
        }

        return DB::transaction(function () use ($tenant, $service, $days, $interval): int {
            ClaimSlots::lockTenant((int) $tenant->id);

            $first = min(array_keys($days));
            $last = max(array_keys($days));
            $existing = ScheduleConflictRules::slotTimesByDate((int) $tenant->id, (int) $service->id, $first, $last);
            $timestamp = now();
            $rows = [];
            foreach (array_diff_key($days, array_flip($this->blockedDates($tenant, $first, $last))) as $date => $intervals) {
                foreach ($intervals as $hours) {
                    foreach (self::candidates($date, $hours['start'], $hours['end'], $interval, $existing[$date] ?? [])['new'] as $slot) {
                        $rows[] = self::row((int) $tenant->id, (int) $service->id, $date, $slot, $timestamp);
                        $existing[$date][] = $slot;
                    }
                }
            }
            foreach (array_chunk($rows, 500) as $batch) {
                Schedule::insert($batch);
            }

            return count($rows);
        });
    }

    /**
     * @param  array{jam_mulai: string, jam_selesai: string}  $slot
     * @return array<string, mixed>
     */
    private static function row(int $tenantId, int $serviceId, string $date, array $slot, Carbon $timestamp): array
    {
        return (new Schedule([
            'idtenant' => $tenantId,
            'idlayanan' => $serviceId,
            'tanggal' => $date,
            'jam_mulai' => $slot['jam_mulai'],
            'jam_selesai' => $slot['jam_selesai'],
            'harga_override' => null,
            'status' => 'tersedia',
        ]))->getAttributes() + ['created_at' => $timestamp, 'updated_at' => $timestamp];
    }

    /** @return list<string> */
    private function blockedDates(Tenant $tenant, string $first, string $last): array
    {
        // Compared by day: some drivers store the date with a time part.
        return app(TenantContext::class)->run((int) $tenant->id, fn (): array => array_values(OwnerBlockedDate::query()
            ->where('idtenant', $tenant->id)
            ->whereBetween('tanggal', [$first, $last.' 23:59:59'])
            ->pluck('tanggal')
            ->map(fn ($date): string => Carbon::parse($date)->format('Y-m-d'))
            ->all()));
    }

    /**
     * How many slots a bulk request would create and how many already exist, without saving
     * (FR-SCHEDULE-014, AC-JBH-01).
     *
     * @param  array<string, mixed>  $data  same shape as execute()
     * @return array{success: bool, to_create: int, already_exist: int, days_count: int, days?: list<array{date: string, label: string, new: int}>, error?: string, error_field?: string}
     */
    public function preview(Tenant $tenant, array $data): array
    {
        $plan = $this->plan($tenant, $data);
        if (isset($plan['error'])) {
            return ['success' => false, 'to_create' => 0, 'already_exist' => 0, 'days_count' => 0, 'error' => $plan['error'], 'error_field' => $plan['error_field']];
        }

        $days = [];
        $toCreate = 0;
        $existing = 0;
        foreach ($plan['dates'] as $dateStr) {
            $day = $this->slotsOn($tenant, $plan, $dateStr);
            $toCreate += count($day['new']);
            $existing += $day['existing'];
            $days[] = ['date' => $dateStr, 'label' => Carbon::parse($dateStr)->locale('id')->translatedFormat('D j'), 'new' => count($day['new'])];
        }

        return ['success' => true, 'to_create' => $toCreate, 'already_exist' => $existing, 'days_count' => count($plan['dates']), 'days' => $days];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{service: Service, dates: list<string>, interval: int, start: string, end: string}|array{error: string, error_field: string}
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
        if ($tenant->slot_open_days_ahead !== null && $dates !== []) {
            $limit = Carbon::today('Asia/Jakarta')->addDays((int) $tenant->slot_open_days_ahead)->toDateString();
            if (max($dates) > $limit) {
                return [
                    'error' => 'Slot hanya bisa dibuka sampai '.$tenant->slot_open_days_ahead.' hari ke depan.',
                    'error_field' => $data['jenisslot'] === 'harian' ? 'tanggal' : 'tanggalselesai',
                ];
            }
        }

        $blocked = $dates === [] ? [] : $this->blockedDates($tenant, min($dates), max($dates));

        return [
            'service' => $service,
            'dates' => array_values(array_filter($dates, fn ($t) => ! in_array($t, $blocked, true))),
            'interval' => (int) $data['intervalslot'],
            'start' => (string) $data['jammulai'],
            'end' => (string) $data['jamselesai'],
        ];
    }

    /**
     * Candidate slots of one day, split into new ones and ones that overlap an existing slot.
     *
     * @param  array{service: Service, dates: list<string>, interval: int, start: string, end: string}  $plan
     * @return array{new: list<array{jam_mulai: string, jam_selesai: string}>, existing: int}
     */
    private function slotsOn(Tenant $tenant, array $plan, string $dateStr): array
    {
        // One read of the day's existing slots instead of one conflict query per slot (BQ-107).
        return self::candidates($dateStr, $plan['start'], $plan['end'], $plan['interval'],
            ScheduleConflictRules::slotTimesOnDate((int) $tenant->id, (int) $plan['service']->id, $dateStr));
    }

    /**
     * @param  list<array{jam_mulai: string, jam_selesai: string}>  $existingSlots
     * @return array{new: list<array{jam_mulai: string, jam_selesai: string}>, existing: int}
     */
    private static function candidates(string $date, string $from, string $until, int $interval, array $existingSlots): array
    {
        $cursor = Carbon::parse($date.' '.$from);
        $end = Carbon::parse($date.' '.$until);
        $new = [];
        $existing = 0;

        while ($cursor->copy()->addMinutes($interval)->lte($end)) {
            $jamMulai = $cursor->format('H:i:s');
            // Inclusive end: one minute before the next slot starts (e.g. 11:00:00 - 11:59:00)
            $jamSelesai = $cursor->copy()->addMinutes($interval)->subMinute()->format('H:i:s');

            if (ScheduleConflictRules::overlapsAny($existingSlots, $jamMulai, $jamSelesai)) {
                $existing++;
            } else {
                $new[] = ['jam_mulai' => $jamMulai, 'jam_selesai' => $jamSelesai];
            }

            $cursor->addMinutes($interval);
        }

        return ['new' => $new, 'existing' => $existing];
    }
}
