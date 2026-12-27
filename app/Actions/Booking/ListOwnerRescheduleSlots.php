<?php

namespace App\Actions\Booking;

use App\Actions\Schedule\GetAvailableSchedules;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\SlotRun;
use App\Domain\Booking\StaffRoster;
use App\Domain\Schedule\SlotRefusal;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\Rupiah;
use Illuminate\Support\Collection;

/**
 * The slots of one date the business may move a booking to as a whole, each with its price and the difference
 * from what the booking cost.
 */
final class ListOwnerRescheduleSlots
{
    public function __construct(private GetAvailableSchedules $availability, private QuoteReschedule $quote) {}

    /** @return array{tanggal: string, service_name: string, current_slot_id: int, slots: Collection<array-key, covariant array<string, mixed>>} */
    public function execute(Tenant $tenant, Booking $booking, string $date): array
    {
        $service = $booking->layanan;
        $group = $booking->paymentGroup();
        $groupIds = $group->map(fn (Booking $row): int => (int) $row->id)->values()->all();
        $currentStart = (int) $group->firstOrFail()->idschedule;
        $staff = StaffRoster::forBooking($booking, $date, $date, $groupIds);
        $slots = $this->availability->getSlotsForReschedule($tenant, (int) $booking->idlayanan, $date, $groupIds, (int) $booking->peserta, $staff)->keyBy('id');
        $runs = BookingRules::canMoveTogether($group)
            ? SlotRun::all($slots->pluck('schedule'), $group->count(), SlotRun::minutes($group->map(fn (Booking $row) => $row->schedule))) : [];
        $prices = $service instanceof Service
            ? $this->quote->execute($group, $tenant, $service, $date, $runs) : [];

        return [
            'tanggal' => $date,
            'service_name' => $service instanceof Service ? $service->namalayanan : 'Layanan',
            'current_slot_id' => $currentStart,
            'slots' => collect($runs)->map(function (array $run) use ($prices, $slots, $staff, $currentStart): array {
                $slot = $run[0];
                $price = $prices[(int) $slot->id]['price'] ?? null;

                return [
                    'id' => $slot->id,
                    'jam_mulai' => substr((string) $slot->jam_mulai, 0, 5),
                    'jam_selesai' => substr((string) $run[count($run) - 1]->jam_selesai, 0, 5),
                    'formatted_time' => SlotRun::rangeOf($run)->displayLabel(),
                    'price' => $price,
                    'formatted_price' => $price === null ? '—' : Rupiah::format($price),
                    'price_difference' => $prices[(int) $slot->id]['price_difference'] ?? null,
                    'is_available' => ($reason = $this->refusal($run, $slots, $staff)) === null,
                    'reason' => $reason,
                    'is_current' => (int) $slot->id === $currentStart,
                ];
            })->values(),
        ];
    }

    /**
     * Why the booking cannot move to these adjacent slots; null when it can.
     *
     * @param  non-empty-list<Schedule>  $run
     * @param  Collection<array-key, covariant array<string, mixed>>  $slots
     */
    private function refusal(array $run, Collection $slots, StaffRoster $staff): ?string
    {
        foreach ($run as $part) {
            if (! $slots[$part->id]['is_available']) {
                return $slots[$part->id]['reason'] ?? SlotRefusal::Occupied->ownerLabel();
            }
        }

        return count($run) > 1 && $staff->required && $staff->pick($run) === null ? SlotRefusal::StaffBusy->ownerLabel() : null;
    }
}
