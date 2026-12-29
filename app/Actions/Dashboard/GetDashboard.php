<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Actions\Booking\GetBookingTimeRanges;
use App\Actions\Owner\GetOwnerNavigation;
use App\Actions\Team\ResolveTenantMembership;
use App\Actions\Tenant\BuildBookingQr;
use App\Domain\Booking\BookingState;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Team\TenantPermission;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Support\CustomerBookingRoutes;
use App\Support\DateIs;
use App\Support\ServiceArtwork;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/**
 * Beranda (owner-portal.md §8.1, FR-DASH-008): what the member must know and do today. Everything is
 * prepared here as plain values; the view and the live refresh render them as text only (BQ-089).
 * No charts or trends (AC-BRD-07): those belong to Laporan.
 */
class GetDashboard
{
    /** The status banner, in priority order; only the first that applies is shown (AC-BRD-01). */
    public const BANNERS = GetDashboardBanner::BANNERS;

    public function __construct(
        private GetBookingTimeRanges $getBookingTimeRanges,
        private GetOwnerNavigation $getOwnerNavigation,
        private GetDashboardBanner $banner,
        private GetDashboardGuide $guide,
        private GetDashboardFigures $figures,
        private GetDashboardActions $actions,
        private GetDashboardAgenda $agenda,
        private BuildBookingQr $buildBookingQr,
    ) {}

    /**
     * @return array{
     *     banner: array<string, mixed>|null,
     *     guide: array<string, mixed>|null,
     *     live: array<string, mixed>,
     *     link: array{url: string, share_text: string, qr_url: string|null, qr_svg: string}|null,
     *     quickActions: list<array<string, string>>,
     *     guidePicture: string,
     *     counter: array{greeting: string, name: string}|null,
     * }
     */
    public function execute(Tenant $tenant, User $user): array
    {
        app(TenantContext::class)->setTenantId($tenant->id);

        $role = $this->role($user);
        $subscription = Subscription::currentFor((int) $tenant->id);
        $guide = $this->guide->execute($tenant, $user);
        $navigation = collect($this->getOwnerNavigation->execute($user));
        $storefront = $tenant->slug ? CustomerBookingRoutes::url('customer.booking.program', $tenant->slug) : null;

        return [
            'banner' => $this->banner->execute($tenant, $subscription, $role),
            'guide' => $guide,
            'live' => $guide === null ? $this->live($tenant, $user) : [],
            'link' => $storefront === null ? null : [
                'url' => $storefront,
                'share_text' => 'Booking '.($tenant->namabisnis ?: 'kami').' secara online: '.$storefront,
                'qr_url' => $navigation->firstWhere('id', 'booking-page')['url'] ?? null,
                'qr_svg' => $this->buildBookingQr->svg($tenant),
            ],
            'quickActions' => $this->quickActions($navigation, $role, $subscription),
            'counter' => $guide === null && ! TenantPermission::allowsRole($role, 'services.manage') ? $this->counter($user) : null,
            'guidePicture' => Service::where('idtenant', $tenant->id)->orderByDesc('is_active')->orderBy('id')->first()->picture_url
                ?? ServiceArtwork::urlFor(null, $tenant->jenisbisnis),
        ];
    }

