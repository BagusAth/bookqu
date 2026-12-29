<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use App\Domain\Booking\BookingRules;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Slot tab of Jam Buka & Harga (owner-portal §8.8), all services: a row per service and a column per day, the services
 * without a slot in these seven days first. The figures count every service; the rows come one page at a time.
 */
final class GetSlotMatrix
{
    public const SERVICES_PER_PAGE = 20;

    /** More slots than this in one day are named with a number; the board of the service has them all. */
    public const SLOTS_PER_DAY = 5;

    public function __construct(private DescribeOwnerSlots $describe) {}

    /**
     * @param  Collection<int, Service>  $services  all services of the tenant, in the order to show them
     * @param  list<array{service_id: int, open_until: ?string, next_open: ?string, ...}>  $runway  from GetSlotRunway
     * @return array<string, mixed>
     */
    public function execute(Tenant $tenant, Collection $services, array $runway, ?CarbonImmutable $from = null, int $page = 1): array
    {
        $period = SlotPeriod::from($from);
        $slots = $this->describe->read($tenant, $services, $period->from, $period->to);
        $closed = $this->describe->closedDates($tenant, $period->from, $period->to);
        $states = $this->describe->states($tenant, $slots, $closed);
        $byService = $slots->groupBy('idlayanan');
        $isOver = $period->navigation()['isOver'];
        $empty = fn (Service $service): bool => ! $isOver && $service->is_active && ! $byService->has($service->id);

        // A service that is switched off only has a row while it still has slots in these days.
        $shown = $services->filter(fn (Service $service): bool => $service->is_active || $byService->has($service->id))
            ->sortBy(fn (Service $service): int => match (true) {
                $empty($service) => 0, $service->is_active => 1, default => 2
            })->values();
        $page = max(1, min($page, (int) ceil($shown->count() / self::SERVICES_PER_PAGE)));
        $rows = $shown->forPage($page, self::SERVICES_PER_PAGE);

        $visible = $slots->whereIn('idlayanan', $rows->pluck('id'))->values();
        $view = $this->describe->execute($tenant, $visible, $closed, $states);
        $runway = array_column($runway, null, 'service_id');
        $counts = array_count_values(array_column($states, 'state'));
        // Seats taken per day in the classes of this page, the people the owner expects that day.
        $people = collect($view)->filter(fn (array $slot): bool => $slot['seats'] !== null)
            ->groupBy('date')->map(fn (Collection $day): int => (int) $day->sum(fn (array $slot): int => $slot['seats'][0]))->all();

        return $period->navigation() + [
            'days' => array_map(fn (array $day): array => $day + ['closed' => $closed[$day['date']] ?? null, 'people' => $people[$day['date']] ?? 0], $period->days()),
            'filled' => $counts['booked'] ?? 0,
            'partial' => $counts['partial'] ?? 0,
            'free' => $counts['open'] ?? 0,
            'empty' => $shown->filter($empty)->count(),
            // Which states are on screen, so the legend explains those and no others.
            'states' => array_values(array_unique(array_column($view, 'state'))),
            'selectable' => array_any($view, fn (array $slot): bool => $slot['selectable']),
            'special' => array_any($view, fn (array $slot): bool => $slot['special']),
            'rows' => $rows->map(function (Service $service) use ($byService, $view, $empty, $runway, $period): array {
                $cells = $byService->get($service->id, collect())
                    ->groupBy(fn (Schedule $slot): string => CarbonImmutable::parse($slot->tanggal)->toDateString())
                    ->map(fn (Collection $day): array => $day->map(fn (Schedule $slot): array => $view[(int) $slot->id])->values()->all())->all();

                return [
                    'id' => (int) $service->id,
                    'name' => (string) $service->namalayanan,
                    'picture' => $service->picture_url,
                    'price' => Rupiah::format($service->harga),
                    'active' => (bool) $service->is_active,
                    'empty' => $empty($service),
                    'runway' => self::runway($runway[(int) $service->id] ?? null, $period),
                    'cells' => $cells,
                    'capacity' => BookingRules::capacityFrom($service->kapasitas),
                ];
            })->values()->all(),
            'pages' => new LengthAwarePaginator([], $shown->count(), self::SERVICES_PER_PAGE, $page, ['pageName' => 'halaman']),
        ];
    }

    /**
     * How long a service can still be booked, as the end of a sentence.
     *
     * @param  ?array{open_until: ?string, next_open: ?string, ...}  $runway
     */
    private static function runway(?array $runway, SlotPeriod $period): string
    {
        return match (true) {
            $runway === null => 'tidak aktif',
            $runway['open_until'] === null => 'belum ada jam kosong',
            $runway['next_open'] > $period->to->toDateString() => 'kosong lagi mulai '.GetScheduleOverview::label((string) $runway['next_open']),
            default => 'sampai '.GetScheduleOverview::label($runway['open_until']),
        };
    }
}
