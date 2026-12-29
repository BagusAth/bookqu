<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Domain\Booking\BookingState;
use App\Models\Service;
use App\Models\Tenant;
use App\Rules\PhoneNumber;
use App\Support\CustomerBookingRoutes;
use App\Support\LikePattern;
use App\Support\Rupiah;
use App\Support\ServiceArtwork;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The Pelanggan directory (owner-portal.md §8.5): one row per customer of the business that has a
 * booking, the summary and the quick filters. Figures are counted from the bookings, never stored (ADR-0026).
 */
class ListCustomers
{
    public const FILTERS = ['new', 'regular', 'dormant'];

    /** A regular customer has at least this many bookings. */
    public const REGULAR_MIN_BOOKINGS = 3;

    /** A customer is dormant after this many days without a visit and with nothing booked ahead. */
    public const DORMANT_AFTER_DAYS = 60;

    /** The visit heat of a row covers this many months, the current one included. */
    public const VISIT_MONTHS = 6;

    /** The stamp card of a row on a phone draws this many visits and bookings; more are counted. */
    public const STAMPS = 8;

    public function __construct(private SumCustomerPayments $sumCustomerPayments, private PrepareGreetings $prepareGreetings, private GetCustomerHighlights $getHighlights) {}

    /**
     * @return array{
     *     customers: LengthAwarePaginator<int, object>,
     *     summary: array{total: int, new: int, returning: int},
     *     counts: array<string, int>,
     *     search: string,
     *     filter: string|null,
     *     sort: string,
     *     sortOptions: array<string, string>,
     *     visitMonths: list<string>,
     *     highlights: array<string, mixed>|null,
     * }
     */
    public function execute(Tenant $tenant, string $search, ?string $filter, bool $canViewRevenue, string $requestedSort = ''): array
    {
        app(TenantContext::class)->setTenantId($tenant->id);

        $search = trim($search);
        $filter = in_array($filter, self::FILTERS, true) ? $filter : null;
        $monthStart = Carbon::now()->startOfMonth()->toDateTimeString();
        $dormantBefore = Carbon::today()->subDays(self::DORMANT_AFTER_DAYS)->toDateString();

        $sortOptions = ['recent' => 'Terakhir datang', 'bookings' => 'Booking terbanyak'];
        if ($canViewRevenue) {
            $sortOptions['spent'] = 'Pembayaran tertinggi';
        }
        $sort = isset($sortOptions[$requestedSort]) ? $requestedSort : 'recent';

        $summary = DB::query()
            ->fromSub($this->grouped((int) $tenant->id, ''), 'customers')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN first_seen >= ? THEN 1 ELSE 0 END) AS new_customers', [$monthStart])
            ->selectRaw('SUM(CASE WHEN total_bookings >= 2 THEN 1 ELSE 0 END) AS returning_customers')
            ->selectRaw('SUM(CASE WHEN total_bookings >= ? THEN 1 ELSE 0 END) AS regular_customers', [self::REGULAR_MIN_BOOKINGS])
            ->selectRaw('SUM(CASE WHEN last_visit_date < ? AND has_upcoming = 0 THEN 1 ELSE 0 END) AS dormant_customers', [$dormantBefore])
            ->first();
        $counts = [
            '' => (int) ($summary->total ?? 0),
            'new' => (int) ($summary->new_customers ?? 0),
            'regular' => (int) ($summary->regular_customers ?? 0),
            'dormant' => (int) ($summary->dormant_customers ?? 0),
        ];

