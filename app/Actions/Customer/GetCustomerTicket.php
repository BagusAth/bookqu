<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Domain\Booking\BookingTimeRange;
use App\Models\Booking;
use App\Models\Service;

/** What the reservation ticket shows on the payment, paid and management pages (BQ-216). */
final class GetCustomerTicket
{
    /**
     * @param  iterable<Booking>  $bookings  bookings the caller has already authorized
     * @param  array{timeRange: BookingTimeRange, sessionRanges: array<int, BookingTimeRange>}  $ranges
     * @return array{service: string, serviceId: ?int, picture: ?string, date: string, year: string, fullDate: string, time: string, start: string, end: ?string, details: list<string>, sessions: list<array{service: string, time: string}>}
     */
    public function execute(iterable $bookings, array $ranges): array
    {
        $bookings = collect($bookings)->sortBy(fn (Booking $row) => $ranges['sessionRanges'][$row->id]->start)->values();
        $booking = $bookings->firstOrFail();
        $range = $ranges['timeRange'];
        $start = $range->start->locale('id');
        $service = $booking->layanan;
        $minutes = $range->durationMinutes();
        $people = max(1, (int) $booking->peserta);

        return [
            'service' => $service instanceof Service ? (string) $service->namalayanan : 'Reservasi',
            'serviceId' => $service instanceof Service ? (int) $service->id : null,
            'picture' => $service instanceof Service ? $service->picture_url : null,
            'date' => $start->translatedFormat('D, j M'),
            'year' => $start->format('Y'),
            'fullDate' => $start->translatedFormat('l, j M Y'),
            'time' => $range->displayLabel(),
            'start' => str_replace(':', '.', $range->startTime()),
            'end' => $range->end === null ? null : str_replace(':', '.', (string) $range->endTime()),
            'details' => array_values(array_filter([
                $bookings->count() > 1 ? $bookings->count().' sesi' : null,
                $minutes === null ? null : $minutes.' menit',
                $people > 1 ? $people.' peserta' : null,
                $booking->staffName() === null ? null : 'Staf: '.$booking->staffName(),
            ])),
            'sessions' => $bookings->map(fn (Booking $row): array => [
                'service' => $row->layanan instanceof Service ? (string) $row->layanan->namalayanan : 'Layanan',
                'time' => $ranges['sessionRanges'][$row->id]->displayLabel(),
            ])->all(),
        ];
    }
}
