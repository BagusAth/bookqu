<?php

namespace App\Http\Controllers\Customer;

use App\Actions\Booking\CreateBooking;
use App\Actions\Booking\GetBookingAddOnOptions;
use App\Actions\Booking\LimitVisitorSessions;
use App\Actions\Booking\QuoteBooking;
use App\Actions\Booking\ResumeCheckout;
use App\Actions\Booking\StorefrontCheckoutState;
use App\Actions\CustomerAccess\CustomerAccessLinks;
use App\Actions\Staff\GetStaffChoices;
use App\Domain\Booking\BookingMode;
use App\Domain\Booking\BookingPricing;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingTimeRange;
use App\Domain\Modules\ModuleRelease;
use App\Domain\Schedule\PriceRules;
use App\Domain\Schedule\SlotRefusal;
use App\Domain\Subscription\EntitlementRules;
use App\Http\Requests\Booking\CreateBookingRequest;
use App\Http\Requests\Booking\QuoteBookingRequest;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Support\CustomerBookingRoutes;
use App\Support\DateIs;
use App\Support\Rupiah;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class BookingCheckoutController extends StorefrontBookingController
{
    public function showCheckout(string $slug_usaha)
    {
        $tenant = $this->resolveTenant($slug_usaha);

        if (! $tenant) {
            abort(404);
        }

        $booking = $this->drafts->read();
        $serviceId = $booking->serviceId ?? null;
        $selectedDate = $booking->date ?? null;
        $rawJam = $booking->times ?? null;
        $rawScheduleIds = $booking->scheduleIds ?? (! empty($booking->scheduleId) ? [$booking->scheduleId] : []);

        // Normalise to arrays
        $selectedTimes = is_array($rawJam) ? $rawJam : ($rawJam ? [$rawJam] : []);
        $scheduleIds = is_array($rawScheduleIds) ? $rawScheduleIds : ($rawScheduleIds ? [$rawScheduleIds] : []);

        if (! $serviceId) {
            return $this->restartBooking($slug_usaha);
        }

        if (! $selectedDate || empty($selectedTimes)) {
            session()->reflash();

            return CustomerBookingRoutes::route('customer.booking.schedule', $slug_usaha)
                ->withErrors(['jam' => 'Pilih jam dulu, lalu lanjutkan ke data diri.']);
        }

        $service = $this->resolveService($tenant->id, (int) $serviceId);
        if (! $service || ! $service->hasActiveFulfillment()) {
            return CustomerBookingRoutes::route('customer.booking.program', $slug_usaha)
                ->with('error', 'Layanan yang Anda pilih sedang tidak tersedia. Pilih layanan lain.');
        }

        // Resolve schedules for each selected time
        $schedules = [];
        foreach ($selectedTimes as $i => $time) {
            $sid = $scheduleIds[$i] ?? null;
            $schedule = null;
            if ($sid) {
                $schedule = Schedule::where('idtenant', $tenant->id)
                    ->where('idlayanan', $service->id)
                    ->where(DateIs::on('tanggal', $selectedDate))
                    ->find($sid);
            }
            if (! $schedule) {
                $schedule = Schedule::where('idtenant', $tenant->id)
                    ->where('idlayanan', $service->id)
                    ->where(DateIs::on('tanggal', $selectedDate))
                    ->where(function ($q) use ($time) {
                        $q->where('jam_mulai', $time)
                            ->orWhere('jam_mulai', $time.':00');
                    })
                    ->first();
            }

            if (! $schedule) {
                return CustomerBookingRoutes::route('customer.booking.time', $slug_usaha)
                    ->withErrors(['jam' => 'Pilihan jadwal sudah tidak tersedia.']);
            }

            $schedules[] = $schedule;
        }

        $quote = BookingPricing::quote($service, $schedules, PriceRules::forTenant($tenant, $selectedDate, $selectedDate));
        $hargaAkhir = $quote['total'];
        $slotPrices = array_column($quote['lines'], 'unit_price');
        $selectedRanges = array_map(fn (Schedule $slot) => BookingTimeRange::forSlot($selectedDate, (string) $slot->jam_mulai, (string) $slot->jam_selesai), $schedules);
        $selectedMinutes = array_sum(array_map(fn (BookingTimeRange $range) => (int) $range->durationMinutes(), $selectedRanges));
        $checkoutState = app(StorefrontCheckoutState::class);
        $checkoutFingerprint = $checkoutState->fingerprint($service, $selectedDate, $schedules, $booking->staffId);
        $pendingCheckout = $checkoutState->pending($tenant);

        $subscription = $tenant->subscription()->with('plan')->first();
        $showPromo = ModuleRelease::state('promos') === 'released'
            && EntitlementRules::canAccessFeature($subscription, 'promos')['allowed'];
        $participantLimit = BookingMode::participantLimit($service->booking_mode, $service->kapasitas);
        // Never offer more people than the fullest chosen time still has room for.
        $seatsLeft = $participantLimit > 1
            ? max(1, min(array_map(fn (Schedule $slot): int => $participantLimit - BookingRules::seatsTaken((int) $slot->id), $schedules))) : 1;
        $addOnOptions = app(GetBookingAddOnOptions::class)->execute($tenant, [$service->id])[$service->id] ?? [];

        $staffName = $booking->staffId === null ? null
            : collect(app(GetStaffChoices::class)->execute($tenant, $service))->firstWhere('id', $booking->staffId)['name'] ?? null;
        $checkoutSummary = [
            'date' => Carbon::parse($selectedDate)->locale('id')->translatedFormat('l, j M Y'),
            'sessions' => array_map(fn (BookingTimeRange $range, $price): array => [
                'time' => $range->displayLabel(),
                'price' => Rupiah::format($price),
            ], $selectedRanges, $slotPrices),
            'total' => Rupiah::format($hargaAkhir),
            'staff' => $staffName,
        ];

        return view('customer.booking.checkout', compact(
            'tenant',
            'service',
            'selectedMinutes',
            'checkoutFingerprint',
            'pendingCheckout',
            'showPromo',
            'addOnOptions',
            'participantLimit',
            'seatsLeft',
            'checkoutSummary',
        ) + ['bookingPolicy' => $tenant->only([
            'refunds_enabled', 'cancel_before_hours', 'reschedule_before_hours',
            'booking_min_lead_hours', 'booking_max_days_ahead', 'booking_buffer_minutes',
        ])]);
    }

    /**
     * Process checkout for multiple time slots.
     * Creates one booking per slot, with a single payment covering total.
     */
    public function processCheckout(CreateBookingRequest $request, string $slug_usaha, CreateBooking $createBooking, LimitVisitorSessions $visitorSessions)
    {
        $tenant = $this->resolveTenant($slug_usaha);
        if (! $tenant) {
            abort(404);
        }

        $resume = app(ResumeCheckout::class)->execute($tenant, $request->input('checkout_fingerprint'));
        if ($resume !== null) {
            return redirect()->away($resume);
        }

        $booking = $this->drafts->read();
        $serviceId = $booking->serviceId ?? null;
        $selectedDate = $booking->date ?? null;
        $rawJam = $booking->times ?? $request->input('jam');
        $rawScheduleIds = $booking->scheduleIds ?? (! empty($booking->scheduleId) ? [$booking->scheduleId] : ($request->input('schedule_ids') ?? ($request->has('schedule_id') ? [$request->input('schedule_id')] : [])));

        if (is_string($rawJam)) {
            $rawJam = [$rawJam];
        }
        if (is_numeric($rawScheduleIds)) {
            $rawScheduleIds = [(int) $rawScheduleIds];
        }

        // Normalise to arrays
        $selectedTimes = array_values(is_array($rawJam) ? $rawJam : ($rawJam ? [$rawJam] : []));
        $scheduleIds = array_values(is_array($rawScheduleIds) ? $rawScheduleIds : ($rawScheduleIds ? [$rawScheduleIds] : []));

        // Without a draft these come from the request, where any shape is possible
        if (array_filter([...$selectedTimes, ...$scheduleIds], is_array(...)) !== []) {
            return CustomerBookingRoutes::route('customer.booking.time', $slug_usaha)
                ->withErrors(['jam' => 'Pilihan jadwal tidak valid.']);
        }

        // Fallback: If scheduleIds is empty but selectedTimes is present, lookup schedule IDs from DB
        if (empty($scheduleIds) && ! empty($selectedTimes) && $selectedDate && $serviceId) {
            foreach ($selectedTimes as $time) {
                $foundSchedule = DB::table('schedules')
                    ->where('idtenant', $tenant->id)
                    ->where('idlayanan', (int) $serviceId)
                    ->where(DateIs::on('tanggal', $selectedDate))
                    ->where(function ($q) use ($time) {
                        $q->where('jam_mulai', $time)
                            ->orWhere('jam_mulai', $time.':00');
                    })
                    ->first();
                if ($foundSchedule) {
                    $scheduleIds[] = $foundSchedule->id;
                }
            }
        }

        if (! $serviceId || ! $selectedDate || empty($selectedTimes)) {
            return CustomerBookingRoutes::route('customer.booking.program', $slug_usaha)
                ->with('error', 'Layanan yang Anda pilih sedang tidak tersedia. Pilih layanan lain.');
        }

        $service = $this->resolveService($tenant->id, (int) $serviceId);

        if (! $service || ! $service->hasActiveFulfillment()) {
            return CustomerBookingRoutes::route('customer.booking.program', $slug_usaha)
                ->with('error', 'Layanan yang Anda pilih sedang tidak tersedia. Pilih layanan lain.');
        }

        if (empty($scheduleIds) || count($selectedTimes) !== count($scheduleIds)) {
            return CustomerBookingRoutes::route('customer.booking.time', $slug_usaha)
                ->withErrors(['jam' => 'Pilihan jadwal tidak valid.']);
        }

        if (count($scheduleIds) !== count(array_unique($scheduleIds))) {
            return CustomerBookingRoutes::route('customer.booking.time', $slug_usaha)
                ->withErrors(['jam' => 'Jadwal yang dipilih tidak boleh duplikat.']);
        }

        $checkoutState = app(StorefrontCheckoutState::class);
        $fingerprint = $request->input('checkout_fingerprint');
        $voucherCode = $request->validated('voucher_code');
        $addOns = $request->validated('selected_addons') ?? [];
        if (blank($voucherCode) && $addOns === [] && (int) ($request->validated('peserta') ?? 1) === 1
            && filled($fingerprint) && ! hash_equals((string) $checkoutState->fingerprintFor($tenant, $service, $selectedDate, $scheduleIds, $booking->staffId), $fingerprint)) {
            return CustomerBookingRoutes::route('customer.booking.checkout', $slug_usaha)
                ->withInput($request->except('checkout_fingerprint'))
                ->with('error', 'Pilihan jadwal atau harga berubah, misalnya karena diubah di tab lain. Periksa kembali ringkasan pesanan sebelum melanjutkan.');
        }

        $customerData = [
            'namapelanggan' => $request->input('namapelanggan'),
            'nomorhp' => $request->input('nomorhp'),
            'email' => $request->input('email'),
            'catatan' => $request->input('catatan'),
        ];

        $refusal = $visitorSessions->refusal($tenant, $request->ip(), count($scheduleIds));
        if ($refusal !== null) {
            return CustomerBookingRoutes::route('customer.booking.checkout', $slug_usaha)
                ->withErrors(['checkout' => $refusal])->withInput($request->except('checkout_fingerprint'));
        }

        try {
            $result = $createBooking->execute(
                $tenant,
                $service,
                $selectedDate,
                $selectedTimes,
                $scheduleIds,
                $customerData,
                (int) ($request->validated('peserta') ?? 1),
                $voucherCode,
                $addOns,
                filled($fingerprint) ? $fingerprint : null,
                $booking->staffId,
            );
        } catch (ValidationException $e) {
            return CustomerBookingRoutes::route('customer.booking.checkout', $slug_usaha)
                ->withErrors($e->errors())->withInput($request->except('checkout_fingerprint'));
        }

        // Handle slot conflict or quota error
        if (isset($result['error'])) {
            if (! empty($result['snap_error'])) {
                return CustomerBookingRoutes::route('customer.booking.checkout', $slug_usaha)->with('error', $result['error'])->withInput($request->except('checkout_fingerprint'));
            }
            if (isset($result['quota_error'])) {
                return CustomerBookingRoutes::route('customer.booking.date', $slug_usaha)
                    ->withErrors(['tanggal' => $result['error']]);
            }

            $refusal = $result['refusal'] ?? null;
            if ($refusal === SlotRefusal::ServiceUnavailable) {
                return CustomerBookingRoutes::route('customer.booking.program', $slug_usaha)
                    ->with('error', 'Layanan yang Anda pilih sedang tidak tersedia. Pilih layanan lain.');
            }
            if ($refusal === SlotRefusal::NotEnoughRoom) {
                return CustomerBookingRoutes::route('customer.booking.checkout', $slug_usaha)
                    ->withErrors(['peserta' => $result['error'].' Kurangi jumlahnya.'])->withInput($request->except('checkout_fingerprint'));
            }

            return CustomerBookingRoutes::route('customer.booking.time', $slug_usaha)
                ->withErrors(['jam' => $result['error']])
                ->with('taken_time', $refusal?->isTaken() ? $result['slot_time'] : null);
        }

        $visitorSessions->record($tenant, $request->ip(), count($scheduleIds));
        $this->drafts->clear();
        if (empty($result['free']) && ($result['payment'] ?? null) instanceof Payment) {
            $checkoutState->remember($result['payment'], is_string($fingerprint) ? $fingerprint : null);
        }

        return redirect()->away(app(CustomerAccessLinks::class)->entry($result['access']));
    }

    public function validateVoucher(QuoteBookingRequest $request, string $slug_usaha, QuoteBooking $quoteBooking, StorefrontCheckoutState $checkoutState): JsonResponse
    {
        $tenant = $this->resolveTenant($slug_usaha) ?? abort(404);
        abort_unless(ModuleRelease::state('promos') === 'released'
            || ModuleRelease::state('add-ons') === 'released'
            || ($request->filled('peserta') && ! $request->filled('voucher_code') && ! $request->filled('selected_addons')), 404);
        $draft = $this->drafts->read();
        $service = $this->resolveService($tenant->id, (int) $draft->serviceId);
        $ids = (array) ($draft->scheduleIds ?? $draft->scheduleId);
        if (($draft->tenantId !== null && (int) $draft->tenantId !== (int) $tenant->id)
            || $service === null || $draft->date === null || $ids === []) {
            throw ValidationException::withMessages(['checkout' => 'Pilih layanan dan jadwal terlebih dahulu.']);
        }
        $schedules = Schedule::where('idtenant', $tenant->id)->where('idlayanan', $service->id)
            ->where(DateIs::on('tanggal', $draft->date))->whereIn('id', $ids)->orderBy('jam_mulai')->get();
        if ($schedules->count() !== count($ids)) {
            throw ValidationException::withMessages(['checkout' => 'Pilihan jadwal tidak tersedia.']);
        }
        $schedules->first()?->load('layanan');
        $currentService = $schedules->first()?->layanan;
        abort_unless($currentService instanceof Service, 404);
        $participants = (int) ($request->validated('peserta') ?? 1);
        $addOns = $request->validated('selected_addons') ?? [];
        try {
            $quote = $quoteBooking->execute($tenant, $currentService, $draft->date, $schedules, $participants, $request->validated('voucher_code'), $addOns);
        } catch (ValidationException $refused) {
            if (! isset($refused->errors()['voucher_code'])) {
                throw $refused;
            }

            // The order itself is fine: show what it costs without the promo beside the reason.
            return response()->json([
                'message' => $refused->getMessage(),
                'errors' => $refused->errors(),
                'display' => $this->quoteDisplay($quoteBooking->execute($tenant, $currentService, $draft->date, $schedules, $participants, null, $addOns)),
            ], 422);
        }

        return response()->json([
            'quote' => $quote,
            'display' => $this->quoteDisplay($quote),
            'checkout_fingerprint' => $checkoutState->fingerprintOfQuote($service, $draft->date, $quote, $draft->staffId),
        ]);
    }

    /**
     * @param  array<string, mixed>  $quote
     * @return array<string, mixed>
     */
    private function quoteDisplay(array $quote): array
    {
        return [
            'base' => Rupiah::format($quote['base_subtotal']),
            'total' => Rupiah::format($quote['total']),
            'addOns' => collect($quote['add_ons'])->map(fn (array $item): array => [
                'id' => $item['id'],
                'name' => $item['name'],
                'quantity' => $item['quantity'],
                'amount' => Rupiah::format($item['amount']),
            ])->all(),
            'promo' => $quote['promo'] ? Rupiah::format(-$quote['promo']['discount']) : null,
        ];
    }
}
