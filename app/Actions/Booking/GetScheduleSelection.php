<?php

namespace App\Actions\Booking;

use App\Actions\Schedule\GetAvailableSchedules;
use App\Domain\Booking\BookingRules;
use App\Domain\Schedule\SlotPricing;
use App\Models\OwnerBlockedDate;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\Rupiah;
use Carbon\Carbon;

final class GetScheduleSelection
{
    public function __construct(private GetAvailableSchedules $availability) {}

    /** @return array<string, mixed> */
    public function execute(Tenant $tenant, Service $service, ?string $date = null, ?int $staffId = null): array
    {
        $min = Carbon::today('Asia/Jakarta');
        $max = $min->copy()->addDays(BookingRules::maximumAdvanceDays($tenant));
        $availability = collect($this->availability->getDateAvailability($tenant, $service, $min, $max, $staffId))->keyBy('date');
        // Closed days with the owner's reason; a closed day without slots is not in the availability list.
        $closed = OwnerBlockedDate::where('idtenant', $tenant->id)
            ->whereBetween('tanggal', [$min->toDateString(), $max->toDateString()])->get(['tanggal', 'alasan'])
            ->mapWithKeys(fn (OwnerBlockedDate $day): array => [Carbon::parse($day->tanggal)->toDateString() => trim((string) $day->alasan)]);
        $dates = [];
        for ($day = $min->copy(); $day->lte($max); $day->addDay()) {
            $iso = $day->toDateString();
            $entry = $availability->get($iso);
            $sessionCount = $entry['available_slots'] ?? 0;
            $dates[] = [
                'date' => $iso,
                'label' => $day->locale('id')->translatedFormat('D, j M'),
                'is_available' => $sessionCount > 0,
                'is_blocked' => $closed->has($iso),
                'closed_reason' => $closed->get($iso) ?: null,
                'session_count' => $sessionCount,
                // Share of the day's sessions that can no longer be booked, for the thin line under the date.
                'filled_percent' => ($entry['total_slots'] ?? 0) > 0 ? (int) round(100 - $sessionCount / $entry['total_slots'] * 100) : null,
            ];
        }
        $selected = collect($dates)->firstWhere('date', $date);
        if ($selected === null) {
            $selected = collect($dates)->firstWhere('is_available', true) ?? $dates[0];
        }
        $date = $selected['date'];
        $slots = $selected['is_blocked'] ? [] : $this->availability->getTimeSlots($tenant, $service, $date, $staffId);
        $groups = collect($slots)->groupBy('session');
        $label = Carbon::parse($date, 'Asia/Jakarta')->locale('id')->translatedFormat('l, j M Y');
        $priceLabel = Rupiah::format($service->harga);
        $weekendPrice = SlotPricing::weekendPrice(
            (float) $service->harga,
            $tenant->weekend_price_type,
            $tenant->weekend_price_value !== null ? (float) $tenant->weekend_price_value : null,
        );
        $weekendPriceLabel = $weekendPrice === null ? $priceLabel : Rupiah::format($weekendPrice);

        return [
            'dates' => $dates,
            'selectedDate' => $date,
            'isBlocked' => $selected['is_blocked'],
            'selectedDateFormatted' => $label,
            'selectedDateLabel' => $label,
            'morningSlots' => $groups->get('morning', collect())->values()->all(),
            'afternoonSlots' => $groups->get('afternoon', collect())->values()->all(),
            'eveningSlots' => $groups->get('evening', collect())->values()->all(),
            'servicePayload' => [
                'id' => $service->id,
                'name' => $service->namalayanan,
                'price' => (float) $service->harga,
                'price_label' => $priceLabel,
                'duration' => (int) $service->durasi,
                'duration_unit' => $service->satuan_durasi ?: 'menit',
                'image_url' => $service->picture_url,
                ...($weekendPriceLabel !== $priceLabel ? ['weekend_price_label' => $weekendPriceLabel] : []),
            ],
        ];
    }
}
