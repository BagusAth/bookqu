<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Domain\Booking\BookingRules;
use App\Domain\Schedule\AvailabilityRules;
use App\Models\OwnerBlockedDate;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\Voucher;
use App\Support\Rupiah;
use Carbon\Carbon;
use Carbon\CarbonImmutable;

/**
 * Messages to start from when a member greets a customer who stayed away. An offer appears only when it is true
 * now: a promo that can be used, an hour that is still open for the service the customer usually books.
 */
final class PrepareGreetings
{
    private const DAYS_AHEAD = 7;

    /**
     * @param  array<int, Service>  $usualServices  the usual service per customer id
     * @return callable(int $customerId, string $name): list<array{label: string, text: string}>
     */
    public function execute(Tenant $tenant, array $usualServices, ?string $bookingUrl): callable
    {
        $link = $bookingUrl === null ? '' : ' Booking di '.$bookingUrl;
        $voucher = $usualServices === [] ? null : Voucher::where('idtenant', $tenant->id)->where('is_active', true)->latest('id')->get()
            ->first(fn (Voucher $voucher): bool => $voucher->isValid((float) $voucher->min_spending));
        $open = $this->nextOpenHours($tenant, array_values(array_unique(array_map(fn (Service $service): int => (int) $service->id, $usualServices))));

        return function (int $customerId, string $name) use ($tenant, $usualServices, $link, $voucher, $open): array {
            $hello = 'Halo '.self::addressed($name).', sudah lama tidak mampir ke '.$tenant->namabisnis.'.';
            $greetings = [['label' => 'Apa kabar', 'text' => $hello.' Mau kami bantu pilih jadwal?'.$link]];
            if ($voucher !== null) {
                $value = $voucher->discount_type === 'percentage' ? (float) $voucher->discount_value.'%' : Rupiah::format((float) $voucher->discount_value);
                $greetings[] = ['label' => 'Tawarkan promo', 'text' => $hello.' Pakai kode '.$voucher->code.' untuk potongan '.$value.'.'.$link];
            }
            $service = $usualServices[$customerId] ?? null;
            if ($service !== null && isset($open[$service->id])) {
                $greetings[] = ['label' => 'Kabari jam kosong', 'text' => $hello.' '.$service->namalayanan.' masih kosong '.$open[$service->id].'. Mau saya simpankan?'.$link];
            }

            return $greetings;
        };
    }

    /** "Kak Sari" for a person; a company, school or shop is named in full. */
    private static function addressed(string $name): string
    {
        $words = explode(' ', trim($name));

        return in_array(mb_strtoupper(rtrim($words[0], '.')), ['PT', 'CV', 'UD', 'PD', 'TK', 'SD', 'SMP', 'SMA', 'SMK', 'RS', 'TOKO', 'YAYASAN', 'KOMUNITAS', 'SEKOLAH', 'KANTOR'], true)
            ? trim($name) : 'Kak '.$words[0];
    }

    /**
     * @param  list<int>  $serviceIds
     * @return array<int, string> the first open hour per service, such as "Sabtu 26 Des pukul 14.00"
     */
    private function nextOpenHours(Tenant $tenant, array $serviceIds): array
    {
        if ($serviceIds === []) {
            return [];
        }

        $today = CarbonImmutable::today('Asia/Jakarta');
        $bounds = [$today->toDateString(), $today->addDays(self::DAYS_AHEAD)->endOfDay()->toDateTimeString()];
        $blocked = OwnerBlockedDate::where('idtenant', $tenant->id)->whereBetween('tanggal', $bounds)->toBase()->pluck('tanggal')
            ->map(fn (string $date): string => substr($date, 0, 10))->all();
        [$taken, $bindings] = BookingRules::seatsTakenSql();

        return Schedule::where('idtenant', $tenant->id)->whereIn('idlayanan', $serviceIds)->where('status', 'tersedia')
            ->whereBetween('tanggal', $bounds)->whereRaw($taken.' = 0', $bindings)
            ->orderBy('tanggal')->orderBy('jam_mulai')->toBase()->get(['idlayanan', 'tanggal', 'jam_mulai'])
            ->reject(fn (object $slot): bool => in_array(substr((string) $slot->tanggal, 0, 10), $blocked, true)
                || AvailabilityRules::isSlotPast(substr((string) $slot->tanggal, 0, 10), (string) $slot->jam_mulai))
            ->unique('idlayanan')
            ->mapWithKeys(fn (object $slot): array => [(int) $slot->idlayanan => Carbon::parse((string) $slot->tanggal)->locale('id')->translatedFormat('l, j M').' pukul '.str_replace(':', '.', substr((string) $slot->jam_mulai, 0, 5))])
            ->all();
    }
}
