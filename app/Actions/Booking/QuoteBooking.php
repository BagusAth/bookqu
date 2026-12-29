<?php

namespace App\Actions\Booking;

use App\Domain\Booking\BookingMode;
use App\Domain\Booking\BookingPricing;
use App\Domain\Modules\ModuleRelease;
use App\Domain\Schedule\PriceRules;
use App\Domain\Subscription\EntitlementRules;
use App\Models\AdditionalItem;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\Voucher;
use Illuminate\Validation\ValidationException;

final class QuoteBooking
{
    public function __construct(private BookingPricingReservations $reservations) {}

    /**
     * @param  iterable<Schedule>  $schedules
     * @param  list<array{id: int, quantity: int}>  $selection
     * @return array<string, mixed>
     */
    public function execute(Tenant $tenant, Service $service, string $date, iterable $schedules, int $participants = 1, ?string $code = null, array $selection = []): array
    {
        // BQ-194: every booking is priced here, so one party cannot be charged or seated as several people.
        if ($service->booking_mode === BookingMode::Private && $participants > BookingMode::participantLimit($service->booking_mode, $service->kapasitas)) {
            throw ValidationException::withMessages(['peserta' => 'Layanan ini disewa satu pihak per slot, jadi jumlah peserta tidak perlu diisi.']);
        }

        $voucher = null;
        $items = [];
        if (filled($code) || $selection !== []) {
            $subscription = $tenant->subscription()->with('plan')->first();
            if (filled($code)) {
                $this->requireFeature($subscription, 'promos', 'voucher_code');
                $voucher = Voucher::where('idtenant', $tenant->id)
                    ->where('code', strtoupper(trim((string) $code)))->first();
                if ($voucher === null) {
                    throw ValidationException::withMessages(['voucher_code' => 'Kode promo tidak ditemukan. Periksa lagi tulisannya.']);
                }
                if ($voucher->is_active && $voucher->usage_limit !== null
                    && $voucher->used_count + $this->reservations->held('voucher_id', $voucher->id) >= $voucher->usage_limit) {
                    throw ValidationException::withMessages(['voucher_code' => 'Kuota kode promo ini sudah habis.']);
                }
            }
            if ($selection !== []) {
                $this->requireFeature($subscription, 'add-ons', 'selected_addons');
                $linked = AdditionalItem::where('additional_items.idtenant', $tenant->id)
                    ->where('is_active', true)->whereIn('id', array_column($selection, 'id'))
                    ->whereExists(fn ($link) => $link->selectRaw('1')->from('additional_item_service')
                        ->whereColumn('idadditional_item', 'additional_items.id')->where('idservice', $service->id))
                    ->get()->keyBy('id');

                $quantities = [];
                foreach ($selection as $line) {
                    $id = (int) $line['id'];
                    $quantities[$id] = ($quantities[$id] ?? 0) + (int) $line['quantity'];
                }
                ksort($quantities);
                foreach ($quantities as $id => $quantity) {
                    $item = $linked->get($id);
                    if ($item === null || $quantity < 1 || (! $item->is_unlimited
                        && $quantity + $this->reservations->held('additional_item_id', $id) > $item->stock)) {
                        throw ValidationException::withMessages(['selected_addons' => 'Stok tambahan yang Anda pilih tidak cukup. Kurangi jumlahnya.']);
                    }
                    $items[] = [
                        'id' => $id, 'name' => $item->name, 'quantity' => $quantity,
                        'price' => (float) $item->price, 'unlimited' => (bool) $item->is_unlimited,
                    ];
                }
            }
        }

        return BookingPricing::quote($service, $schedules, PriceRules::forTenant($tenant, $date, $date), $participants, $items, $voucher);
    }

    private function requireFeature(?Subscription $subscription, string $feature, string $field): void
    {
        if (ModuleRelease::state($feature) !== 'released' || ! EntitlementRules::canAccessFeature($subscription, $feature)['allowed']) {
            $messages = [$field => 'Fitur ini tidak tersedia untuk paket bisnis.'];
            if ($field === 'voucher_code') {
                $messages['voucher'] = $messages[$field];
            }
            throw ValidationException::withMessages($messages);
        }
    }
}
