<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Schedule\ClaimSlots;
use App\Actions\Schedule\SlotClaimRefused;
use App\Domain\Schedule\SlotRefusal;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Tenant;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A weekly booking recorded by the business. Every meeting has its own payment, so one can be paid, moved or
 * cancelled without the others.
 *
 * @phpstan-import-type Meeting from PlanRecurringBooking
 */
final class CreateRecurringBooking
{
    /** Days after a meeting in which the business can still mark it paid, before the unpaid booking is closed. */
    public const PAY_WITHIN_DAYS = 7;

    /** Until when an unpaid meeting that ends at `$end` keeps its slots. */
    public static function payUntil(\DateTimeInterface $end): Carbon
    {
        return Carbon::instance($end)->addDays(self::PAY_WITHIN_DAYS)->setTimezone((string) config('app.timezone'));
    }

    public function __construct(private PlanRecurringBooking $plan, private CreateWalkInBooking $walkIn) {}

    /**
     * @param  array<string, mixed>  $data  walk-in fields plus `weeks` and `skip_conflicts`
     * @return array{booking: ?Booking, created: int, skipped: int, message: string, meetings: list<Meeting>} no booking means nothing was saved
     */
    public function execute(Tenant $tenant, array $data): array
    {
        try {
            return app(TenantContext::class)->run((int) $tenant->id,
                fn (): array => DB::transaction(fn (): array => $this->store($tenant, $data)));
        } catch (SlotClaimRefused) {
            return self::refused('Slot baru saja berubah. Periksa lagi tanggalnya.', $this->plan->execute($tenant, $data));
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{booking: ?Booking, created: int, skipped: int, message: string, meetings: list<Meeting>}
     */
    private function store(Tenant $tenant, array $data): array
    {
        ClaimSlots::lockTenant((int) $tenant->id);
        $tenant->refresh();
        $meetings = $this->plan->execute($tenant, $data);
        $open = array_values(array_filter($meetings, fn (array $meeting): bool => $meeting['status'] !== PlanRecurringBooking::CONFLICT));

        if ($open === []) {
            return self::refused('Semua tanggal bentrok. Pilih jam atau hari lain.', $meetings);
        }
        $skipped = count($meetings) - count($open);
        if ($skipped > 0 && ! ($data['skip_conflicts'] ?? false)) {
            return self::refused($skipped.' tanggal bentrok. Lewati tanggal itu atau pilih jam lain.', $meetings);
        }

        $seriesId = (string) Str::ulid();
        $first = null;
        foreach ($open as $meeting) {
            $scheduleIds = array_map(function (Schedule $slot): int {
                if (! $slot->exists) {
                    $slot->save();
                }

                return (int) $slot->id;
            }, $meeting['slots']);

            $booking = $this->walkIn->record($tenant, ['schedule_ids' => $scheduleIds] + $data,
                self::payUntil($meeting['end']), $seriesId)
                ?? throw new SlotClaimRefused(SlotRefusal::NotFound);
            $first ??= $booking;
        }

        return ['booking' => $first, 'created' => count($open), 'skipped' => $skipped, 'message' => '', 'meetings' => $meetings];
    }

    /**
     * @param  list<Meeting>  $meetings
     * @return array{booking: null, created: int, skipped: int, message: string, meetings: list<Meeting>}
     */
    private static function refused(string $message, array $meetings): array
    {
        return ['booking' => null, 'created' => 0, 'skipped' => 0, 'message' => $message, 'meetings' => $meetings];
    }
}
