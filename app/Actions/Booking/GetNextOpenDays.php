<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Schedule\GetAvailableSchedules;
use App\Models\Tenant;
use Carbon\CarbonImmutable;

/**
 * The first free session of each service on the booking page ("Hari ini 14.00", "Besok 09.00", "Kamis 10.00", "12 Jan 09.00").
 * A hint for choosing a service: the time step decides what can be booked.
 */
final class GetNextOpenDays
{
    public function __construct(private GetAvailableSchedules $availability) {}

    /**
     * @param  list<int>  $serviceIds
     * @return array<int, ?string> keyed by service id; null when no day has a free session
     */
    public function execute(Tenant $tenant, array $serviceIds): array
    {
        $today = CarbonImmutable::today('Asia/Jakarta')->locale('id');
        $labels = [];
        foreach ($this->availability->getDateAvailabilityByService($tenant, $serviceIds) as $serviceId => $days) {
            $labels[$serviceId] = null;
            foreach ($days as $day) {
                if ($day['available_slots'] > 0) {
                    $date = CarbonImmutable::parse($day['date'], 'Asia/Jakarta')->locale('id');
                    $distance = (int) $today->diffInDays($date);
                    $labels[$serviceId] = match (true) {
                        $distance === 0 => 'Hari ini',
                        $distance === 1 => 'Besok',
                        $distance < 7 => $date->translatedFormat('l'),
                        default => $date->translatedFormat('j M'),
                    }.($day['first_open'] === null ? '' : ' '.str_replace(':', '.', $day['first_open']));
                    break;
                }
            }
        }

        return $labels;
    }
}
