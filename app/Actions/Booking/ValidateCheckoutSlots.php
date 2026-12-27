<?php

namespace App\Actions\Booking;

use App\Domain\Booking\BookingRules;
use App\Domain\Booking\CheckoutLimits;
use App\Domain\Booking\StaffRoster;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\DateIs;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ValidateCheckoutSlots
{
    /**
     * @param  list<string>  $jamArray
     * @param  list<int|string>  $scheduleIdArray
     * @return array{ids: list<int>, times: list<string>}
     */
    public function execute(Tenant $tenant, Service $service, string $selectedDate, array $jamArray, array $scheduleIdArray, int $participants = 1, ?int $staffId = null): array
    {
        if (count($scheduleIdArray) > CheckoutLimits::MAX_SESSIONS) {
            throw ValidationException::withMessages(['jam' => CheckoutLimits::tooManySessions()]);
        }

        $selectedDate = Carbon::parse($selectedDate)->toDateString();
        $wib = 'Asia/Jakarta';
        $nowWib = Carbon::now($wib);

        $validatedSchedules = [];
        $occupied = $tenant->booking_buffer_minutes > 0
            ? BookingRules::occupiedRanges($tenant, $service->id, $selectedDate, $selectedDate) : [];

        foreach ($jamArray as $index => $jamValue) {
            $scheduleId = (int) $scheduleIdArray[$index];

            $schedule = DB::transaction(function () use ($tenant, $service, $scheduleId, $selectedDate, $participants) {
                $row = DB::table('schedules')
                    ->where('id', $scheduleId)
                    ->where('idtenant', $tenant->id)
                    ->where('idlayanan', $service->id)
                    ->where(DateIs::on('tanggal', $selectedDate))
                    ->where('status', 'tersedia')
                    ->lockForUpdate()
                    ->first();

                if (! $row) {
                    return null;
                }

                $isBooked = ! BookingRules::hasRoomFor((int) $scheduleId, $participants)
                    || BookingRules::unitConflict($row);

                return $isBooked ? null : $row;
            });

            if (! $schedule) {
                throw ValidationException::withMessages(['jam' => "Jam {$jamValue} sudah tidak tersedia. Silakan pilih jam lain."]);
            }

            $slotDateTime = Carbon::parse($selectedDate.' '.$schedule->jam_mulai, $wib);
            $resolvedTime = $slotDateTime->format('H:i');

            if ($jamValue !== $resolvedTime) {
                throw ValidationException::withMessages(['jam' => "Jam {$jamValue} tidak sesuai dengan jadwal."]);
            }

            if ($slotDateTime->lessThanOrEqualTo($nowWib)) {
                throw ValidationException::withMessages(['jam' => "Waktu {$jamValue} sudah terlewat (WIB). Silakan pilih jam lain."]);
            }

            if (BookingRules::hasSlotPolicy($tenant)
                && ! BookingRules::slotAllowedByPolicy($tenant, $selectedDate, $schedule->jam_mulai, $schedule->jam_selesai, $nowWib, $occupied, (int) $schedule->id)) {
                throw ValidationException::withMessages(['jam' => 'Jadwal tidak memenuhi kebijakan pemesanan bisnis.']);
            }
            $validatedSchedules[] = $schedule;
        }

        $staff = StaffRoster::forService((int) $tenant->id, (int) $service->id, $selectedDate, $selectedDate, staffId: $staffId);
        if ($staff->required && $staff->pick($validatedSchedules) === null) {
            throw ValidationException::withMessages(['jam' => count($validatedSchedules) > 1
                ? 'Tidak ada staf yang bisa melayani semua sesi itu. Kurangi sesi atau pilih waktu lain.'
                : 'Staf pada jam itu sudah terisi. Silakan pilih jam lain.']);
        }

        // Contiguous sequence check from the stored slot boundaries.
        usort($validatedSchedules, fn ($a, $b) => strcmp($a->jam_mulai, $b->jam_mulai));
        if (! BookingRules::validateContiguousSlots($validatedSchedules)) {
            throw ValidationException::withMessages(['jam' => 'Slot harus berurutan tanpa jeda.']);
        }

        $validatedScheduleIds = array_map(fn ($s) => $s->id, $validatedSchedules);
        $validatedTimes = array_map(fn ($s) => Carbon::parse($selectedDate.' '.$s->jam_mulai, $wib)->format('H:i'), $validatedSchedules);

        return ['ids' => $validatedScheduleIds, 'times' => $validatedTimes];
    }
}
