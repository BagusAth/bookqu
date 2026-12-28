<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Domain\Modules\ModuleRelease;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Subscription\PlanCapability;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\ReportPeriod;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The figures of Laporan (BQ-147, owner-portal.md §8.13, FR-ANALYTICS-007) for one period.
 *
 * Definitions, shared by every tab and the exports so a period shows the same figures everywhere
 * (AC-LAP-04):
 * - **Booking:** a booking row by its service date (`tanggalbooking`); the slots of one checkout share
 *   one payment and count as one booking (AC-LAP-02).
 * - **Revenue:** successful booking payments created in the period minus the refunds recorded in the
 *   period on successful booking payments (AC-LAP-01). A refund of money paid twice (`double-payment`)
 *   returns money that was never revenue and is left out. Net revenue also leaves out the fees kept from
 *   each payment, on the day of the payment, plus what BookQu gave back with a refund (D-040). Walk-in means a payment recorded by the
 *   business (`provider = manual`); every other provider is online.
 * - **Customer:** the one customer identity (`customers`, ADR-0026); new means the first booking was made in
 *   the period, returning means an earlier booking exists.
 * - **Occupancy:** seats held over total slot capacity (`BookingRules`).
 */
class GetReport
{
    public const TABS = [
        'ringkasan' => 'Ringkasan',
        'pendapatan' => 'Pendapatan',
        'okupansi' => 'Jam ramai',
        'layanan' => 'Layanan',
        'pelanggan' => 'Pelanggan',
        'staf' => 'Staf',
    ];

    public const DAYS = GetReportOccupancy::DAYS;

    public function __construct(
        private readonly GetReportRevenue $revenue,
        private readonly GetReportBookings $bookings,
        private readonly GetReportOccupancy $occupancy,
        private readonly GetReportCustomers $customers,
        private readonly CompareReportPeriods $comparison,
        private readonly GetReportStaff $staff,
    ) {}

