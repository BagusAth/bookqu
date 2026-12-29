<?php

namespace App\Actions\Customer;

use App\Actions\Booking\GetBookingTimeRanges;
use App\Actions\Booking\GetCancellationReason;
use App\Actions\CustomerAccess\CustomerAccessLinks;
use App\Actions\Payment\GetCustomerRefundForm;
use App\Actions\Subscription\TenantHasFeature;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\CustomerAccess\AccessContext;
use App\Domain\CustomerAccess\AccessOperation;
use App\Domain\Payment\PaymentRules;
use App\Domain\Payment\PaymentState;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Payment;
use App\Models\Tenant;
use App\Support\CustomerBookingRoutes;
use App\Support\PaymentMethodLabel;
use App\Support\Rupiah;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class GetCustomerManagementPage
{
    public function __construct(
        private GetBookingTimeRanges $ranges,
        private GetCustomerRefundForm $refundForm,
        private CustomerAccessLinks $links,
        private TenantHasFeature $hasFeature,
        private GetCustomerTicket $ticket,
        private GetCancellationReason $cancellationReason,
    ) {}

    /**
     * One review per visit: the completed booking to review once no session is still to come.
     *
     * @param  Collection<int, Booking>  $bookings
     */
    private function reviewBooking(Collection $bookings): ?Booking
    {
        if ($bookings->contains(fn (Booking $row): bool => in_array($row->status, [BookingState::STATUS_PENDING, BookingState::STATUS_PAID], true))) {
            return null;
        }
        $completed = $bookings->where('status', BookingState::STATUS_COMPLETED);

        return $completed->first(fn (Booking $row): bool => $row->review !== null) ?? $completed->first();
    }

    /**
     * @param  iterable<Booking>  $bookings  Bookings resolved from the management grant.
     * @return array<string, mixed>
     */
    public function execute(AccessContext $access, Tenant $tenant, iterable $bookings, ?Payment $payment, bool $group): array
    {
        $bookings = collect($bookings)->values();
        $booking = $bookings->firstOrFail();
        $ranges = $this->ranges->execute($bookings);
        $bookingCode = $booking->booking_code;
        $isMulti = $bookings->count() > 1 || $booking->isMultiSlot();
        $paid = $payment?->status === PaymentState::STATUS_SUKSES;
        $allowsScheduleAction = ! $group || $paid;
        $canReschedule = $allowsScheduleAction && $booking->canBeRescheduled() && ! BookingRules::hasUndecidedRequest($booking);
        $deadline = $allowsScheduleAction && $booking->status === BookingState::STATUS_PAID
            ? BookingRules::rescheduleDeadline($booking, $isMulti ? null : $ranges['timeRange']) : null;
        $status = $group && ! $paid
            ? PaymentState::formatLabel($payment->status ?? PaymentState::STATUS_PENDING, customer: true)
            : BookingState::formatLabel($booking->status);
        $date = $ranges['timeRange']->start->locale('id')->translatedFormat('l, j M Y');
        $address = trim((string) $tenant->alamat);
        $reference = $group ? $payment?->order_id : $bookingCode;
        $merchantWaUrl = GetCustomerPanel::whatsAppUrl((string) $tenant->nomorhp,
            "Halo {$tenant->namabisnis}, saya ingin bertanya mengenai reservasi saya ({$reference}).");
        $invoiceUrl = match (true) {
            ! $paid => null,
            $group => route('booking.manage.payment.invoice', ['order_id' => $payment->order_id]),
            in_array($booking->status, [BookingState::STATUS_PAID, BookingState::STATUS_COMPLETED], true) => route('booking.manage.invoice', ['booking_code' => $bookingCode]),
            default => null,
        };
        $payAtBusiness = $payment !== null && PaymentRules::isPaidAtBusiness($payment);
        $continuePaymentUrl = $payment !== null && ! $payAtBusiness && $payment->expired_at !== null && $payment->isPending()
            && $access->allows(AccessOperation::Payment, $payment, $booking)
            && $access->bookings->every(fn (Booking $row): bool => $row->status === BookingState::STATUS_PENDING)
            ? $this->links->payment($payment, 'payment') : null;

        $refundForm = $this->refundForm->execute($access, $booking);
        // Money that arrived too late did arrive: "Gagal" would contradict the refund on the same page
        $paidLate = $payment?->status === PaymentState::STATUS_GAGAL && ($refundForm['refund'] ?? null) !== null;

        return $refundForm + [
            'tenant' => $tenant,
            'booking' => $booking,
            'isMultiSlot' => $isMulti,
            'reference' => $reference,
            'referenceLabel' => $group ? 'Nomor pesanan' : 'Kode reservasi',
            'isGroupPage' => $group,
            'statusLabel' => $status,
            'statusTone' => match ($booking->status) {
                BookingState::STATUS_PAID, BookingState::STATUS_COMPLETED => 'success',
                BookingState::STATUS_CANCELLED, BookingState::STATUS_NO_SHOW => 'danger',
                default => 'warning',
            },
            'sessionDate' => $date,
            'ticket' => $this->ticket->execute($bookings, $ranges),
            'cancellationReason' => $booking->status === BookingState::STATUS_CANCELLED ? $this->cancellationReason->execute($booking) : null,
            'isFree' => $payment !== null && (float) $payment->jumlah <= 0,
            'totalLabel' => $payment ? Rupiah::format($payment->jumlah) : null,
            'methodLabel' => PaymentMethodLabel::for($payment?->metode),
            'paymentLabel' => $paidLate ? 'Masuk terlambat' : ($payment ? PaymentState::formatLabel($payment->status, customer: true) : null),
            'merchantWaUrl' => $merchantWaUrl,
            'storefront' => CustomerBookingRoutes::url('customer.booking.program', $tenant->slug),
            'rescheduleUrl' => $canReschedule && $bookingCode ? route('booking.manage.reschedule.show', ['booking_code' => $bookingCode]) : null,
            'rescheduleDeadline' => $deadline?->locale('id')->translatedFormat('j M, H.i'),
            'invoiceUrl' => $invoiceUrl,
            'continuePaymentUrl' => $continuePaymentUrl,
            'payAtBusiness' => $payAtBusiness,
            'mapsUrl' => $address !== '' ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($address) : null,
            'way' => $this->way($bookings->flatMap(fn (Booking $row) => $row->logs)->whereInstanceOf(BookingLog::class)->values()->all(),
                $booking->status === BookingState::STATUS_PAID && $canReschedule ? $deadline : null, $ranges['timeRange']->start, $booking->status),
            'reviewBooking' => $this->hasFeature->execute($tenant, 'reviews') ? $this->reviewBooking($bookings) : null,
            'calendarUrl' => 'https://calendar.google.com/calendar/render?'.http_build_query([
                'action' => 'TEMPLATE', 'text' => 'Reservasi '.$tenant->namabisnis, 'location' => $address, 'ctz' => 'Asia/Jakarta',
            ]).'&dates='.$ranges['timeRange']->googleCalendarDates(),
            'shareUrl' => 'https://api.whatsapp.com/send?text='.urlencode("Reservasi di {$tenant->namabisnis}\n{$date}\n".$ranges['timeRange']->displayLabel().' WIB'),
        ];
    }

    /**
     * The way of the reservation from left to right: what happened, the deadline to move it, and the session.
     *
     * @param  list<BookingLog>  $logs
     * @return list<array{label: string, at: ?string, state: string, icon?: string}>
     */
    private function way(array $logs, ?CarbonInterface $deadline, CarbonInterface $start, string $status): array
    {
        $labels = [
            'created' => 'Dipesan', 'payment_success' => 'Dibayar', 'paid' => 'Dibayar', 'payment_failed' => 'Pembayaran gagal',
            'cancelled' => 'Dibatalkan', 'rescheduled' => 'Jadwal diubah', 'completed' => 'Selesai', 'no_show' => 'Tidak datang',
        ];
        // The last time of each kind: a reservation moved three times still fits on one line.
        $steps = collect($logs)->filter(fn (BookingLog $log): bool => isset($labels[$log->event]))->sortBy('created_at')
            ->keyBy(fn (BookingLog $log): string => $labels[$log->event])->sortBy('created_at')
            ->map(fn (BookingLog $log, string $label): array => [
                'label' => $label,
                'at' => Carbon::parse($log->created_at)->locale('id')->translatedFormat('j M'),
                'state' => in_array($log->event, ['payment_failed', 'cancelled', 'no_show'], true) ? 'ended' : 'done',
            ])->values()->all();
        if ($deadline !== null) {
            $steps[] = ['label' => 'Batas ubah', 'at' => $deadline->locale('id')->translatedFormat('j M'), 'state' => 'due'];
        }
        if ($status === BookingState::STATUS_PAID && $start->isFuture()) {
            $steps[] = ['label' => 'Sesi', 'at' => $start->locale('id')->translatedFormat('j M'), 'state' => 'next'];
        }

        return $steps;
    }
}
