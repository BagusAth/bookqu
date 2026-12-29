<?php

namespace App\Actions\Customer;

use App\Actions\Booking\GetBookingTimeRanges;
use App\Actions\Booking\GetCancellationReason;
use App\Domain\Booking\BookingPricing;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundRequest;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\CustomerBookingRoutes;
use App\Support\Rupiah;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Collection;
use LogicException;

final class GetCustomerEmailData
{
    public function __construct(
        private GetBookingTimeRanges $ranges,
        private GetCustomerTicket $ticket,
        private GetCancellationReason $cancellationReason,
    ) {}

    /**
     * @param  iterable<Booking>  $bookings  Reservation records resolved by the mail delivery action.
     * @return array<string, mixed>
     */
    public function execute(iterable $bookings, ?string $manageUrl = null, ?Payment $groupPayment = null): array
    {
        $bookings = new Collection(collect($bookings)->values()->all());
        $booking = $bookings->firstOrFail();
        if ($bookings->contains(fn (Booking $row): bool => (int) $row->idtenant !== (int) $booking->idtenant)
            || ($groupPayment !== null && (int) $groupPayment->idtenant !== (int) $booking->idtenant)) {
            throw new LogicException('Customer email must belong to a single business.');
        }

        // Mail renders on the queue without a request tenant; every row above belongs to this one business.
        return app(TenantContext::class)->run((int) $booking->idtenant, fn (): array => $this->build($bookings, $booking, $manageUrl, $groupPayment));
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<string, mixed>
     */
    private function build(Collection $bookings, Booking $booking, ?string $manageUrl, ?Payment $groupPayment): array
    {
        $bookings->loadMissing(['tenant', 'layanan', 'staff', 'payment', 'refund', 'schedule']);
        $tenant = $booking->tenant;
        if (! $tenant instanceof Tenant) {
            throw new LogicException('Customer email requires its business.');
        }

        $ranges = $this->ranges->execute($bookings);
        $sorted = $bookings->sortBy(fn (Booking $row) => $ranges['sessionRanges'][$row->id]->start)->values();
        $sameDay = $sorted->map(fn (Booking $row): string => $ranges['sessionRanges'][$row->id]->start->toDateString())->unique()->count() === 1;
        $sessions = $bookings->count() === 1 ? [] : $sorted->mapWithKeys(function (Booking $row, int $index) use ($ranges, $sameDay): array {
            $range = $ranges['sessionRanges'][$row->id];

            return [($index + 1).'. '.($row->layanan instanceof Service ? $row->layanan->namalayanan : 'Layanan') => ($sameDay ? '' : $range->start->locale('id')->translatedFormat('D, j M Y').', ').$range->displayLabel().' WIB'];
        })->all();
        $previous = null;
        if ($bookings->every(fn (Booking $row): bool => $row->rescheduled_from_date && $row->rescheduled_from_time)) {
            $range = $this->ranges->execute($bookings->map(fn (Booking $row): Booking => (clone $row)->forceFill([
                'tanggalbooking' => $row->rescheduled_from_date,
                'jam' => $row->rescheduled_from_time,
                'idschedule' => $row->rescheduled_from_schedule,
            ])))['timeRange'];
            $previous = $range->start->locale('id')->translatedFormat('D, j M Y').' · '.$range->displayLabel().' WIB';
        }
        $refund = $booking->idpayment === null ? $booking->refund : Refund::where('payment_id', $booking->idpayment)->first();
        $request = $booking->idpayment === null ? null : RefundRequest::where('idpayment', $booking->idpayment)->latest('id')->first();
        $address = trim((string) $tenant->alamat);
        $payment = $booking->payment;
        $schedule = $booking->schedule;
        $service = $booking->layanan;
        $amount = $groupPayment->jumlah
            ?? ($payment instanceof Payment && ! $booking->isMultiSlot() ? $payment->jumlah : null)
            ?? BookingPricing::frozenSlotAmount($payment instanceof Payment ? $payment : null, (int) $booking->idschedule)
            ?? ($schedule instanceof Schedule ? $schedule->harga_override : null)
            ?? ($service instanceof Service ? $service->harga : 0);

        $reference = $groupPayment->order_id ?? $booking->booking_code;
        $deadline = $booking->status === BookingState::STATUS_PAID && $booking->canBeRescheduled()
            ? BookingRules::rescheduleDeadline($booking, $bookings->count() > 1 || $booking->isMultiSlot() ? null : $ranges['timeRange']) : null;
        $email = trim((string) $tenant->business_email);
        $photo = $service instanceof Service ? $service->cover_image_url : null;

        return [
            'tenant' => $tenant,
            'customerName' => (string) $booking->namapelanggan,
            'reference' => (string) $reference,
            'referenceLabel' => $groupPayment ? 'Nomor pesanan' : 'Kode',
            'ticket' => $this->ticket->execute($bookings, $ranges),
            'sameDay' => $sameDay,
            'sessions' => $sessions,
            'staff' => $booking->staffName(),
            'previousSession' => $previous,
            'address' => $address,
            'mapUrl' => $address !== '' ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($address) : null,
            'askUrl' => GetCustomerPanel::whatsAppUrl((string) $tenant->nomorhp, "Halo {$tenant->namabisnis}, saya ingin bertanya mengenai reservasi saya ({$reference}).")
                ?? ($email !== '' ? 'mailto:'.$email : null),
            'isFree' => (float) $amount <= 0,
            'totalLabel' => (float) $amount <= 0 ? 'Gratis' : Rupiah::format($amount),
            'refund' => $refund instanceof Refund ? $refund : null,
            'refundLabel' => $refund instanceof Refund ? Rupiah::format($refund->jumlah) : null,
            'refundRequest' => $request,
            'account' => $request === null ? null : $request->bank_nama.' '.$request->maskedAccount(),
            'cancellationReason' => $booking->status === BookingState::STATUS_CANCELLED ? $this->cancellationReason->execute($booking) : null,
            'rescheduleDeadline' => $deadline?->locale('id')->translatedFormat('j M, H.i'),
            'photoUrl' => $photo,
            'manageUrl' => $manageUrl,
            'storefrontUrl' => $tenant->slug ? CustomerBookingRoutes::canonical('customer.booking.program', ['slug_usaha' => $tenant->slug]) : null,
        ];
    }
}
