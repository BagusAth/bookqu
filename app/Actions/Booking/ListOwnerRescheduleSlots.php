<?php

namespace App\Actions\Booking;

use App\Actions\Schedule\GetAvailableSchedules;
use App\Domain\Booking\BookingTimeRange;
use App\Domain\Booking\StaffRoster;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\Rupiah;
use Illuminate\Support\Collection;

/**
 * The slots of one date the business may move a booking to, each with its price and the difference
 * from what the booking cost.
 */
final class ListOwnerRescheduleSlots
{
    public function __construct(private GetAvailableSchedules $availability, private QuoteReschedule $quote) {}

    /** @return array{tanggal: string, service_name: string, current_slot_id: int, slots: Collection<array-key, covariant array<string, mixed>>} */
    public function execute(Tenant $tenant, Booking $booking, string $date): array
    {
        $service = $booking->layanan;
        $slots = $this->availability->getSlotsForReschedule($tenant, (int) $booking->idlayanan, $date, (int) $booking->id, (int) $booking->peserta,
            StaffRoster::forBooking($booking, $date, $date));
        $prices = $service instanceof Service
            ? $this->quote->execute($booking, $tenant, $service, $date, $slots->pluck('schedule')) : [];

        return [
            'tanggal' => $date,
            'service_name' => $service instanceof Service ? $service->namalayanan : 'Layanan',
            'current_slot_id' => $booking->idschedule,
            'slots' => $slots->map(function (array $item) use ($prices, $date): array {
                $slot = $item['schedule'];
                $price = $prices[(int) $slot->id]['price'] ?? null;

                return [
                    'id' => $slot->id,
                    'jam_mulai' => $item['jam_mulai'],
                    'jam_selesai' => $item['jam_selesai'],
                    'formatted_time' => str_replace(':', '.', BookingTimeRange::forSlot($date, $item['jam_mulai'], $item['jam_selesai'])->label()),
                    'price' => $price,
                    'formatted_price' => $price === null ? '—' : Rupiah::format($price),
                    'price_difference' => $prices[(int) $slot->id]['price_difference'] ?? null,
                    'is_available' => $item['is_available'],
                    'reason' => $item['reason'],
                    'is_current' => $item['is_current'],
                ];
            }),
        ];
    }
}