    /**
     * @return array{
     *     tab: string,
     *     tabs: array<string, string>,
     *     period: array{key: string, label: string, from: string, to: string, query: array<string, string>},
     *     locked: bool,
     *     conclusion: ?string,
     *     neverBooked: bool,
     *     pictures: array<string, string|null>,
     *     comparison: array<string, mixed>,
     *     summary: ?array<string, mixed>,
     *     revenue: ?array<string, mixed>,
     *     occupancy: ?array<string, mixed>,
     *     services: ?list<array{name: string, bookings: int, revenue: float}>,
     *     customers: ?array<string, mixed>,
     *     staff: ?list<array<string, mixed>>,
     *     staffLocked: bool,
     *     unpaidCount?: int
     * }
     */
    public function execute(Tenant $tenant, ReportPeriod $period, ?string $tab): array
    {
        $tab = $tab !== null && array_key_exists($tab, self::TABS) ? $tab : 'ringkasan';
        $subscription = self::subscription($tenant);
        $locked = ! EntitlementRules::canAccessFeature($subscription, PlanCapability::FEATURE_ANALYTICS)['allowed'];

        $report = [
            'tab' => $tab,
            'tabs' => self::TABS,
            'period' => [
                'key' => $period->key,
                'label' => $period->label(),
                'from' => $period->start->format('Y-m-d'),
                'to' => $period->end->format('Y-m-d'),
                'query' => $period->query(),
            ],
            'locked' => $locked,
            'conclusion' => null,
            'neverBooked' => false,
            'pictures' => [],
            'comparison' => [],
            'summary' => null,
            'revenue' => null,
            'occupancy' => null,
            'services' => null,
            'customers' => null,
            'staff' => null,
            'staffLocked' => ! EntitlementRules::canAccessFeature($subscription, 'staff-reports')['allowed'],
        ];

        // The figures per person need Premium (D-032 point 6); without it none is read.
        // AC-LAP-03: below Medium the page is a preview; no figure of the business is read.
        if ($locked || ($tab === 'staf' && $report['staffLocked'])) {
            return $report;
        }

        $tenantId = (int) $tenant->id;
        $services = Service::where('idtenant', $tenantId)->get(['id', 'namalayanan', 'image_url']);
        $names = $services->mapWithKeys(fn (Service $service): array => [(int) $service->id => (string) $service->namalayanan])->all();
        $report['pictures'] = $services->pluck('picture_url', 'namalayanan')->all();
        $bookingsPerService = $this->bookings->perService($tenantId, $period, $names);
        $revenue = $this->revenue->execute($tenantId, $period, $names);
        $customers = $this->customers->execute($tenantId, $period);

        $showUnits = ModuleRelease::state('units') === 'released'
            && EntitlementRules::canAccessFeature($subscription, 'units')['allowed'];
        $slots = in_array($tab, ['ringkasan', 'okupansi', 'staf'], true) || $showUnits ? $this->occupancy->slots($tenantId, $period) : new Collection;
        $units = $showUnits ? $this->occupancy->unitUtilisation($tenantId, $slots) : null;
        $report['summary'] = $this->bookings->summary($tenantId, $period, $bookingsPerService, $revenue, $customers)
            + ['showUnits' => $showUnits, 'topUnit' => ($units[0]['usedMinutes'] ?? 0) > 0 ? $units[0]['name'] : null, 'topUnitMinutes' => $units[0]['usedMinutes'] ?? 0];
        if ($tab === 'pelanggan') {
            $customers['promos'] = ModuleRelease::state('promos') === 'released'
                && EntitlementRules::canAccessFeature($subscription, 'promos')['allowed']
                ? $this->customers->promoUsage($tenantId, $period)
                : null;
            $customers['unpaid'] = $this->customers->unpaidBookings($tenantId, $period);
            $customers['leadTimes'] = $this->customers->leadTimes($tenantId, $period);
            $customers['top'] = $this->customers->mostFrequent($tenantId, $period);
        }

        $report['neverBooked'] = $tab !== 'okupansi' && $bookingsPerService === [] && $customers['active'] === 0 && $revenue['gross'] <= 0
            && DB::table('bookings')->where('idtenant', $tenantId)->doesntExist();

        $report = match ($tab) {
            'ringkasan' => [
                'revenue' => $revenue + ['bars' => $this->revenue->bars($period, $revenue['series'])],
                'services' => $this->bookings->rankServices($bookingsPerService, $revenue),
                'occupancy' => $this->occupancy->execute($slots),
                'unpaidCount' => count($this->customers->unpaidBookings($tenantId, $period)),
            ] + $report,
            'pendapatan' => ['revenue' => $revenue] + $report,
            'okupansi' => ['occupancy' => $this->occupancy->execute($slots) + ['units' => $units]] + $report,
            'layanan' => ['services' => $this->bookings->rankServices($bookingsPerService, $revenue)] + $report,
            'pelanggan' => ['customers' => $customers] + $report,
            default => ['staff' => $this->staff->execute($tenantId, $period, $slots)] + $report,
        };

        $report['comparison'] = $this->comparison->execute($tenantId, $period, $tab);
        $report['conclusion'] = $this->comparison->conclusion($report);

        return $report;
    }

    /**
     * Laporan and its exports need Medium or Pro (INV-SUB-01: decided by EntitlementRules only).
     */
    public static function isEntitled(Tenant $tenant): bool
    {
        return EntitlementRules::canAccessFeature(self::subscription($tenant), PlanCapability::FEATURE_ANALYTICS)['allowed'];
    }

    /** Whether this tab can be exported on the current plan. */
    public static function canExport(Tenant $tenant, ?string $tab): bool
    {
        return $tab !== 'staf' || EntitlementRules::canAccessFeature(self::subscription($tenant), 'staff-reports')['allowed'];
    }

    private static function subscription(Tenant $tenant): ?Subscription
    {
        return Subscription::currentFor((int) $tenant->id);
    }

    /**
     * The successful booking payments of the period, one row per payment however many slots it paid
     * (AC-LAP-02), for the Pendapatan export.
     *
     * @return iterable<int, array{date: string, code: string, customer: string, service: string, amount: float, walkIn: bool, slots: int}>
     */
    public function paymentRows(Tenant $tenant, ReportPeriod $period): iterable
    {
        return $this->revenue->paymentRows($tenant, $period);
    }

    /**
     * Customers of the period, newest first, for the Pelanggan export.
     *
     * @return list<array{name: string, bookings: int, returning: bool}>
     */
    public function customerRows(Tenant $tenant, ReportPeriod $period): array
    {
        return $this->customers->customerRows($tenant, $period);
    }
}
