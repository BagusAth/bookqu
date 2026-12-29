<?php

namespace App\Actions\Booking;

use App\Actions\CustomerAccess\IssueCustomerAccess;
use App\Actions\CustomerAccess\RequestManagementDelivery;
use App\Actions\Payment\CreateBookingPayment;
use App\Actions\Payment\PaymentLifecycle;
use App\Actions\Schedule\ClaimSlots;
use App\Actions\Schedule\SlotClaimRefused;
use App\Actions\Staff\ClaimStaff;
use App\Actions\Staff\GetStaffChoices;
use App\Actions\Subscription\NotifyBookingQuota;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Booking\CheckoutLimits;
use App\Domain\Booking\StaffRoster;
use App\Domain\CustomerAccess\AccessProfile;
use App\Domain\Payment\PaymentTransition;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Subscription\SubscriptionUsage;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Notifications\NewBookingOwnerNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class CreateBooking
{
    protected CreateBookingPayment $bookingPaymentAction;

    protected PaymentLifecycle $paymentLifecycle;

    protected ClaimSlots $claimSlots;

    public function __construct(
        ?CreateBookingPayment $bookingPaymentAction = null,
        ?PaymentLifecycle $paymentLifecycle = null,
        ?ClaimSlots $claimSlots = null
    ) {
        $this->bookingPaymentAction = $bookingPaymentAction ?? app(CreateBookingPayment::class);
        $this->paymentLifecycle = $paymentLifecycle ?? app(PaymentLifecycle::class);
        $this->claimSlots = $claimSlots ?? app(ClaimSlots::class);
    }

    /**
     * Execute the customer booking checkout workflow.
     *
     * @param  array{namapelanggan: string, nomorhp: string, email: string, catatan: ?string}  $customerData
     * @param  list<array{id: int, quantity: int}>  $addOns
     * @param  ?int  $staffId  the person the customer chose; null means anyone who is free
     */
    public function execute(
        Tenant $tenant,
        Service $service,
        string $selectedDate,
        array $selectedTimes,
        array $scheduleIds,
        array $customerData,
        int $participants = 1,
        ?string $voucherCode = null,
        array $addOns = [],
        ?string $fingerprint = null,
        ?int $staffId = null,
    ): array {
        $slotCount = count($scheduleIds);
        $participants = max(1, $participants);

        if ($slotCount > CheckoutLimits::MAX_SESSIONS) {
            return ['error' => CheckoutLimits::tooManySessions()];
        }

        // Wrap slot availability check, atomic quota check, and booking/payment creation in a transaction
        try {
            $result = DB::transaction(function () use ($tenant, $service, $selectedDate, $scheduleIds, $customerData, $slotCount, $participants, $voucherCode, $addOns, $fingerprint, $staffId) {
                $wib = 'Asia/Jakarta';

                // Tenant-first synchronization before any child row (ADR-0005 decision 4)
                ClaimSlots::lockTenant((int) $tenant->id);

                if ($this->unpaidOrders($tenant, (string) $customerData['nomorhp']) >= CheckoutLimits::MAX_UNPAID_ORDERS) {
                    throw ValidationException::withMessages(['nomorhp' => CheckoutLimits::tooManyUnpaidOrders()]);
                }

                // 1. Atomic monthly booking quota check inside transaction: lock stable synchronization row (Subscription or Tenant)
                $subscription = Subscription::with('plan')
                    ->where('idtenant', $tenant->id)
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();

                if (! $subscription) {
                    DB::table('tenants')->where('id', $tenant->id)->lockForUpdate()->first();
                }

                if (! EntitlementRules::isUnlimitedBooking($subscription)) {
                    $onlineBookings = SubscriptionUsage::countOnlineBookings((int) $tenant->id, withHolds: true);

                    $bookingQuota = EntitlementRules::canCreateBooking($subscription, $onlineBookings, $slotCount);
                    if (! $bookingQuota['allowed'] && $bookingQuota['message']) {
                        return [
                            'quota_error' => true,
                            'error' => $bookingQuota['message'],
                        ];
                    }
                }

                // The plan, service, business and active state of a chosen person are read again under the lock (D-032 point 5)
                if ($staffId !== null && app(GetStaffChoices::class)->accept($tenant, $service, $staffId) === null) {
                    return ['error' => 'Staf yang dipilih sudah tidak tersedia. Pilih staf atau waktu lagi.'];
                }
                $roster = StaffRoster::forService((int) $tenant->id, (int) $service->id, $selectedDate, $selectedDate, staffId: $staffId);

                // 2. Claim the selected schedules: lock, verify ownership, reclaim stale pending
                // bookings and re-check them with the rule listings use (ADR-0005)
                $orderedSchedules = $this->claimSlots
                    ->execute($tenant, (int) $service->id, $scheduleIds, $selectedDate, participants: $participants, staff: $roster)
                    ->all();

                // 3. Contiguous validation: Sort schedules by jam_mulai ascending
                usort($orderedSchedules, fn ($a, $b) => strcmp($a->jam_mulai, $b->jam_mulai));

                if (! BookingRules::validateContiguousSlots($orderedSchedules)) {
                    return ['error' => 'Slot harus berurutan tanpa jeda.'];
                }

                $assignedStaffId = app(ClaimStaff::class)->execute($roster, $orderedSchedules);

                // 4. Quote through the single booking pricing rule, inside the lock (ADR-0019)
                $currentService = $orderedSchedules[0]->layanan;
                if (! $currentService instanceof Service) {
                    throw ValidationException::withMessages(['checkout' => 'Layanan tidak tersedia.']);
                }
                $quote = app(QuoteBooking::class)->execute($tenant, $currentService, $selectedDate, $orderedSchedules, $participants, $voucherCode, $addOns);
                if (($quote['promo'] !== null || $quote['add_ons'] !== []) && $fingerprint === null) {
                    throw ValidationException::withMessages(['checkout' => 'Periksa ringkasan harga sebelum melanjutkan.']);
                }
                if ($fingerprint !== null && ! hash_equals($fingerprint, app(StorefrontCheckoutState::class)->fingerprintOfQuote($currentService, $selectedDate, $quote, $staffId))) {
                    throw ValidationException::withMessages(['checkout' => 'Harga atau pilihan jadwal berubah. Periksa kembali ringkasan pesanan.']);
                }
                $hargaAkhir = $quote['total'];

                $fullCatatan = trim($customerData['catatan'] ?? '');
                if ($slotCount > 1) {
                    $timeList = implode(', ', array_map(fn ($s) => substr($s->jam_mulai, 0, 5), $orderedSchedules));
                    $fullCatatan .= ($fullCatatan ? ' | ' : '')."Multi-slot ({$slotCount}x): {$timeList}";
                }

                // 5. Free booking path ($0)
                if ($hargaAkhir <= 0) {
                    $payment = $this->bookingPaymentAction->createFreePayment($tenant, $customerData, $fullCatatan);

                    $createdBookings = [];
                    foreach ($orderedSchedules as $schedule) {
                        $slotTime = Carbon::parse($selectedDate.' '.$schedule->jam_mulai, $wib)->format('H:i');
                        $bk = Booking::create([
                            'idtenant' => $tenant->id,
                            'idlayanan' => $service->id,
                            'idschedule' => $schedule->id,
                            'idstaff' => $assignedStaffId,
                            'namapelanggan' => $customerData['namapelanggan'],
                            'nomorhp' => $customerData['nomorhp'],
                            'email' => $customerData['email'],
                            'tanggalbooking' => $selectedDate,
                            'jam' => $slotTime.':00',
                            'peserta' => $participants,
                            'status' => BookingState::STATUS_PAID,
                            'idpayment' => $payment->id,
                            'booking_code' => Booking::generateBookingCode(),

                            'catatan' => $fullCatatan ?: null,
                        ]);
                        $createdBookings[] = $bk;
                    }

                    if (! empty($createdBookings)) {
                        $payment->update(['price_breakdown' => $quote]);
                    }

                    app(BookingPricingReservations::class)->reserve($payment);
                    app(BookingPricingReservations::class)->finish($payment, paid: true);
                    app(RequestManagementDelivery::class)->execute($payment, 'confirmed');

                    return [
                        'access' => app(IssueCustomerAccess::class)->execute($payment, AccessProfile::Checkout),
                        'free' => true,
                        'payment' => $payment,
                        'bookings' => $createdBookings,
                        'schedules' => $orderedSchedules,
                        'hargaAkhir' => 0,
                    ];
                }

                // 6. Paid booking path: create single payment and N bookings with status 'pending'
                $payment = $this->bookingPaymentAction->createPendingPayment($tenant, $hargaAkhir, $customerData, $fullCatatan);
                $orderId = $payment->order_id;

                $createdBookings = [];
                foreach ($orderedSchedules as $schedule) {
                    $slotTime = Carbon::parse($selectedDate.' '.$schedule->jam_mulai, $wib)->format('H:i');
                    $newBooking = Booking::create([
                        'idtenant' => $tenant->id,
                        'idlayanan' => $service->id,
                        'idschedule' => $schedule->id,
                        'idstaff' => $assignedStaffId,
                        'namapelanggan' => $customerData['namapelanggan'],
                        'nomorhp' => $customerData['nomorhp'],
                        'email' => $customerData['email'],
                        'tanggalbooking' => $selectedDate,
                        'jam' => $slotTime.':00',
                        'peserta' => $participants,
                        'status' => BookingState::STATUS_PENDING,
                        'idpayment' => $payment->id,
                        'booking_code' => Booking::generateBookingCode(),

                        'catatan' => $fullCatatan ?: null,
                    ]);
                    $createdBookings[] = $newBooking;
                }

                if (! empty($createdBookings)) {
                    $payment->update(['price_breakdown' => $quote]);
                }

                app(BookingPricingReservations::class)->reserve($payment);

                return [
                    'access' => app(IssueCustomerAccess::class)->execute($payment, AccessProfile::Checkout),
                    'free' => false,
                    'bookings' => $createdBookings,
                    'payment' => $payment,
                    'schedules' => $orderedSchedules,
                    'orderId' => $orderId,
                    'hargaAkhir' => $hargaAkhir,
                ];
            });
        } catch (SlotClaimRefused $refused) {
            return ['error' => $refused->getMessage(), 'refusal' => $refused->refusal, 'slot_time' => str_replace(':', '.', $refused->slotTime)];
        }

        if (isset($result['error'])) {
            return $result;
        }

        // Free booking post-processing: notifications & cache
        if ($result['free']) {
            $payment = $result['payment'];
            $bookingsList = collect($result['bookings']);
            $firstBooking = $bookingsList->first();

            if ($firstBooking) {
                $firstBooking->load(['tenant.user', 'layanan', 'payment']);

                app(NotifyBookingQuota::class)->execute($tenant);
                $owner = $firstBooking->tenant?->user;
                if ($owner) {
                    try {
                        $owner->notify(new NewBookingOwnerNotification($firstBooking));
                    } catch (\Throwable $e) {
                        Log::error('Gagal kirim notif free booking ke owner', ['exception_type' => $e::class, 'booking_id' => $firstBooking->id]);
                    }
                }

            }

            return $result;
        }

        // Paid booking post-processing: Initialize payment via active gateway driver
        $payment = $result['payment'];
        $bookings = $result['bookings'];
        $hargaAkhir = $result['hargaAkhir'];
        $orderId = $result['orderId'];

        try {
            $paymentResult = $this->bookingPaymentAction->initializePayment(
                $payment,
                $service,
                $customerData,
                count($bookings)
            );
            $result['payment_url'] = $paymentResult['payment_url'] ?? $payment->payment_url;
            $result['snapToken'] = $paymentResult['snap_token'] ?? $payment->snap_token;
        } catch (\Throwable $e) {
            Log::error('Payment Initialization Error (Booking)', [
                'exception_type' => $e::class, 'exception_file' => $e->getFile(), 'exception_line' => $e->getLine(),
                'tenant_id' => $tenant->id, 'payment_id' => $payment->id, 'order_id' => $payment->order_id,
            ]);
            // Payment initialization failed — the payment fails and its bookings are cancelled
            $this->paymentLifecycle->transition($payment, PaymentTransition::InitiationFailed);

            return [
                'error' => 'Gagal memproses pembayaran. Silakan coba lagi.',
                'snap_error' => true,
            ];
        }

        return $result;
    }

    /** Online orders of this phone number that still hold their sessions, read under the tenant lock. */
    private function unpaidOrders(Tenant $tenant, string $phone): int
    {
        $holding = BookingRules::applyOccupiesSlotCondition(DB::table('bookings')
            ->join('payments as orders', 'orders.id', '=', 'bookings.idpayment')
            ->where('orders.provider', '!=', 'manual')
            ->where('bookings.idtenant', $tenant->id)
            ->where('bookings.status', BookingState::STATUS_PENDING));
        $key = CheckoutLimits::samePhoneKey($phone);

        return $holding->get(['bookings.idpayment', 'bookings.nomorhp'])
            ->filter(fn (object $booking): bool => CheckoutLimits::samePhoneKey((string) $booking->nomorhp) === $key)
            ->unique('idpayment')->count();
    }
}
