<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Domain\Booking\BookingRules;
use App\Models\Booking;
use App\Models\OwnerBlockedDate;
use App\Models\Tenant;
use Carbon\CarbonImmutable;

/**
 * Libur & tutup tab of Jam Buka & Harga (owner-portal §8.8): closed dates ahead, closed dates that have passed,
 * and how many bookings each coming date still has, so the form can warn before it is sent (AC-JBH-03).
 */
class GetClosedDates
{
    /** @return array{upcoming: list<array<string, mixed>>, past: list<array<string, mixed>>} */
    public function execute(Tenant $tenant): array
    {
        $today = CarbonImmutable::today('Asia/Jakarta')->toDateString();
        [$upcoming, $past] = $tenant->blockedDates()->orderBy('tanggal')->get()
            ->map(function (OwnerBlockedDate $blocked): array {
                $date = CarbonImmutable::parse($blocked->tanggal)->locale('id');

                return [
                    'id' => (int) $blocked->id,
                    'date' => $date->toDateString(),
                    'day' => $date->format('j'),
                    'month' => $date->translatedFormat('M'),
                    'weekday' => $date->translatedFormat('l'),
                    'full' => $date->translatedFormat('l, j F Y'),
                    'reason' => (string) $blocked->alasan,
                ];
            })->partition(fn (array $row): bool => $row['date'] >= $today);

        return ['upcoming' => $upcoming->values()->all(), 'past' => $past->reverse()->values()->all()];
    }

    /** @return array<string, int> date => bookings that still hold their slot (INV-BOOK-03) */
    public function bookedDates(Tenant $tenant): array
    {
        return Booking::query()->where('bookings.idtenant', $tenant->id)
            ->whereDate('bookings.tanggalbooking', '>=', CarbonImmutable::today('Asia/Jakarta')->toDateString())
            ->where(fn ($query) => BookingRules::applyOccupiesSlotCondition($query, 'bookings.'))
            ->pluck('bookings.tanggalbooking')
            ->countBy(fn ($date): string => CarbonImmutable::parse($date)->toDateString())->all();
    }
}
