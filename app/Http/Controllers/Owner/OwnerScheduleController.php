<?php

declare(strict_types=1);

namespace App\Http\Controllers\Owner;

use App\Actions\Schedule\BulkCreateSchedules;
use App\Actions\Schedule\ChangeSelectedSlots;
use App\Actions\Schedule\DeleteBlockedDate;
use App\Actions\Schedule\DeleteSchedule;
use App\Actions\Schedule\GetClosedDates;
use App\Actions\Schedule\GetPriceWeek;
use App\Actions\Schedule\GetScheduleOverview;
use App\Actions\Schedule\GetSlotMatrix;
use App\Actions\Schedule\GetSlotRunway;
use App\Actions\Schedule\GetSlotWeek;
use App\Actions\Schedule\UpdateScheduleAvailability;
use App\Actions\Schedule\UpdateSlot;
use App\Domain\Booking\BookingRules;
use App\Http\Controllers\Controller;
use App\Http\Requests\Schedule\BulkCreateScheduleRequest;
use App\Http\Requests\Schedule\ChangeSelectedSlotsRequest;
use App\Http\Requests\Schedule\UpdateAvailabilityRequest;
use App\Http\Requests\Schedule\UpdateSlotRequest;
use App\Models\Booking;
use App\Models\OpeningHour;
use App\Models\PeakHourRule;
use App\Models\Service;
use App\Models\SpecialDatePrice;
use App\Models\Tenant;
use App\Support\DateIs;
use App\Support\Rupiah;
use App\Support\ServiceCache;
use App\Support\WeekdayRange;
use App\Traits\ResolvesOwnerTenant;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OwnerScheduleController extends Controller
{
    use ResolvesOwnerTenant;

    /**
     * Halaman manajemen jadwal.
     */
    public function index(Request $request, GetSlotRunway $getSlotRunway, GetScheduleOverview $getScheduleOverview, GetSlotWeek $getSlotWeek, GetSlotMatrix $getSlotMatrix, GetClosedDates $getClosedDates, GetPriceWeek $getPriceWeek): View
    {
        $tenant = $this->resolveTenant() ?? abort(404);
        $tabs = ['hours' => 'Jam buka', 'prices' => 'Harga', 'closed' => 'Libur & tutup', 'slots' => 'Slot'];
        $requestedTab = $request->query('tab');
        $tab = is_string($requestedTab) && isset($tabs[$requestedTab]) ? $requestedTab : 'hours';
        if ($request->session()->has('blocked_date_conflicts')) {
            $tab = 'closed';
        }

        $weekdays = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $runway = $getSlotRunway->execute($tenant);
        $overview = $getScheduleOverview->execute($tenant, $runway);
        $daftarlayanan = Service::where('idtenant', $tenant->id)->orderBy('namalayanan')->get();
        $maxDaysAhead = BookingRules::maximumAdvanceDays($tenant);
        $exampleDate = Carbon::today('Asia/Jakarta')->next(Carbon::SATURDAY);
        $data = compact('exampleDate', 'tenant', 'tabs', 'tab', 'weekdays', 'runway', 'overview', 'daftarlayanan', 'maxDaysAhead');

        if ($tab === 'hours') {
            $data['openingHours'] = $this->openingHours($tenant);
            $data['nextClosed'] = array_slice($getClosedDates->execute($tenant)['upcoming'], 0, 3);
        } elseif ($tab === 'prices') {
            $shown = $daftarlayanan->firstWhere('id', $request->integer('layanan')) ?? $daftarlayanan->firstWhere('is_active', true) ?? $daftarlayanan->first();
            $data['priceWeek'] = $shown ? $getPriceWeek->execute($tenant, $shown) : null;
            $data['weekendLabel'] = GetPriceWeek::weekendLabel($tenant);
            $data['weekendRule'] = GetPriceWeek::weekendRule($tenant);
            $data['peakRules'] = PeakHourRule::where('idtenant', $tenant->id)->with('services')->orderBy('name')->get();
            $data['peakHours'] = GetPriceWeek::peakHours($data['peakRules']);
            $data['specialDates'] = SpecialDatePrice::where('idtenant', $tenant->id)->with('service')->where(DateIs::from('tanggal', Carbon::today('Asia/Jakarta')->toDateString()))->orderBy('tanggal')->get();
            $data['peakRows'] = $data['peakRules']->map(fn (PeakHourRule $rule): array => [
                'rule' => $rule,
                'days' => WeekdayRange::label((array) $rule->days),
                'time' => str_replace(':', '.', substr((string) $rule->starts_at, 0, 5)).'–'.str_replace(':', '.', substr((string) $rule->ends_at, 0, 5)),
                'extra' => '+'.Rupiah::format($rule->extra_amount),
                'services' => $rule->services->isEmpty() ? 'Semua layanan' : ($rule->services->count() === 1 ? (string) $rule->services->value('namalayanan') : $rule->services->count().' layanan'),
                'services_title' => $rule->services->pluck('namalayanan')->join(', '),
            ])->all();
        } elseif ($tab === 'closed') {
            $data['closedDates'] = $getClosedDates->execute($tenant);
            $data['bookedDates'] = $getClosedDates->bookedDates($tenant);
            // Weekly days off come from the opening hours (prototype: "Minggu, setiap minggu").
            $openDays = array_keys($this->openingHours($tenant));
            $data['hoursUnset'] = $openDays === [];
            $data['weeklyClosed'] = $openDays === [] ? [] : array_values(array_diff_key($weekdays, array_flip($openDays)));
            $data['months'] = $getClosedDates->months($data['closedDates']['upcoming'], $data['bookedDates'], $openDays);
        } else {
            // One service has the board of its days; without a choice all services stand side by side.
            $chosen = $daftarlayanan->firstWhere('id', $request->integer('layanan')) ?? ($daftarlayanan->count() === 1 ? $daftarlayanan->first() : null);
            $from = $this->dayFrom($request->query('mulai'));
            $data['chosen'] = $chosen;
            $data['board'] = $chosen ? $getSlotWeek->execute($tenant, $chosen, $from) : null;
            $data['matrix'] = $chosen || $daftarlayanan->isEmpty() ? null
                : $getSlotMatrix->execute($tenant, $daftarlayanan, $runway, $from, $request->integer('halaman', 1));
            $data['openingHours'] = $this->openingHours($tenant);
        }

        return view('owner.schedule', $data);
    }

    /** The first day of the slot board; anything that is not a date shows today. */
    private function dayFrom(mixed $value): ?CarbonImmutable
    {
        return is_string($value) && preg_match('/^20\d{2}-\d{2}-\d{2}$/', $value) === 1 && strtotime($value) !== false
            ? CarbonImmutable::parse($value, 'Asia/Jakarta')->startOfDay() : null;
    }

    /** @return array<int, list<array{opens_at: string, closes_at: string}>> */
    private function openingHours(Tenant $tenant): array
    {
        return OpeningHour::where('idtenant', $tenant->id)->orderBy('opens_at')->get()->groupBy('day_of_week')
            ->map(fn ($intervals) => $intervals->map(fn (OpeningHour $interval): array => [
                'opens_at' => substr((string) $interval->opens_at, 0, 5),
                'closes_at' => substr((string) $interval->closes_at, 0, 5),
            ])->values()->all())->all();
    }

    /**
     * Simpan bulk slots jadwal.
     */
    public function bulkStore(BulkCreateScheduleRequest $request, BulkCreateSchedules $bulkCreateSchedules): RedirectResponse
    {
        $tenant = $this->resolveTenant();
        if (! $tenant) {
            abort(404, 'Tenant tidak ditemukan.');
        }

        $result = $bulkCreateSchedules->execute($tenant, $request->validated());

        $destination = $request->query('tab') === 'slots' ? route('owner.schedule', ['tab' => 'slots']) : '/owner/schedule';
        if (! $result['success']) {
            return redirect($destination)->withInput()->withErrors([
                $result['error_field'] ?? 'idlayanan' => $result['error'],
            ]);
        }

        if ($request->query('tab') === 'slots') {
            // Back to the service and the seven days that were just opened.
            $first = Carbon::parse($request->validated('jenisslot') === 'harian' ? $request->validated('tanggal') : $request->validated('tanggalmulai'), 'Asia/Jakarta');
            $destination = route('owner.schedule', ['tab' => 'slots', 'layanan' => $request->validated('idlayanan'), 'mulai' => $first->toDateString()]);
        }

        return redirect($destination)->with(
            'sukses',
            $result['created_count'].' slot dibuka untuk '.$result['days_count'].' hari.'
        );
    }

    public function updateSlot(UpdateSlotRequest $request, int $slot, UpdateSlot $updateSlot): RedirectResponse|JsonResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404);
        $price = $request->validated('harga_override');
        $updateSlot->execute($tenant, $slot, (string) $request->validated('operation'), $price === null ? null : (int) $price);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Slot diperbarui.']);
        }

        return back()->with('sukses', 'Slot diperbarui.');
    }

    public function changeSelectedSlots(ChangeSelectedSlotsRequest $request, ChangeSelectedSlots $change): RedirectResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404);
        $change->execute($tenant, $request->validated('slot_ids'), (string) $request->validated('operation'));

        return back()->with('sukses', 'Slot yang dipilih diperbarui.');
    }

    /**
     * Hapus slot jadwal.
     */
    public function destroy(Request $request, $id, DeleteSchedule $deleteSchedule): RedirectResponse
    {
        $tenant = $this->resolveTenant();
        if (! $tenant) {
            abort(404, 'Tenant tidak ditemukan.');
        }

        $result = $deleteSchedule->execute($tenant, $id);

        $destination = match ($request->input('return_to')) {
            'calendar' => '/owner/calendar',
            'slots' => route('owner.schedule', ['tab' => 'slots']),
            default => '/owner/schedule',
        };

        if (! $result['success']) {
            if (($result['code'] ?? 403) === 422) {
                return redirect($destination)->withErrors(['slot' => $result['error'] ?? 'Tidak dapat menghapus slot.']);
            }

            abort($result['code'] ?? 403, $result['error'] ?? 'Tidak dapat menghapus slot.');
        }

        return redirect($destination)->with('sukses', 'Slot dihapus.');
    }

    /**
     * Perbarui harga default layanan.
     */
    public function updateDefaultPricing(Request $request): RedirectResponse
    {
        $tenant = $this->resolveTenant();
        if (! $tenant) {
            abort(404, 'Tenant tidak ditemukan.');
        }

        $data = $request->validate([
            'idlayanan' => [
                'required',
                'integer',
                Rule::exists('services', 'id')->where('idtenant', $tenant->id),
            ],
            'harga' => 'required|numeric|min:0|max:100000000',
        ]);

        Service::where('idtenant', $tenant->id)->findOrFail($data['idlayanan'])
            ->update(['harga' => $data['harga']]);

        ServiceCache::forget((int) $tenant->id, (int) $data['idlayanan']);

        return redirect('/owner/schedule')->with('sukses', 'Harga default diperbarui.');
    }

    /**
     * Perbarui pengaturan ketersediaan dan tanggal blokir.
     */
    public function updateAvailability(
        UpdateAvailabilityRequest $request,
        UpdateScheduleAvailability $updateScheduleAvailability
    ): RedirectResponse {
        $tenant = $this->resolveTenant();
        if (! $tenant) {
            abort(404, 'Tenant tidak ditemukan.');
        }

        $result = $updateScheduleAvailability->execute($tenant, $request->validated());
        $tab = $request->query('tab');
        // Back to the service whose prices were on screen.
        $shown = array_filter(['layanan' => $tab === 'prices' ? $request->integer('layanan') : 0]);
        $destination = in_array($tab, ['prices', 'closed'], true) ? route('owner.schedule', ['tab' => $tab] + $shown) : '/owner/schedule';

        if (! $result['success']) {
            return redirect($destination)
                ->withErrors(['tanggal_block' => $result['error']])
                ->withInput()
                ->with('blocked_date_conflicts', [
                    'tanggal' => $result['blocked_date_value'],
                    'bookings' => $result['conflicting_bookings']->map(fn (Booking $booking): array => [
                        'booking_code' => (string) $booking->booking_code,
                        'namapelanggan' => (string) $booking->namapelanggan,
                        'jam' => substr((string) $booking->jam, 0, 5),
                        'layanan' => $booking->layanan instanceof Service ? $booking->layanan->namalayanan : '-',
                    ])->values()->all(),
                ]);
        }

        return redirect($destination)->with('sukses', $tab === 'closed' ? 'Tanggal ditutup.' : 'Pengaturan jadwal disimpan.');
    }

    /**
     * Hapus tanggal blokir.
     */
    public function deleteBlockedDate(Request $request, $blockedDate, DeleteBlockedDate $deleteBlockedDate): RedirectResponse
    {
        $tenant = $this->resolveTenant();
        if (! $tenant) {
            abort(404, 'Tenant tidak ditemukan.');
        }

        $result = $deleteBlockedDate->execute($tenant, $blockedDate);

        if (! $result['success']) {
            abort($result['code'] ?? 404, $result['error'] ?? 'Tanggal blokir tidak ditemukan.');
        }

        $destination = $request->query('tab') === 'closed' ? route('owner.schedule', ['tab' => 'closed']) : '/owner/schedule';

        return redirect($destination)->with('sukses', 'Tanggal dibuka kembali.');
    }
}
