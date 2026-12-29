<?php

declare(strict_types=1);

namespace App\Actions\Service;

use App\Actions\Schedule\GetScheduleOverview;
use App\Actions\Schedule\GetServiceFill;
use App\Actions\Schedule\GetSlotRunway;
use App\Domain\Booking\BookingMode;
use App\Domain\Booking\BookingState;
use App\Domain\Modules\ModuleRelease;
use App\Domain\Subscription\EntitlementRules;
use App\Models\Category;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\CategoryColor;
use App\Support\DateIs;
use App\Support\Rupiah;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Prepares the Layanan page (owner-portal.md §8.6): the service list with its usage meter and the
 * category list. The view only renders what this returns.
 */
class GetServicesPage
{
    public const TAB_SERVICES = 'layanan';

    public const TAB_CATEGORIES = 'kategori';

    /** Services shown on one category card; the rest is behind the link to the list. */
    public const int CATEGORY_SERVICES = 6;

    public function __construct(private GetSlotRunway $slotRunway, private GetServiceFill $serviceFill) {}

    /**
     * @param  array{katakunci?: string, category?: int|string|null, search?: string, status?: string, sort?: string}  $filters
     * @return array{
     *     services: LengthAwarePaginator<int, Service>,
     *     serviceCards: list<array<string, mixed>>,
     *     modeChoiceNames: list<string>,
     *     showUnits: bool,
     *     categoryOptions: list<array{id: int, name: string}>,
     *     filterNames: list<string>,
     *     categories: list<array<string, mixed>>,
     *     usage: array{used: int, active: int, max: int, unlimited: bool, canCreate: bool, message: string|null},
     *     filters: array{katakunci: string, category: int|null, search: string, status: string, sort: string},
     *     colors: array<string, array{label: string, hex: string}>,
     * }
     */
    public function execute(Tenant $tenant, array $filters): array
    {
        app(TenantContext::class)->setTenantId($tenant->id);

        $filters = array_filter($filters, is_scalar(...));
        $katakunci = trim((string) ($filters['katakunci'] ?? ''));
        $categoryFilter = isset($filters['category']) && is_numeric($filters['category']) ? (int) $filters['category'] : null;
        $search = trim((string) ($filters['search'] ?? ''));
        $status = in_array($filters['status'] ?? 'all', ['all', 'active', 'inactive'], true) ? (string) ($filters['status'] ?? 'all') : 'all';
        $sort = in_array($filters['sort'] ?? 'order', ['order', 'newest', 'name_asc', 'name_desc', 'services'], true) ? (string) ($filters['sort'] ?? 'order') : 'order';
        $now = now();

        $services = Service::where('idtenant', $tenant->id)
            ->with(['category', 'units:units.id,units.name'])
            ->withCount(['bookings', 'bookings as future_booking_count' => fn ($query) => $query
                ->whereIn('status', [BookingState::STATUS_PAID, BookingState::STATUS_PENDING])
                ->where(fn ($dates) => $dates->where(DateIs::after('tanggalbooking', $now->toDateString()))
                    ->orWhere(fn ($today) => $today->where(DateIs::on('tanggalbooking', $now->toDateString()))->where('jam', '>=', $now->format('H:i:s'))))])
            ->when($katakunci !== '', fn ($query) => $query->where('namalayanan', 'like', '%'.$katakunci.'%'))
            ->when($categoryFilter !== null, fn ($query) => $query->where('idcategory', $categoryFilter))
            ->orderByDesc('is_active')
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $allCategories = Category::where('idtenant', $tenant->id)
            ->withExists(['services as is_offered' => fn ($query) => $query->where('is_active', true)])->orderBy('sort_order')->orderBy('name')->get();

        $categories = Category::where('idtenant', $tenant->id)
            ->withCount('services')
            ->with(['services' => fn ($query) => $query->select(['id', 'idcategory', 'namalayanan', 'image_url', 'harga', 'is_active'])
                ->orderByDesc('is_active')->orderBy('namalayanan')->orderBy('id')->limit(self::CATEGORY_SERVICES)])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', '%'.$search.'%')->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($sort === 'order', fn ($query) => $query->orderBy('sort_order')->orderBy('name'))
            ->when($sort === 'newest', fn ($query) => $query->orderByDesc('created_at'))
            ->when($sort === 'name_asc', fn ($query) => $query->orderBy('name'))
            ->when($sort === 'name_desc', fn ($query) => $query->orderByDesc('name'))
            ->when($sort === 'services', fn ($query) => $query->orderByDesc('services_count'))
            ->get();

        $showUnits = ModuleRelease::state('units') === 'released'
            && EntitlementRules::canAccessFeature($tenant->subscription()->with('plan')->first(), 'units')['allowed'];
        $runway = collect($this->slotRunway->execute($tenant))->keyBy('service_id');
        $fill = $this->serviceFill->execute($tenant, $services->getCollection()->map(fn (Service $service): int => (int) $service->id)->values()->all());

        return [
            // BQ-194: older services with more than one participant wait for the owner's choice, on any page of the list.
            'modeChoiceNames' => Service::where('idtenant', $tenant->id)->whereNull('booking_mode')->orderBy('namalayanan')
                ->get(['id', 'namalayanan', 'kapasitas', 'booking_mode'])
                ->filter(fn (Service $service): bool => BookingMode::needsChoice($service->booking_mode, $service->kapasitas))
                ->map(fn (Service $service): string => (string) $service->namalayanan)->values()->all(),
            'showUnits' => $showUnits,
            'services' => $services,
            'serviceCards' => $services->getCollection()->map(fn (Service $service): array => $this->serviceCard($service, $runway->get((int) $service->id), $fill[(int) $service->id] ?? null))->values()->all(),
            'categoryOptions' => $allCategories->map(fn (Category $category): array => ['id' => (int) $category->id, 'name' => (string) $category->name])->values()->all(),
            // What customers can filter by, in their order: visible categories with a service they can book.
            'filterNames' => $allCategories->filter(fn (Category $category): bool => $category->is_active && $category->getAttribute('is_offered'))
                ->map(fn (Category $category): string => (string) $category->name)->values()->all(),
            'categories' => $this->categoryRows($categories),
            'usage' => $this->usage($tenant),
            'filters' => ['katakunci' => $katakunci, 'category' => $categoryFilter, 'search' => $search, 'status' => $status, 'sort' => $sort],
            'colors' => CategoryColor::PALETTE,
        ];
    }