        $customers = DB::query()
            ->fromSub($this->grouped((int) $tenant->id, $search), 'customers')
            ->select('customers.*')
            ->when($filter === 'new', fn (Builder $query) => $query->where('first_seen', '>=', $monthStart))
            ->when($filter === 'regular', fn (Builder $query) => $query->where('total_bookings', '>=', self::REGULAR_MIN_BOOKINGS))
            ->when($filter === 'dormant', fn (Builder $query) => $query->where('last_visit_date', '<', $dormantBefore)->where('has_upcoming', 0))
            ->when($sort === 'bookings', fn (Builder $query) => $query->orderByDesc('total_bookings'))
            ->when($sort === 'spent', fn (Builder $query) => $query
                ->leftJoinSub($this->sumCustomerPayments->query((int) $tenant->id), 'spending', 'spending.idcustomer', '=', 'customers.id')
                ->orderByRaw('COALESCE(spending.total_spent, 0) DESC'))
            // The date in the column "Terakhir"; customers who never came yet follow, newest booking first.
            ->orderByDesc('last_visit_date')
            ->orderByDesc('last_booking_date')
            ->orderBy('customers.identifier')
            // Without a search the total is already counted above.
            ->paginate(20, total: $search === '' ? $counts[(string) $filter] : null)
            ->withQueryString();

        $ids = collect($customers->items())->map(fn (object $customer): int => (int) $customer->id)->values()->all();
        $spent = $canViewRevenue ? $this->sumCustomerPayments->execute((int) $tenant->id, $ids) : [];
        $upcoming = $this->upcoming((int) $tenant->id, $ids);
        $usual = $this->usualServices((int) $tenant->id, $ids);
        $months = array_map(fn (int $back): Carbon => Carbon::now()->startOfMonth()->subMonths($back), range(self::VISIT_MONTHS - 1, 0));
        $visits = $filter === 'dormant' ? [] : $this->visitsPerMonth((int) $tenant->id, $ids, $months);

        $storefront = $tenant->slug ? CustomerBookingRoutes::url('customer.booking.program', $tenant->slug) : null;
        $greetings = $filter === 'dormant' ? $this->prepareGreetings->execute($tenant, $usual, $storefront) : null;
        $customers->getCollection()->transform(function (object $customer) use ($spent, $upcoming, $usual, $canViewRevenue, $monthStart, $dormantBefore, $tenant, $greetings, $visits): object {
            $id = (int) $customer->id;
            $identifier = (string) $customer->identifier;
            $customer->total_bookings = (int) $customer->total_bookings;
            $customer->total_spent = $canViewRevenue ? ($spent[$id] ?? 0.0) : null;
            $customer->formatted_spent = $canViewRevenue ? Rupiah::format($spent[$id] ?? 0) : null;
            $customer->last_booking = $customer->last_visit_date ? self::shortDate((string) $customer->last_visit_date) : '—';
            $customer->upcoming_booking = $upcoming[$id]['label'] ?? null;
            $customer->next_visit = $upcoming[$id] ?? null;
            $customer->stamps = self::stamps((int) $customer->visits_total, $upcoming[$id]['count'] ?? 0);
            $customer->days_away = $customer->last_visit_date ? (int) Carbon::parse((string) $customer->last_visit_date)->startOfDay()->diffInDays(Carbon::today()) : null;
            $customer->usual_service = $usual[$id]->namalayanan ?? null;
            $customer->picture = $usual[$id]->picture_url ?? ServiceArtwork::urlFor(null, $tenant->jenisbisnis);
            $customer->visits = $visits[$id] ?? array_fill(0, self::VISIT_MONTHS, 0);
            $customer->panel_url = route('owner.customers.panel', ['identifier' => $identifier]);
            $customer->whatsapp_url = GetCustomerPanel::whatsAppUrl((string) $customer->phone);
            $customer->segment = match (true) {
                $customer->last_visit_date && $customer->last_visit_date < $dormantBefore && ! (int) $customer->has_upcoming => 'Lama tidak datang',
                $customer->first_seen >= $monthStart && $customer->total_bookings < self::REGULAR_MIN_BOOKINGS => 'Baru',
                default => null,
            };
            $customer->greetings = $customer->whatsapp_url === null || $greetings === null ? [] : $greetings($id, (string) $customer->name);

            return $customer;
        });

