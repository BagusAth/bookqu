<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Domain\Booking\BookingRules;
use App\Models\Booking;
use App\Models\Tenant;
use App\Support\DateIs;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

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
            ->map(function (Model $blocked): array {
                $date = CarbonImmutable::parse($blocked->getAttribute('tanggal'))->locale('id');

                return [
                    'id' => (int) $blocked->getKey(),
                    'date' => $date->toDateString(),
                    'day' => $date->format('j'),
                    'month' => $date->translatedFormat('M'),
                    'weekday' => $date->translatedFormat('l'),
                    'full' => $date->translatedFormat('l, j F Y'),
                    'reason' => (string) $blocked->getAttribute('alasan'),
                ];
            })->partition(fn (array $row): bool => $row['date'] >= $today);

        return ['upcoming' => $upcoming->values()->all(), 'past' => $past->reverse()->values()->all()];
    }

    /**
     * This month and the two after it, each day with what the owner has to know before closing it.
     *
     * @param  list<array<string, mixed>>  $upcoming  closed dates ahead, from execute()
     * @param  array<string, int>  $booked  from bookedDates()
     * @param  list<int>  $openDays  ISO weekdays with opening hours; empty while none are filled in
     * @return list<array{label: string, offset: int, days: list<array{date: string, number: int, full: string, state: string, today: bool, weekOver: bool, booked: int, reason: string}>}>
     */
    public function months(array $upcoming, array $booked, array $openDays): array
    {
        $today = CarbonImmutable::today('Asia/Jakarta')->locale('id');
        $closed = array_column($upcoming, null, 'date');

        return array_map(function (int $ahead) use ($today, $closed, $booked, $openDays): array {
            $month = $today->startOfMonth()->addMonths($ahead);
            $days = array_map(function (int $number) use ($month, $today, $closed, $booked, $openDays): array {
                $day = $month->setDay($number);
                $date = $day->toDateString();

                return [
                    'date' => $date,
                    'number' => $number,
                    'full' => $day->translatedFormat('l, j F Y'),
                    'state' => match (true) {
                        $day->lt($today) => 'past',
                        isset($closed[$date]) => 'closed',
                        $openDays !== [] && ! in_array($day->dayOfWeekIso, $openDays, true) => 'off',
                        default => 'open',
                    },
                    'today' => $day->equalTo($today),
                    // A week that is over takes no room on a phone.
                    'weekOver' => $day->endOfWeek()->lt($today),
                    'booked' => $booked[$date] ?? 0,
                    'reason' => (string) ($closed[$date]['reason'] ?? ''),
                ];
            }, range(1, $month->daysInMonth));

            return ['label' => $month->translatedFormat('F Y'), 'offset' => $month->dayOfWeekIso - 1, 'days' => $days];
        }, [0, 1, 2]);
    }

    /** @return array<string, int> date => bookings that still hold their slot (INV-BOOK-03) */
    public function bookedDates(Tenant $tenant): array
    {
        return Booking::query()->where('bookings.idtenant', $tenant->id)
            ->where(DateIs::from('bookings.tanggalbooking', CarbonImmutable::today('Asia/Jakarta')->toDateString()))
            ->where(fn ($query) => BookingRules::applyOccupiesSlotCondition($query, 'bookings.'))
            ->pluck('bookings.tanggalbooking')
            ->countBy(fn ($date): string => CarbonImmutable::parse($date)->toDateString())->all();
    }
}
