<?php

namespace App\Actions\Booking;

use App\Actions\CustomerAccess\RequestManagementDelivery;
use App\Actions\Payment\PaymentLifecycle;
use App\Actions\Schedule\ClaimSlots;
use App\Actions\Schedule\SlotClaimRefused;
use App\Actions\Staff\ClaimStaff;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Booking\StaffRoster;
use App\Domain\Payment\PaymentState;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateWalkInBooking
{
    /**
     * A booking the business records for an on-site customer: one slot, or several contiguous slots with one payment.
     *
     * @param array{
     *     idschedule?: int|null,
     *     schedule_ids?: list<int>|null,
     *     namapelanggan: string,
     *     nomorhp: string,
     *     email?: ?string,
     *     catatan?: ?string,
     *     metode?: ?string,
     *     selected_addons?: list<array{id: int, quantity: int}>|null,
     *     peserta?: int|null,
     *     idstaff?: int|null
     * } $data
     * @return ?Booking the first booking of the group, or null when a slot was refused
     */
    public function execute(Tenant $tenant, array $data): ?Booking
    {
        try {
            return DB::transaction(function () use ($tenant, $data): ?Booking {
                ClaimSlots::lockTenant((int) $tenant->id);

                return $this->record($tenant, $data);
            });
        } catch (SlotClaimRefused) {
            return null;
        }
    }

    /**
     * Claim, price and record one group inside the caller's transaction, after ClaimSlots::lockTenant().
     *
     * @param  array<string, mixed>  $data  as in execute()
     * @param  ?Carbon  $payUntil  null records the money as received; a time leaves the payment open and holds the slots until then
     *
     * @throws SlotClaimRefused
     */
    public function record(Tenant $tenant, array $data, ?Carbon $payUntil = null, ?string $seriesId = null): ?Booking
    {
        $participants = max(1, (int) ($data['peserta'] ?? 1));
        $scheduleIds = array_values(array_unique(array_map('intval', ($data['schedule_ids'] ?? null) ?: [$data['idschedule'] ?? 0])));

        $selected = app(TenantContext::class)->run((int) $tenant->id, fn () => Schedule::query()->where('idtenant', $tenant->id)->find($scheduleIds[0]));
        if (! $selected) {
            return null;
        }

        // Owner walk-ins use the same claim as customer bookings (ADR-0005 decision 2)
        $day = Carbon::parse($selected->tanggal)->toDateString();
        $roster = StaffRoster::forService((int) $tenant->id, (int) $selected->idlayanan, $day, $day,
            staffId: isset($data['idstaff']) ? (int) $data['idstaff'] : null);
        $schedules = app(ClaimSlots::class)
            ->execute($tenant, (int) $selected->idlayanan, $scheduleIds, $day, participants: $participants, staff: $roster, limitDaysAhead: $seriesId === null)
            ->sortBy('jam_mulai')->values();
        if (! BookingRules::validateContiguousSlots($schedules->all())) {
            throw ValidationException::withMessages(['schedule_ids' => 'Pilih jam yang berurutan tanpa jeda.']);
        }
        $staffId = app(ClaimStaff::class)->execute($roster, $schedules);

        // Walk-ins use the same pricing rule as the storefront (ADR-0019 decision 6)
        $service = $schedules->first()?->layanan;
        if (! $service instanceof Service) {
            return null;
        }
        $quote = app(QuoteBooking::class)->execute($tenant, $service, $day, $schedules->all(), $participants, selection: $data['selected_addons'] ?? []);

        $attributes = [
            'idtenant' => $tenant->id,
            'tipe' => PaymentState::TIPE_BOOKING,
            'provider' => 'manual',

            'jumlah' => $quote['total'],
            'metode' => $data['metode'] ?? 'cash',
            // SubscriptionUsage leaves WLK- payments out of the online booking quota
            'order_id' => 'WLK-'.strtoupper(Str::random(10)),
            'nama_pembayar' => $data['namapelanggan'],
            'email_pembayar' => $data['email'] ?? ($tenant->user->email ?? 'walkin@example.com'),
            'hp_pembayar' => $data['nomorhp'],
            'price_breakdown' => $quote,
        ];
        $settled = $payUntil === null || $quote['total'] <= 0;
        $payment = $settled
            ? app(PaymentLifecycle::class)->recordSettled($attributes)
            : Payment::create($attributes + ['status' => PaymentState::STATUS_PENDING, 'expired_at' => $payUntil]);

        app(BookingPricingReservations::class)->reserve($payment);
        if ($settled) {
            app(BookingPricingReservations::class)->finish($payment, paid: true);
        }

        $first = null;
        foreach ($schedules as $schedule) {
            $booking = Booking::create([
                'idtenant' => $tenant->id,
                'idlayanan' => $schedule->idlayanan,
                'idschedule' => $schedule->id,
                'idstaff' => $staffId,
                'idpayment' => $payment->id,
                'series_id' => $seriesId,
                'namapelanggan' => $data['namapelanggan'],
                'nomorhp' => $data['nomorhp'],
                'email' => $data['email'] ?? null,
                'tanggalbooking' => $schedule->tanggal,
                'jam' => $schedule->jam_mulai,
                'peserta' => $participants,
                'status' => $settled ? BookingState::STATUS_PAID : BookingState::STATUS_PENDING,
                'catatan' => $data['catatan'] ?? 'Walk-in booking via Owner Calendar',
            ]);
            $booking->assignBookingCode();
            BookingLog::record($booking->id, 'walk_in_created', 'Booking dicatat oleh tim.');
            $first ??= $booking;
        }
        if ($settled && $first?->email) {
            app(RequestManagementDelivery::class)->execute($payment, 'confirmed');
        }

        return $first;
    }
}