        return [
            'customers' => $customers,
            'summary' => [
                'total' => (int) ($summary->total ?? 0),
                'new' => (int) ($summary->new_customers ?? 0),
                'returning' => (int) ($summary->returning_customers ?? 0),
            ],
            'counts' => $counts,
            'search' => $search,
            'filter' => $filter,
            'sort' => $sort,
            'sortOptions' => $sortOptions,
            'visitMonths' => array_map(fn (Carbon $month): string => $month->locale('id')->translatedFormat('M'), $months),
            // The cards describe the whole list; beside a search or a segment they would only push the answer down.
            'highlights' => $filter === null && $search === '' && $counts[''] > 0 ? $this->getHighlights->execute($tenant, $canViewRevenue) : null,
        ];
    }

    /**
     * One row per customer with a booking. `last_booking_date` is the latest booking of any status (second sort
     * key); `last_visit_date` is the latest session that took place: completed up to today, or paid with a past
     * date ("Terakhir datang" and the dormant segment), and `visits_total` counts those sessions. `has_upcoming` flags a pending or paid booking from
     * today on, so a customer who already booked again is not dormant.
     */
    private function grouped(int $tenantId, string $search): Builder
    {
        $today = Carbon::today()->toDateString();

        // Reads only columns of the index `bookings_tenant_customer_idx`.
        $figures = DB::table('bookings')
            ->select('idcustomer')
            ->selectRaw('COUNT(*) AS total_bookings, MAX(tanggalbooking) AS last_booking_date, MIN(created_at) AS first_seen')
            ->selectRaw(
                'MAX(CASE WHEN (status = ? AND tanggalbooking < ?) OR (status = ? AND tanggalbooking < ?) THEN tanggalbooking END) AS last_visit_date',
                [BookingState::STATUS_COMPLETED, Carbon::tomorrow()->toDateString(), BookingState::STATUS_PAID, $today],
            )
            ->selectRaw(
                'SUM(CASE WHEN (status = ? AND tanggalbooking < ?) OR (status = ? AND tanggalbooking < ?) THEN 1 ELSE 0 END) AS visits_total',
                [BookingState::STATUS_COMPLETED, Carbon::tomorrow()->toDateString(), BookingState::STATUS_PAID, $today],
            )
            ->selectRaw(
                'MAX(CASE WHEN status IN (?, ?) AND tanggalbooking >= ? THEN 1 ELSE 0 END) AS has_upcoming',
                [BookingState::STATUS_PENDING, BookingState::STATUS_PAID, $today],
            )
            ->where('idtenant', $tenantId)
            ->whereNotNull('idcustomer')
            ->groupBy('idcustomer');

        return DB::table('customers')
            ->joinSub($figures, 'figures', 'figures.idcustomer', '=', 'customers.id')
            ->where('customers.idtenant', $tenantId)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = LikePattern::contains($search);
                $phone = PhoneNumber::searchKey($search);
                $query->where(fn (Builder $contact) => $contact->where('customers.name', 'like', $like)
                    ->orWhere('customers.email', 'like', $like)
                    ->orWhere('customers.phone', 'like', $like)
                    ->when($phone !== null, fn (Builder $number) => $number->orWhere('customers.phone', 'like', '%'.$phone.'%')));
            })
            ->select(['customers.id', 'customers.identity AS identifier', 'customers.name', 'customers.email', 'customers.phone',
                'figures.total_bookings', 'figures.last_booking_date', 'figures.first_seen', 'figures.last_visit_date', 'figures.visits_total', 'figures.has_upcoming']);
    }

    /**
     * How many finished sessions each customer had per month, oldest month first: the same count as in the customer panel.
     *
     * @param  list<int>  $customerIds
     * @param  list<Carbon>  $months
     * @return array<int, list<int>>
     */
    private function visitsPerMonth(int $tenantId, array $customerIds, array $months): array
    {
        if ($customerIds === []) {
            return [];
        }

        $query = DB::table('bookings')->select('idcustomer')
            ->where('idtenant', $tenantId)->whereIn('idcustomer', $customerIds)
            ->where('status', BookingState::STATUS_COMPLETED)->where('tanggalbooking', '>=', $months[0]->toDateString())
            ->groupBy('idcustomer');
        foreach ($months as $index => $month) {
            $query->selectRaw('SUM(CASE WHEN tanggalbooking >= ? AND tanggalbooking < ? THEN 1 ELSE 0 END) AS month_'.$index,
                [$month->toDateString(), $month->copy()->addMonth()->toDateString()]);
        }

        return $query->get()->mapWithKeys(fn (object $row): array => [
            (int) $row->idcustomer => array_map(fn (int $index): int => (int) $row->{'month_'.$index}, array_keys($months)),
        ])->all();
    }

    /**
     * The service each customer booked most often.
     *
     * @param  list<int>  $customerIds
     * @return array<int, Service>
     */
    private function usualServices(int $tenantId, array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        $counts = DB::table('bookings')->where('idtenant', $tenantId)->whereIn('idcustomer', $customerIds)
            ->select(['idcustomer', 'idlayanan'])->selectRaw('COUNT(*) AS total')->groupBy('idcustomer', 'idlayanan')
            ->orderByDesc('total')->orderBy('idlayanan')->get()->unique('idcustomer');
        $services = Service::where('idtenant', $tenantId)->whereKey($counts->pluck('idlayanan')->all())->get()->keyBy('id');

        return $counts->filter(fn (object $row): bool => $services->has($row->idlayanan))
            ->mapWithKeys(fn (object $row): array => [(int) $row->idcustomer => $services->get($row->idlayanan)])->all();
    }

    /**
     * The next pending or paid booking of each customer that has not started, and how many there are.
     * `label` is "29 Des · 12.00"; `when` names the day from here: "Besok, 12.00".
     *
     * @param  list<int>  $customerIds
     * @return array<int, array{label: string, when: string, date: ?string, today: bool, count: int}>
     */
    private function upcoming(int $tenantId, array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        $rows = DB::table('bookings')
            ->select(['idcustomer', 'tanggalbooking', 'jam'])
            ->where('idtenant', $tenantId)
            ->where('tanggalbooking', '>=', Carbon::today()->toDateString())
            // A session that began earlier today is not the next visit.
            ->where(fn (Builder $query) => $query->where('tanggalbooking', '>=', Carbon::tomorrow()->toDateString())->orWhere('jam', '>=', Carbon::now()->format('H:i:s')))
            ->whereIn('status', [BookingState::STATUS_PENDING, BookingState::STATUS_PAID])
            ->whereIn('idcustomer', $customerIds)
            ->orderBy('tanggalbooking')
            ->orderBy('jam')
            ->get();

        $upcoming = [];
        foreach ($rows as $row) {
            $id = (int) $row->idcustomer;
            if (! isset($upcoming[$id])) {
                $date = self::shortDate((string) $row->tanggalbooking);
                $time = str_replace(':', '.', substr((string) $row->jam, 0, 5));
                $day = Carbon::parse((string) $row->tanggalbooking)->startOfDay();
                $ahead = (int) Carbon::today()->diffInDays($day);
                $word = match (true) {
                    $ahead === 0 => 'Hari ini', $ahead === 1 => 'Besok', $ahead < 7 => $day->locale('id')->translatedFormat('l'), default => null,
                };
                $upcoming[$id] = ['label' => $date.' · '.$time, 'when' => ($word ?? $date).', '.$time, 'date' => $word !== null && $ahead > 0 ? $date : null, 'today' => $ahead === 0, 'count' => 0];
            }
            $upcoming[$id]['count']++;
        }

        return $upcoming;
    }

    /**
     * The stamp card of a phone row: visits first, then what is booked. Of a longer history the last visits and the next
     * bookings are drawn and the rest is counted.
     *
     * @return array{came: int, ahead: int, came_shown: int, ahead_shown: int, more: int}
     */
    private static function stamps(int $came, int $ahead): array
    {
        $cameShown = min($came, self::STAMPS - min($ahead, 3));
        $aheadShown = min($ahead, self::STAMPS - $cameShown);

        return ['came' => $came, 'ahead' => $ahead, 'came_shown' => $cameShown, 'ahead_shown' => $aheadShown, 'more' => $came + $ahead - $cameShown - $aheadShown];
    }

    /** "16 Nov" this year, "16 Nov 2025" otherwise (BQ-162, prototype dates). */
    public static function shortDate(string $date): string
    {
        $day = Carbon::parse($date)->locale('id');

        return $day->translatedFormat($day->year === now('Asia/Jakarta')->year ? 'j M' : 'j M Y');
    }
}
