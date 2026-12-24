<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Actions\Service\GetServiceTabCounts;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Booking\StaffRoster;
use App\Domain\Modules\ModuleRelease;
use App\Domain\Subscription\EntitlementRules;
use App\Models\Asset;
use App\Models\OpeningHour;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Subscription;
use App\Models\Tenant;
use Carbon\Carbon;

/** Prepares Layanan → Staf (owner-portal.md §8.6): the people customers can book, in the owner's order. */
final class GetStaffPage
{
    private const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public function __construct(private GetServiceTabCounts $tabCounts, private GetStaffLoad $staffLoad) {}

    /** @return array<string, mixed> */
    public function execute(Tenant $tenant): array
    {
        $tenantId = (int) $tenant->id;
        $today = Carbon::today('Asia/Jakarta');
        $openDays = OpeningHour::where('idtenant', $tenantId)->distinct()->pluck('day_of_week')->map(fn ($day): int => (int) $day)->all();
        $staff = Staff::where('idtenant', $tenantId)->with('services:id,namalayanan')->withCount(['bookings', 'bookings as coming_count' => fn ($query) => $query
            ->whereIn('status', [BookingState::STATUS_PAID, BookingState::STATUS_PENDING])
            ->whereBetween('tanggalbooking', [$today->toDateString(), $today->copy()->addDays(6)->endOfDay()->toDateTimeString()])])
            ->orderBy('position')->orderBy('id')->get();
        $bookable = array_map(fn (Staff $member): int => (int) $member->id, StaffRoster::bookable($tenantId));
        $active = $staff->where('is_active', true)->count();
        $load = $this->staffLoad->execute($tenantId, $staff);
        $services = Service::where('idtenant', $tenantId)->orderBy('namalayanan')->get();
        $assets = Asset::where('idtenant', $tenantId)->latest('id')->get()->keyBy('file_path');

        return [
            'staff' => $staff->map(function (Staff $member) use ($assets, $bookable, $load, $openDays): array {
                $image = $assets->get((string) $member->image_path);

                return [
                    'id' => (int) $member->id,
                    'name' => $member->name,
                    'image_url' => $image?->url,
                    'image_asset_id' => $image?->id,
                    'is_active' => $member->is_active,
                    'bookable' => in_array((int) $member->id, $bookable, true),
                    'deletable' => (int) $member->getAttribute('bookings_count') === 0,
                    'service_ids' => array_map('intval', array_values($member->services->modelKeys())),
                    'service_names' => $member->services->pluck('namalayanan')->all(),
                    'working_hours' => $member->working_hours,
                    'work_days' => $member->working_hours === null ? $openDays : array_map(intval(...), array_keys($member->working_hours)),
                    'coming' => (int) $member->getAttribute('coming_count'),
                    'load' => $load['load'][(int) $member->id] ?? null,
                    'hours_label' => $this->hoursLabel($member->working_hours),
                ];
            })->values()->all(),
            'usage' => ['active' => $active, 'bookable' => count($bookable)]
                + EntitlementRules::canActivateStaff(Subscription::with('plan')->where('idtenant', $tenantId)->latest('id')->first(), $active),
            'notices' => $this->notices($services->all(), $staff->all(), $bookable),
            'closed' => $load['closed'],
            'days' => self::DAYS,
            'services' => $services->map(fn (Service $service): array => ['id' => (int) $service->id, 'name' => $service->namalayanan, 'picture' => $service->picture_url])->all(),
            'images' => $assets->map(fn (Asset $asset): array => ['id' => (int) $asset->id, 'url' => $asset->url, 'alt' => (string) $asset->title])->values()->all(),
            'galleryUrl' => ModuleRelease::state('booking-page') === 'released' ? route('owner.booking-page', ['section' => 'galeri']) : null,
            'tabCounts' => $this->tabCounts->execute($tenant),
        ];
    }

    /**
     * Services customers cannot book because nobody can serve them, and services whose capacity leaves staff idle.
     *
     * @param  array<int, Service>  $services
     * @param  array<int, Staff>  $staff
     * @param  list<int>  $bookable
     * @return array{unserved: list<string>, capacity: list<string>}
     */
    private function notices(array $services, array $staff, array $bookable): array
    {
        $notices = ['unserved' => [], 'capacity' => []];
        foreach ($services as $service) {
            $linked = array_filter($staff, fn (Staff $member): bool => $member->services->contains('id', $service->id));
            $usable = count(array_filter($linked, fn (Staff $member): bool => in_array((int) $member->id, $bookable, true)));
            if (! $service->is_active || $linked === []) {
                continue;
            }
            if ($usable === 0) {
                $notices['unserved'][] = $service->namalayanan;
            } elseif (BookingRules::capacityFrom($service->kapasitas) < $usable) {
                $notices['capacity'][] = $service->namalayanan;
            }
        }

        return $notices;
    }

    /** @param array<int|string, array{start: string, end: string}>|null $hours */
    private function hoursLabel(?array $hours): string
    {
        if ($hours === null) {
            return 'Ikuti jam buka';
        }
        ksort($hours);

        return implode(', ', array_map(fn (int|string $day): string => mb_substr(self::DAYS[(int) $day] ?? '', 0, 3)
            .' '.str_replace(':', '.', $hours[$day]['start'].'–'.$hours[$day]['end']), array_keys($hours)));
    }
}