    /**
     * Sections 2–4, also served by the live refresh: figures, needs action, today and tomorrow.
     *
     * @return array{empty_slots: list<array<string, mixed>>, board: array<string, mixed>, figures: list<array<string, string|int>>, actions: list<array<string, mixed>>, today: list<array<string, mixed>>, tomorrow: array<string, mixed>, ahead: list<array<string, mixed>>, next: array<string, string|null>|null, next_open: string|null}
     */
    public function live(Tenant $tenant, User $user): array
    {
        app(TenantContext::class)->setTenantId($tenant->id);

        $role = $this->role($user);
        $canViewRevenue = TenantPermission::allowsRole($role, 'revenue.view');
        $today = Carbon::today();
        $now = Carbon::now();

        $allToday = Booking::where('idtenant', $tenant->id)
            ->with(['layanan:id,namalayanan,image_url', 'payment', 'schedule', 'staff:id,name'])
            ->where(DateIs::on('tanggalbooking', $today))
            ->orderBy('jam')
            ->get();
        $todayBookings = $allToday->where('status', '!=', BookingState::STATUS_CANCELLED);
        $paymentGroups = $allToday->whereNotNull('idpayment')->toBase()->groupBy('idpayment')
            ->map(fn (Collection $group): array => $group->values()->all())->all();
        $ranges = $todayBookings->isEmpty() ? [] : $this->getBookingTimeRanges->execute($todayBookings)['sessionRanges'];

        $rows = $this->agenda->todayRows($todayBookings, $ranges, $paymentGroups, $role, $now);
        // A booking whose payment time ran out does not hold its hour and is not a booking of today (P-8).
        $lapsed = array_column(array_filter($rows, fn (array $row): bool => $row['lapsed']), 'id');
        $kept = $todayBookings->whereNotIn('id', $lapsed);
        $emptySlots = $this->agenda->emptySlots($tenant, $role, $kept, $today);

        return [
            'empty_slots' => $emptySlots,
            'figures' => $this->figures->execute($tenant, $kept->count(), $canViewRevenue, EntitlementRules::canAccessFeature($tenant->subscription()->with('plan')->first(), 'full-dashboard')['allowed']),
            'actions' => $this->actions->execute($tenant, $user, $role, $todayBookings, $ranges, $now),
            'today' => $rows,
            'board' => $this->agenda->board($tenant, $todayBookings, $ranges, $today),
            'tomorrow' => $this->agenda->tomorrow($tenant),
            'ahead' => $todayBookings->isEmpty() ? $this->agenda->ahead($tenant) : [],
            'next' => $this->agenda->nextBooking($tenant),
            'next_open' => $todayBookings->isEmpty() && $emptySlots === [] ? $this->agenda->nextOpenDay($tenant, $today) : null,
        ];
    }

    /**
     * The person at the counter gets a greeting and the running session instead of the board (Variation 4).
     *
     * @return array{greeting: string, name: string}
     */
    private function counter(User $user): array
    {
        $hour = (int) Carbon::now('Asia/Jakarta')->format('G');

        return [
            'greeting' => match (true) {
                $hour >= 4 && $hour < 11 => 'Selamat pagi',
                $hour >= 11 && $hour < 15 => 'Selamat siang',
                $hour >= 15 && $hour < 18 => 'Selamat sore',
                default => 'Selamat malam',
            },
            'name' => explode(' ', trim((string) $user->namalengkap))[0],
        ];
    }

    /**
     * Records that the booking link was copied or shared (guide step 4).
     */
    public function markLinkShared(Tenant $tenant): void
    {
        if ($tenant->booking_link_shared_at === null) {
            $tenant->forceFill(['booking_link_shared_at' => Carbon::now()])->save();
        }
    }

    private function role(User $user): string
    {
        return (string) (app(ResolveTenantMembership::class)->execute($user)->role ?? '');
    }

    /**
     * Quick actions of §8.1 point 6, shown only where the member's role and plan allow them.
     *
     * @param  Collection<int, array<string, mixed>>  $navigation
     * @return list<array<string, string>>
     */
    private function quickActions(Collection $navigation, string $role, ?Subscription $subscription): array
    {
        $actions = [];
        if (TenantPermission::allowsRole($role, 'bookings.walkin')) {
            $actions[] = ['key' => 'walkin', 'label' => 'Catat booking', 'event' => '', 'url' => route('owner.bookings.create')];
        }
        if (TenantPermission::allowsRole($role, 'services.manage')) {
            $actions[] = ['key' => 'service', 'label' => 'Layanan', 'event' => '', 'url' => route('owner.services.create')];
        }
        $promos = $navigation->firstWhere('id', 'promos');
        if ($promos !== null && ! $promos['locked']) {
            $actions[] = ['key' => 'promo', 'label' => 'Promo', 'event' => '', 'url' => route('owner.promos.create')];
        }
        if (TenantPermission::allowsRole($role, 'team.manage') && EntitlementRules::teamLimit($subscription) !== 0 && Route::has('owner.team.index')) {
            $actions[] = ['key' => 'team', 'label' => 'Anggota tim', 'event' => '', 'url' => route('owner.settings', ['tab' => 'tim'])];
        }

        return $actions;
    }
}
