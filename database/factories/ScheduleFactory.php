<?php

namespace Database\Factories;

use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\DateIs;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    protected $model = Schedule::class;

    public function definition(): array
    {
        return [
            'idtenant' => Tenant::factory(),
            'idlayanan' => Service::factory(),
            'tanggal' => now()->addDays(2)->format('Y-m-d'),
            // A service has one slot per start time (BQ-200): 10:00, or the next one that is still free.
            'jam_mulai' => fn (array $slot): string => $this->freeHour($slot),
            'jam_selesai' => fn (array $slot): string => Carbon::parse($slot['jam_mulai'])->addHour()->format('H:i:s'),
            'status' => 'tersedia',
        ];
    }

    /** @param array<string, mixed> $slot */
    private function freeHour(array $slot): string
    {
        $taken = DB::table('schedules')->where('idlayanan', $slot['idlayanan'])
            ->where(DateIs::on('tanggal', Carbon::parse($slot['tanggal'])->toDateString()))->pluck('jam_mulai')->all();
        $order = [...range(10, 23), ...range(0, 9)];
        $hours = [...array_map(fn (int $hour): string => sprintf('%02d:00:00', $hour), $order), ...array_map(fn (int $hour): string => sprintf('%02d:30:00', $hour), $order)];

        return array_values(array_diff($hours, $taken))[0] ?? $hours[0];
    }
}
