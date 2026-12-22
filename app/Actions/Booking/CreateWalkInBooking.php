<?php

namespace App\Actions\Booking;

use App\Actions\CustomerAccess\RequestManagementDelivery;
use App\Actions\Payment\PaymentLifecycle;
use App\Actions\Schedule\ClaimSlots;
use App\Actions\Schedule\SlotClaimRefused;
use App\Actions\Staff\ClaimStaff;
use App\Domain\Booking\BookingState;
use App\Domain\Booking\StaffRoster;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\TenantContext;
use App\Traits\ClearsBookingCache;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateWalkInBooking
{
    use ClearsBookingCache;

    /**
     * Execute walk-in booking creation by owner.
     *
     * @param array{
     *     idschedule: int,
     *     namapelanggan: string,
     *     nomorhp: string,
     *     email?: ?string,
     *     catatan?: ?string,
     *     metode?: ?string,
     *     selected_addons?: list<array{id: int, quantity: int}>|null,
     *     peserta?: int|null,
     *     idstaff?: int|null
     * } $data
     */
    public function execute(Tenant $tenant, array $data): ?Booking
    {
        $participants = max(1, (int) ($data['peserta'] ?? 1));

        try {
            $booking = DB::transaction(function () use ($tenant, $data, $participants) {
                ClaimSlots::lockTenant((int) $tenant->id);
                $selected = app(TenantContext::class)->run((int) $tenant->id, fn () => Schedule::query()->where('idtenant', $tenant->id)->find($data['idschedule']));
                if (! $selected) {
                    return null;
                }

                // Owner walk-ins use the same claim as customer bookings (ADR-0005 decision 2)
                $day = Carbon::parse($selected->tanggal)->toDateString();
                $roster = StaffRoster::forService((int) $tenant->id, (int) $selected->idlayanan, $day, $day,
                    staffId: isset($data['idstaff']) ? (int) $data['idstaff'] : null);
                $schedule = app(ClaimSlots::class)
                    ->execute($tenant, (int) $selected->idlayanan, [(int) $data['idschedule']], participants: $participants, staff: $roster)
                    ->first();
                $staffId = app(ClaimStaff::class)->execute($roster, [$schedule]);

                // Walk-ins use the same pricing rule as the storefront (ADR-0019 decision 6)
                $service = $schedule->layanan;
                if (! $service instanceof Service) {
                    return null;
                }
                $slotDate = Carbon::parse($schedule->tanggal)->toDateString();
                $quote = app(QuoteBooking::class)->execute($tenant, $service, $slotDate, [$schedule], $participants, selection: $data['selected_addons'] ?? []);
                $amount = $quote['total'];

                // Create Payment record for Walk-in
                $orderId = 'WLK-'.strtoupper(Str::random(10));
                $payment = app(PaymentLifecycle::class)->recordSettled([
                    'idtenant' => $tenant->id,
                    'tipe' => 'booking',
                    'provider' => 'manual',

                    'jumlah' => $amount,
                    'metode' => $data['metode'] ?? 'cash',
                    'order_id' => $orderId,
                    'nama_pembayar' => $data['namapelanggan'],
                    'email_pembayar' => $data['email'] ?? ($tenant->user->email ?? 'walkin@example.com'),
                    'hp_pembayar' => $data['nomorhp'],
                    'price_breakdown' => $quote,
                ]);

                app(BookingPricingReservations::class)->reserve($payment);
                app(BookingPricingReservations::class)->finish($payment, paid: true);

                // Create Booking record
                $booking = Booking::create([
                    'idtenant' => $tenant->id,
                    'idlayanan' => $schedule->idlayanan,
                    'idschedule' => $schedule->id,
                    'idstaff' => $staffId,
                    'idpayment' => $payment->id,
                    'namapelanggan' => $data['namapelanggan'],
                    'nomorhp' => $data['nomorhp'],
                    'email' => $data['email'] ?? null,
                    'tanggalbooking' => $schedule->tanggal,
                    'jam' => $schedule->jam_mulai,
                    'peserta' => $participants,
                    'status' => BookingState::STATUS_PAID,
                    'catatan' => $data['catatan'] ?? 'Walk-in booking via Owner Calendar',
                ]);

                $booking->assignBookingCode();
                BookingLog::record($booking->id, 'walk_in_created', 'Booking dicatat oleh tim.');
                if ($booking->email) {
                    app(RequestManagementDelivery::class)->execute($payment, 'confirmed');
                }

                return $booking;
            });
        } catch (SlotClaimRefused) {
            $booking = null;
        }

        if (! $booking) {
            return null;
        }

        $dateStr = $booking->tanggalbooking instanceof Carbon
            ? $booking->tanggalbooking->toDateString()
            : Carbon::parse($booking->tanggalbooking)->toDateString();

        $this->clearBookingAvailabilityCache(
            (int) $booking->idtenant,
            (int) $booking->idlayanan,
            $dateStr
        );

        return $booking;
    }
}
