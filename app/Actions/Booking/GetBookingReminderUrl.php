<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Customer\GetCustomerPanel;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Booking\BookingTimeRange;
use App\Domain\Payment\PaymentRules;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Tenant;

/**
 * "Kirim pengingat" (FR-SUB-017): a WhatsApp link with a prepared message about an upcoming booking. It opens the
 * WhatsApp of whoever presses it and sends nothing by itself. The message never holds a link or a token.
 */
final class GetBookingReminderUrl
{
    /**
     * @param  list<BookingTimeRange>  $sessions  every session of the booking group, in time order
     */
    public function execute(Tenant $tenant, Booking $booking, ?Payment $payment, array $sessions): ?string
    {
        if ($sessions === [] || ! $sessions[0]->start->isFuture()) {
            return null;
        }

        $waiting = $booking->status === BookingState::STATUS_PENDING;
        if (! $waiting && $booking->status !== BookingState::STATUS_PAID) {
            return null;
        }
        // An online payment whose time is up ends in a cancelled booking; there is nothing to remind of.
        if ($waiting && ($payment === null || (! PaymentRules::canSettleAtBusiness($payment)
            && BookingRules::onlinePaymentHoldEnd($booking, $payment) === null))) {
            return null;
        }

        $service = $booking->layanan;
        $times = collect($sessions)
            ->groupBy(fn (BookingTimeRange $session): string => $session->start->locale('id')->translatedFormat('l, j F Y'))
            ->map(fn ($day, string $date): string => 'Tanggal: '.$date."\nJam: "
                .$day->map(fn (BookingTimeRange $session): string => $session->displayLabel())->unique()->implode(', ').' WIB')
            ->implode("\n");

        return GetCustomerPanel::whatsAppUrl((string) $booking->nomorhp, implode("\n", array_filter([
            'Halo '.$booking->namapelanggan.', kami dari '.$tenant->namabisnis.' mengingatkan booking Anda.',
            $service instanceof Service ? 'Layanan: '.$service->namalayanan : null,
            $times,
            filled($tenant->alamat) ? 'Lokasi: '.$tenant->alamat : null,
            $waiting ? 'Booking ini masih menunggu pembayaran Anda.' : 'Sampai jumpa.',
        ])));
    }
}
