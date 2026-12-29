<?php

namespace App\Http\Controllers\Customer;

use App\Actions\Booking\GetBookingTimeRanges;
use App\Actions\Booking\RescheduleBooking;
use App\Actions\Customer\GetCustomerInvoice;
use App\Actions\Customer\GetCustomerManagementPage;
use App\Actions\Customer\GetCustomerPanel;
use App\Actions\Customer\GetCustomerTicket;
use App\Actions\CustomerAccess\ResolveManagementTarget;
use App\Actions\Payment\GetCustomerRefundForm;
use App\Actions\Payment\RequestBookingRefund;
use App\Actions\Payment\SaveRefundAccount;
use App\Actions\Review\ReviewBooking;
use App\Actions\Schedule\GetAvailableSchedules;
use App\Domain\Booking\BookingRules;
use App\Domain\CustomerAccess\AccessContext;
use App\Domain\CustomerAccess\AccessOperation;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\Rupiah;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingManageController extends Controller
{
    private const ACCOUNT_RULES = [
        'bank_nama' => ['required', 'string', 'max:100'],
        'nomor_rekening' => ['required', 'string', 'regex:/^[0-9]{5,30}$/'],
        'nama_pemilik_rekening' => ['required', 'string', 'max:100'],
    ];

    public function __construct(private ResolveManagementTarget $targets) {}

    private function access(Request $request): AccessContext
    {
        $context = $request->attributes->get('customer_access');
        abort_unless($context instanceof AccessContext, 404);

        return $context;
    }

    /**
     * Show payment-level group management page.
     */
    public function showPaymentGroup(Request $request, string $orderId, GetCustomerManagementPage $page)
    {
        $payment = $this->targets->payment($this->access($request), $orderId);
        $bookings = $payment->bookings;
        $tenant = $payment->tenant;
        abort_unless($tenant instanceof Tenant, 404);

        // Log view event for the payment group (throttled)
        $viewKey = "manage:payment_viewed:{$payment->id}:".session()->getId();
        if (! Cache::has($viewKey)) {
            foreach ($bookings as $bk) {
                BookingLog::record((int) $bk->getKey(), 'viewed', 'Halaman manajemen reservasi dibuka oleh customer (Payment Group).');
            }
            Cache::put($viewKey, true, now()->addMinutes(30));
        }

        return view('customer.manage.details', $page->execute($this->access($request), $tenant, $bookings, $payment, group: true));
    }

    /**
     * Show payment-level group invoice page.
     */
    public function invoicePaymentGroup(Request $request, string $orderId)
    {
        $payment = $this->targets->payment($this->access($request), $orderId);

        if ($payment->status !== 'sukses') {
            abort(404, 'Invoice hanya tersedia untuk pembayaran yang berhasil.');
        }

        $bookings = $payment->bookings;
        $tenant = $payment->tenant;
        abort_unless($tenant instanceof Tenant, 404);

        return view('customer.booking.invoice', app(GetCustomerInvoice::class)->execute($tenant, $payment, $bookings,
            route('booking.manage.payment', ['order_id' => $orderId])));
    }

    // ── Shared token validation (Scoped) ───────────────────────────────────────

    public function show(Request $request, string $bookingCode, GetCustomerManagementPage $page)
    {
        $booking = $this->targets->booking($this->access($request), $bookingCode, AccessOperation::Manage);

        // Log the view event (throttled — only once per session per booking)
        $viewKey = "manage:viewed:{$booking->id}:".session()->getId();
        if (! Cache::has($viewKey)) {
            BookingLog::record($booking->id, 'viewed', 'Halaman manajemen booking dibuka oleh customer.');
            Cache::put($viewKey, true, now()->addMinutes(30));
        }

        $tenant = $booking->tenant;
        abort_unless($tenant instanceof Tenant, 404);
        $payment = $booking->payment;

        return view('customer.manage.details', $page->execute($this->access($request), $tenant, [$booking], $payment instanceof Payment ? $payment : null, group: false));
    }

    // ── Refund request and account ─────────────────────────────────────────────

    public function showRefund(Request $request, string $bookingCode, GetCustomerRefundForm $form): View|RedirectResponse
    {
        $access = $this->access($request);
        $booking = $this->targets->booking($access, $bookingCode, AccessOperation::CancelBooking);
        if ($form->execute($access, $booking)['refundBookingCode'] === null) {
            return redirect($this->manageUrl($booking))->withErrors(['cancel' => 'Permintaan pengembalian dana tidak tersedia. Hubungi bisnis.']);
        }
        $tenant = $booking->tenant;
        abort_unless($tenant instanceof Tenant, 404);
        $group = $booking->paymentGroup();

        return view('customer.manage.refund', [
            'tenant' => $tenant,
            'booking' => $booking,
            'manageUrl' => $this->manageUrl($booking),
            'ticket' => app(GetCustomerTicket::class)->execute($group, app(GetBookingTimeRanges::class)->execute($group)),
            'paidLabel' => Rupiah::format($booking->payment->jumlah ?? 0),
            'merchantWaUrl' => GetCustomerPanel::whatsAppUrl((string) $tenant->nomorhp),
        ]);
    }

    /** Where BookQu transfers money that is already owed: paid too late, or cancelled by the business. */
    public function saveRefundAccount(Request $request, string $bookingCode, SaveRefundAccount $save): RedirectResponse
    {
        $access = $this->access($request);
        $booking = $this->targets->booking($access, $bookingCode, AccessOperation::CancelBooking);
        $data = $this->validated($request, $this->manageUrl($booking), self::ACCOUNT_RULES);
        try {
            $save->execute($booking, $access, $data);
        } catch (ValidationException $refused) {
            throw $refused->redirectTo($this->manageUrl($booking));
        }

        return redirect($this->manageUrl($booking))->with('success', 'Rekening tersimpan. BookQu memproses transfernya.');
    }

    /**
     * Refused input returns to the page of the form; back() could open the JSON of the free times.
     *
     * @param  array<string, list<string>>  $rules
     * @return array<string, mixed>
     */
    private function validated(Request $request, string $returnTo, array $rules): array
    {
        $validator = Validator::make($request->all(), $rules, [
            'nomor_rekening.regex' => 'Tulis nomor rekening 5 sampai 30 angka, tanpa spasi atau tanda baca.',
            'reason.required' => 'Pilih alasannya dulu.',
        ], ['bank_nama' => 'nama bank', 'nama_pemilik_rekening' => 'nama pemilik rekening', 'detail' => 'cerita']);
        if ($validator->fails()) {
            throw (new ValidationException($validator))->redirectTo($returnTo);
        }

        return $validator->validated();
    }

    private function manageRefundUrl(string $bookingCode): string
    {
        return route('booking.manage.refund', ['booking_code' => $bookingCode]);
    }

    // ── Cancel booking ─────────────────────────────────────────────────────────

    public function cancel(Request $request, string $bookingCode, RequestBookingRefund $refund): RedirectResponse
    {
        $access = $this->access($request);
        $booking = $this->targets->booking($access, $bookingCode, AccessOperation::CancelBooking);
        if (! BookingRules::canRequestRefund($booking)) {
            return $this->toManage($bookingCode)->withErrors(['cancel' => 'Permintaan pengembalian dana tidak tersedia. Hubungi bisnis.']);
        }

        $data = $this->validated($request, $this->manageRefundUrl($bookingCode), [
            'reason' => ['required', 'string', 'max:500'],
            'detail' => ['nullable', 'string', 'max:400'],
            ...self::ACCOUNT_RULES,
        ]);
        $data['reason'] = mb_substr(implode('. ', array_filter([$data['reason'], trim((string) ($data['detail'] ?? ''))])), 0, 500);
        unset($data['detail']);
        try {
            $refund->execute($booking, $access, $data);
        } catch (ValidationException $refused) {
            throw $refused->redirectTo($this->manageUrl($booking));
        }

        return redirect($this->manageUrl($booking))
            ->with('success', 'Permintaan pengembalian dana dikirim. Reservasi tetap berlaku sampai ada keputusan.');
    }

    // ── Show reschedule form ───────────────────────────────────────────────────

    public function showReschedule(Request $request, string $bookingCode)
    {
        $booking = $this->targets->booking($this->access($request), $bookingCode, AccessOperation::Reschedule);

        if ($booking->status !== 'paid') {
            return redirect()
                ->route('booking.manage', ['booking_code' => $bookingCode])
                ->withErrors(['reschedule' => 'Hanya reservasi yang sudah terkonfirmasi yang dapat dijadwalkan ulang.']);
        }

        $group = $booking->paymentGroup();
        if (! BookingRules::canMoveTogether($group)) {
            return redirect()
                ->route('booking.manage', ['booking_code' => $bookingCode])
                ->withErrors(['reschedule' => 'Jadwal reservasi ini tidak dapat diubah sekaligus. Hubungi bisnis jika Anda perlu bantuan.']);
        }

        if (! $booking->canBeRescheduled()) {
            $rescheduleHours = $booking->tenant->reschedule_before_hours ?? 24;

            return redirect()
                ->route('booking.manage', ['booking_code' => $bookingCode])
                ->withErrors(['reschedule' => "Ubah jadwal paling lambat {$rescheduleHours} jam sebelum sesi."]);
        }

        $tenant = $booking->tenant;
        abort_unless($tenant instanceof Tenant, 404);
        $calendar = app(GetAvailableSchedules::class)->getCustomerRescheduleCalendar($booking);

        return view('customer.manage.reschedule', app(GetBookingTimeRanges::class)->execute($group) + [
            'booking' => $booking,
            'sessionCount' => $group->count(),
            'manageUrl' => $this->manageUrl($booking),
            'tenant' => $tenant,
            'merchantWaUrl' => GetCustomerPanel::whatsAppUrl((string) $tenant->nomorhp),
        ] + $calendar);
    }

    // ── Process reschedule ─────────────────────────────────────────────────────

    public function reschedule(Request $request, string $bookingCode, RescheduleBooking $rescheduleBooking)
    {
        $booking = $this->targets->booking($this->access($request), $bookingCode, AccessOperation::Reschedule);

        $validated = $request->validate([
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'schedule_id' => ['required', 'integer'],
        ]);

        $newDate = Carbon::parse($validated['tanggal'])->toDateString();
        $newScheduleId = (int) $validated['schedule_id'];

        $result = $rescheduleBooking->execute($booking, $newScheduleId, 'customer', null, $newDate, $request->attributes->get('customer_access'));

        if (! $result['success']) {
            // Never back(): the last address the browser asked for may be the JSON of the free times.
            return redirect()->route('booking.manage.reschedule.show', ['booking_code' => $bookingCode])
                ->withErrors(['reschedule' => $result['error']])->withInput($validated);
        }

        return redirect($this->manageUrl($booking))->with('success', 'Jadwal reservasi sudah diubah.');
    }

    private function toManage(string $bookingCode): RedirectResponse
    {
        return redirect()->route('booking.manage', ['booking_code' => $bookingCode]);
    }

    /** The page that shows every session of the reservation. */
    private function manageUrl(Booking $booking): string
    {
        return $booking->isMultiSlot() && $booking->payment instanceof Payment
            ? route('booking.manage.payment', ['order_id' => $booking->payment->order_id])
            : route('booking.manage', ['booking_code' => $booking->booking_code]);
    }

    // ── Get available time slots for reschedule (AJAX) ─────────────────────────

    public function getTimeSlots(Request $request, string $bookingCode)
    {
        $booking = $this->targets->booking($this->access($request), $bookingCode, AccessOperation::Reschedule);

        $tanggal = $request->query('tanggal');
        if (! $tanggal) {
            return response()->json(['error' => 'Tanggal diperlukan.'], 422);
        }

        $selectedDate = $request->validate(
            ['tanggal' => ['required', 'date_format:Y-m-d']],
            ['tanggal.date_format' => 'Tanggal tidak valid.'],
        )['tanggal'];
        $tenant = $booking->tenant;
        $service = $booking->layanan;

        abort_unless($tenant instanceof Tenant && $service instanceof Service, 404);

        return response()->json(app(GetAvailableSchedules::class)->getCustomerRescheduleSlots($booking, $tenant, $service, $selectedDate));
    }

    // ── Invoice ────────────────────────────────────────────────────────────────

    public function invoice(Request $request, string $bookingCode)
    {
        $booking = $this->targets->booking($this->access($request), $bookingCode, AccessOperation::Invoice);

        if (! ($booking->payment instanceof Payment) || $booking->payment->status !== 'sukses' || ! in_array($booking->status, ['paid', 'completed'])) {
            abort(404, 'Invoice hanya tersedia untuk pembayaran yang berhasil.');
        }

        $tenant = $booking->tenant;
        abort_unless($tenant instanceof Tenant, 404);

        return view('customer.booking.invoice', app(GetCustomerInvoice::class)->execute($tenant, $booking->payment, [$booking],
            route('booking.manage', ['booking_code' => $bookingCode])));
    }

    // ── Customer Review ───────────────────────────────────────────────────────

    public function storeReview(Request $request, string $bookingCode)
    {
        $booking = $this->targets->booking($this->access($request), $bookingCode, AccessOperation::Review);

        // Guard: only completed bookings can be reviewed
        if ($booking->status !== 'completed') {
            return $this->toManage($bookingCode)->withErrors(['review' => 'Ulasan hanya dapat diberikan untuk reservasi yang sudah selesai.']);
        }

        // Guard: one review per booking
        if (Review::where('idbooking', $booking->id)->exists()) {
            return $this->toManage($bookingCode)->withErrors(['review' => 'Anda sudah memberikan ulasan untuk reservasi ini.']);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Silakan pilih rating bintang 1 sampai 5.',
            'rating.min' => 'Rating minimal 1 bintang.',
            'rating.max' => 'Rating maksimal 5 bintang.',
            'komentar.max' => 'Komentar maksimal 1000 karakter.',
        ]);

        $saved = app(ReviewBooking::class)->execute(
            $request->attributes->get('customer_access'), $booking, $validated
        );
        if (! $saved) {
            return $this->toManage($bookingCode)->withErrors(['review' => 'Ulasan tidak dapat disimpan.']);
        }

        return redirect()->route('booking.manage', [
            'booking_code' => $booking->booking_code,
        ])->with('success', 'Terima kasih atas ulasan Anda! Masukan Anda sangat berarti bagi kami.');
    }
}
