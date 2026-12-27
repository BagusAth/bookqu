<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Schedule\ClaimSlots;
use App\Domain\Schedule\ScheduleConflictRules;
use App\Models\Schedule;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lists what the unique indexes of BQ-200 refuse: two slots of a service at the same date and time, and two reviews
 * of one booking. Without an option it only reads. Bookings are never moved: when both slots have a booking to keep,
 * a person decides.
 */
class FindDuplicateRecords extends Command
{
    protected $signature = 'data:find-duplicates
                            {--remove-empty : Delete duplicate slots that have no booking to keep}';

    protected $description = 'List duplicate slots and duplicate reviews; exits with an error while any are left.';

    public function handle(): int
    {
        $left = 0;
        $groups = DB::table('schedules')->select(['idtenant', 'idlayanan', 'tanggal', 'jam_mulai'])
            ->groupBy('idtenant', 'idlayanan', 'tanggal', 'jam_mulai')->havingRaw('COUNT(*) > 1')->get();
        foreach ($groups as $group) {
            $slots = app(TenantContext::class)->run((int) $group->idtenant, fn (): Collection => $this->slotsLeft($group));
            if ($slots->count() > 1) {
                $left++;
                $this->line("Slot ganda: bisnis #{$group->idtenant}, layanan #{$group->idlayanan}, ".substr((string) $group->tanggal, 0, 10)." {$group->jam_mulai}: "
                    .$slots->map(fn (Schedule $slot): string => "#{$slot->id} ({$slot->bookings_count} booking)")->implode(', '));
            }
        }

        $reviews = DB::table('reviews')->select('idbooking')->selectRaw('COUNT(*) AS total')->groupBy('idbooking')->havingRaw('COUNT(*) > 1')->get();
        foreach ($reviews as $review) {
            $left++;
            $this->line("Ulasan ganda: booking #{$review->idbooking} ({$review->total} ulasan)");
        }

        $this->info($left === 0 ? 'Tidak ada data ganda.' : "Ada {$left} data ganda yang perlu dibereskan.");

        return $left === 0 ? self::SUCCESS : self::FAILURE;
    }

    /** @return Collection<int, Schedule> the slots of the group after the optional clean-up; one always stays */
    private function slotsLeft(object $group): Collection
    {
        return DB::transaction(function () use ($group): Collection {
            ClaimSlots::lockTenant((int) $group->idtenant);
            $slots = Schedule::query()->withCount('bookings')->where('idlayanan', $group->idlayanan)
                ->where('tanggal', $group->tanggal)->where('jam_mulai', $group->jam_mulai)->orderBy('id')->get()->toBase();
            if (! $this->option('remove-empty')) {
                return $slots;
            }

            // Slots without any booking go first, the newest of them first.
            foreach ($slots->sortBy([['bookings_count', 'asc'], ['id', 'desc']]) as $slot) {
                if ($slots->count() > 1 && ScheduleConflictRules::canDeleteSchedule($slot)) {
                    $slot->delete();
                    $this->line("Slot #{$slot->id} dihapus.");
                    $slots = $slots->reject(fn (Schedule $kept): bool => $kept->is($slot))->values();
                }
            }

            return $slots;
        });
    }
}