    /**
     * @param  array{open_until: ?string, warning: bool, reason: ?string, next_open: ?string, ...}|null  $runway  null for an inactive service
     * @param  int|null  $fill  percent of the coming slots taken; null without slots
     * @return array<string, mixed>
     */
    private function serviceCard(Service $service, ?array $runway, ?int $fill): array
    {
        $hasHistory = (int) $service->bookings_count > 0;
        $openUntil = isset($runway['open_until']) ? Carbon::parse($runway['open_until'])->locale('id')->translatedFormat('j F') : null;

        return [
            'id' => (int) $service->id,
            'name' => (string) $service->namalayanan,
            'priceLabel' => Rupiah::format($service->harga),
            'priceUnit' => (string) ($service->satuan_harga ?: 'sesi'),
            'duration' => (int) $service->durasi,
            'categoryName' => $service->category?->name,
            'categoryColor' => CategoryColor::hex($service->category?->color),
            'picture' => $service->picture_url,
            'openUntil' => $openUntil,
            'needsSlots' => (bool) ($runway['warning'] ?? false),
            'slotProblem' => ($runway['warning'] ?? false) ? ucfirst(GetScheduleOverview::problem($runway)) : null,
            'slotsUnopened' => ($runway['reason'] ?? null) === GetSlotRunway::REASON_UNOPENED,
            'nextOpen' => ($runway['warning'] ?? false) && $runway['reason'] !== GetSlotRunway::REASON_ENDING && $runway['next_open'] ? GetScheduleOverview::label($runway['next_open']) : null,
            'fill' => $fill,
            'isActive' => (bool) $service->is_active,
            'isPopular' => (bool) $service->is_popular,
            'bookingCount' => (int) $service->bookings_count,
            'futureBookingCount' => (int) $service->getAttribute('future_booking_count'),
            'capacity' => (int) $service->kapasitas,
            'saleLabel' => $this->saleLabel($service),
            'unitNames' => $service->units->pluck('name')->all(),
            // AC-LYN-02: a service with any booking can only be deactivated.
            'canDelete' => ! $hasHistory,
        ];
    }

    private function saleLabel(Service $service): string
    {
        $capacity = (int) $service->kapasitas;

        return match (true) {
            BookingMode::needsChoice($service->booking_mode, $capacity) => 'pilih cara dijual',
            $service->booking_mode === BookingMode::Shared => 'kuota '.$capacity.' peserta',
            default => implode(', ', array_filter([
                $service->max_people ? 'maksimal '.$service->max_people.' orang' : '',
                $capacity > 1 ? $capacity.' booking bersamaan' : '',
            ])),
        };
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @return list<array<string, mixed>>
     */
    private function categoryRows(Collection $categories): array
    {
        return $categories->map(fn (Category $category): array => [
            'id' => (int) $category->id,
            'name' => (string) $category->name,
            'description' => (string) ($category->description ?? ''),
            'color' => array_key_exists((string) $category->color, CategoryColor::PALETTE) ? (string) $category->color : CategoryColor::DEFAULT,
            'colorHex' => CategoryColor::hex($category->color),
            'imageUrl' => $category->image_src,
            'sortOrder' => (int) $category->sort_order,
            'serviceCount' => (int) $category->services_count,
            'services' => $category->services->map(fn ($service): array => [
                'id' => (int) $service->getKey(),
                'name' => (string) $service->getAttribute('namalayanan'),
                'picture' => (string) $service->getAttribute('picture_url'),
                'note' => $service->getAttribute('is_active') ? Rupiah::format($service->getAttribute('harga')) : 'Nonaktif',
            ])->values()->all(),
            'isActive' => (bool) $category->is_active,
            'canDelete' => (int) $category->services_count === 0,
        ])->values()->all();
    }

    /**
     * @return array{used: int, active: int, max: int, unlimited: bool, canCreate: bool, message: string|null}
     */
    private function usage(Tenant $tenant): array
    {
        $subscription = Subscription::currentFor((int) $tenant->id);
        $used = Service::where('idtenant', $tenant->id)->count();
        $quota = EntitlementRules::canCreateService($subscription, $used);

        return [
            'used' => $used,
            'active' => Service::where('idtenant', $tenant->id)->where('is_active', true)->count(),
            'max' => (int) $quota['maxServices'],
            'unlimited' => (bool) $quota['isUnlimited'],
            'canCreate' => (bool) $quota['allowed'],
            'message' => $quota['message'],
        ];
    }
}
