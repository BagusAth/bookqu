<?php

namespace App\Actions\Customer;

use App\Actions\Booking\GetBookingTimeRanges;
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
use App\Models\Refund;
use App\Models\Service;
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
        $canReschedule = $allowsScheduleAction && $booking->canBeRescheduled();
        $deadline = $allowsScheduleAction && $booking->status === BookingState::STATUS_PAID
            ? BookingRules::rescheduleDeadline($booking, $isMulti ? null : $ranges['timeRange']) : null;
        $refund = $group ? null : $booking->refund;
        $status = $group && ! $paid
            ? PaymentState::formatLabel($payment->status ?? PaymentState::STATUS_PENDING, customer: true)
            : BookingState::formatLabel($booking->status);
        $date = $ranges['timeRange']->start->locale('id')->translatedFormat('l, j M Y');
        $address = trim((string) $tenant->alamat);
        $reference = $group ? $payment?->order_id : $bookingCode;
        $merchantWaUrl = GetCustomerPanel::whatsAppUrl((string) $tenant->nomorhp,
            "Halo {$tenant->namabisnis}, saya ingin bertanya mengenai reservasi saya ({$reference}).");
        $items = $bookings->sortBy(fn (Booking $item) => $ranges['sessionRanges'][$item->id]->start)
            ->values()->map(function (Booking $item) use ($ranges): array {
                $service = $item->layanan;

                return [
                    'service' => $service instanceof Service ? $service->namalayanan : 'Layanan',
                    'picture' => $service instanceof Service ? $service->picture_url : null,
                    'staff' => $item->staffName(),
                    'time' => $ranges['sessionRanges'][$item->id]->displayLabel(),
                    'minutes' => $ranges['sessionRanges'][$item->id]->durationMinutes(),
                ];
            })->all();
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

        return $this->refundForm->execute($access, $booking) + [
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
            'sessions' => $items,
            'totalLabel' => $payment ? Rupiah::format($payment->jumlah) : null,
            'methodLabel' => PaymentMethodLabel::for($payment?->metode),
            'paymentLabel' => $payment ? PaymentState::formatLabel($payment->status, customer: true) : null,
            'refundTotal' => $refund instanceof Refund ? Rupiah::format($refund->jumlah) : null,
            'merchantWaUrl' => $merchantWaUrl,
            'storefront' => CustomerBookingRoutes::url('customer.booking.program', $tenant->slug),
            'rescheduleUrl' => $canReschedule && $bookingCode ? route('booking.manage.reschedule.show', ['booking_code' => $bookingCode]) : null,
            'rescheduleDeadline' => $deadline?->locale('id')->translatedFormat('j M Y, H.i'),
            'invoiceUrl' => $invoiceUrl,
            'continuePaymentUrl' => $continuePaymentUrl,
            'payAtBusiness' => $payAtBusiness,
            'mapsUrl' => $address !== '' ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($address) : null,
            'history' => [
                ...$this->history($bookings->flatMap(fn (Booking $row) => $row->logs)->whereInstanceOf(BookingLog::class)->values()->all()),
                ...($booking->status === BookingState::STATUS_PAID ? $this->upcoming($deadline, $ranges['timeRange']->start, $canReschedule, $address) : []),
            ],
            'reviewBooking' => $this->hasFeature->execute($tenant, 'reviews') ? $this->reviewBooking($bookings) : null,
            'calendarUrl' => 'https://calendar.google.com/calendar/render?'.http_build_query([
                'action' => 'TEMPLATE', 'text' => 'Reservasi '.$tenant->namabisnis, 'location' => $address, 'ctz' => 'Asia/Jakarta',
            ]).'&dates='.$ranges['timeRange']->googleCalendarDates(),
            'shareUrl' => 'https://api.whatsapp.com/send?text='.urlencode("Reservasi di {$tenant->namabisnis}\n{$date}\n".$ranges['timeRange']->displayLabel().' WIB'),
        ];
    }

    /** @return list<array{label: string, at: string, state: string, detail: ?string}> what is still to come: the reschedule deadline and the session */
    private function upcoming(?CarbonInterface $deadline, CarbonInterface $start, bool $canReschedule, string $address): array
    {
        $at = fn (CarbonInterface $moment): string => $moment->locale('id')->translatedFormat('j M Y, H.i');

        return array_values(array_filter([
            $canReschedule && $deadline !== null ? ['label' => 'Batas ubah jadwal', 'at' => $at($deadline), 'state' => 'due', 'detail' => null] : null,
            $start->isFuture() ? ['label' => 'Sesi dimulai', 'at' => $at($start), 'state' => 'next', 'detail' => $address !== '' ? $address : null] : null,
        ]));
    }

    /**
     * @param  list<BookingLog>  $logs
     * @return list<array{label: string, at: string, state: string, detail: ?string}>
     */
    private function history(array $logs): array
    {
        $labels = [
            'created' => 'Reservasi dibuat', 'payment_pending' => 'Menunggu pembayaran',
            'payment_success' => 'Pembayaran diterima', 'paid' => 'Pembayaran diterima',
            'payment_failed' => 'Pembayaran gagal', 'cancelled' => 'Reservasi dibatalkan',
            'rescheduled' => 'Jadwal diubah', 'completed' => 'Reservasi selesai', 'no_show' => 'Tidak datang',
        ];

        return collect($logs)->filter(fn (BookingLog $log): bool => isset($labels[$log->event]))
            ->sortBy('created_at')->map(fn (BookingLog $log): array => [
                'label' => $labels[$log->event],
                'at' => Carbon::parse($log->created_at)->locale('id')->translatedFormat('j M Y, H.i'),
                'state' => in_array($log->event, ['payment_failed', 'cancelled', 'no_show'], true) ? 'ended' : 'done',
                'detail' => null,
            ])->unique()->values()->all();
    }
}
