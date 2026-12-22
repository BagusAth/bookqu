<?php

namespace App\Actions\Booking;

use App\Actions\Subscription\TenantHasFeature;
use App\Domain\Booking\BookingRules;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Team\TenantPermission;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Support\CustomerBookingRoutes;
use App\Support\Rupiah;
use App\Support\ServiceArtwork;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Everything the owner Booking page shows for one tab and filter: counted tabs, prepared rows, the
 * requests that wait for a decision, and what the member's role and plan allow.
 */
final class GetOwnerBookingPage
{
    public function __construct(
        private ListOwnerBookings $list,
        private GetBookingTimeRanges $timeRanges,
        private CompleteBookings $completeBookings,
        private TenantHasFeature $hasFeature,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function execute(?Tenant $tenant, ?TenantMember $member, array $filters, int $panelId): array
    {
        $tab = $this->list->selectedTab($filters);
        $filters['sort'] ??= $tab === 'upcoming' ? 'asc' : 'desc';
        $can = fn (string $ability): bool => $member !== null && TenantPermission::allowsRole($member->role, $ability);
        $canReview = $can('bookings.cancel');
        $canComplete = $can('bookings.complete');
        $canWalkIn = $can('bookings.walkin');

        $base = $this->list->query($tenant, $filters);
        $tabCounts = [];
        foreach (array_keys(ListOwnerBookings::TABS) as $key) {
            $tabCounts[$key] = $this->list->tab(clone $base, $key, $canReview)->count();
        }
        $selection = $this->list->tab(clone $base, $tab, $canReview);
        if ($tab === 'action') {
            $this->list->withActionReasons($selection, $canReview);
        }
        // FR-BOOKING-025: ended sessions the team may close at once from "Perlu tindakan".
        $endedCount = $tab === 'action' && $canComplete && $tenant !== null && $this->hasFeature->execute($tenant, 'automation-basic')
            ? $this->completeBookings->endedCount($tenant, Carbon::now('Asia/Jakarta'))
            : 0;
        $showUnits = EntitlementRules::canAccessFeature($tenant?->subscription, 'units')['allowed'] && config('modules.units') === 'released';
        if ($showUnits) {
            $selection->with('layanan.units');
        }
        $bookings = $selection
            ->orderBy('tanggalbooking', $filters['sort'])->orderBy('jam', $filters['sort'])
            ->orderBy('bookings.id')->paginate(25)->withQueryString();

        return [
            'tenant' => $tenant,
            'daftarbooking' => $bookings,
            'filters' => $filters,
            'tab' => $tab,
            'tabs' => ListOwnerBookings::TABS,
            'tabCounts' => $tabCounts,
            'rows' => $this->rows($bookings->getCollection(), $tab, $showUnits, $canComplete),
            'services' => $tenant ? Service::where('idtenant', $tenant->id)->orderBy('namalayanan')->get() : collect(),
            'canWalkIn' => $canWalkIn,
            'cancellationRequests' => $canReview && $tenant !== null && $tab === 'all'
                ? $this->list->cancellationRequests($tenant)
                : null,
            'cancellationsByBooking' => $canReview && $tenant !== null && $tab === 'action'
                ? $this->list->cancellationRequestsForBookings($tenant, $bookings->getCollection()->modelKeys())
                : collect(),
            'exportUrl' => $can('revenue.view') && EntitlementRules::canAccessFeature($tenant?->subscription, 'analytics.export')['allowed']
                ? route('owner.bookings.export', ['tab' => $tab] + $filters)
                : null,
            'storefrontUrl' => $tenant?->slug && ! Booking::where('idtenant', $tenant->id)->exists()
                ? CustomerBookingRoutes::url('customer.booking.program', $tenant->slug)
                : null,
            'emptyTitle' => match ($tab) {
                'action' => 'Tidak ada booking yang perlu ditangani',
                'upcoming' => 'Tidak ada booking mendatang',
                'pending' => 'Tidak ada booking menunggu pembayaran',
                'completed' => 'Tidak ada booking selesai',
                'cancelled' => 'Tidak ada booking dibatalkan',
                default => 'Tidak ada booking yang cocok',
            },
            'canViewRevenue' => $can('revenue.view'),
            'initialPanelUrl' => $panelId > 0 && Booking::whereKey($panelId)->exists()
                ? route('owner.bookings.panel', $panelId)
                : null,
            'endedCount' => $endedCount,
            'canComplete' => $canComplete,
        ];
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return Collection<int, covariant array<string, mixed>>
     */
    private function rows(Collection $bookings, string $tab, bool $showUnits, bool $canComplete): Collection
    {
        $timeRanges = $this->timeRanges->execute($bookings->all())['sessionRanges'];

        return $bookings->mapWithKeys(function (Booking $booking) use ($timeRanges, $showUnits, $tab, $canComplete): array {
            $payment = $booking->payment;
            $hold = $payment instanceof Payment ? BookingRules::onlinePaymentHoldEnd($booking, $payment) : null;
            $amount = $this->list->paidAmount($booking);
            $service = $booking->layanan;

            return [$booking->id => [
                'time' => $timeRanges[$booking->id]->label(),
                'picture' => $service instanceof Service ? $service->picture_url : ServiceArtwork::urlFor(null),
                'staff' => $booking->staffName(),
                'participants' => $booking->peserta,
                'capacity' => $service instanceof Service ? max(1, (int) $service->kapasitas) : 1,
                'units' => $showUnits && $service instanceof Service ? $service->units->pluck('name')->implode(', ') : null,
                'reasons' => $tab === 'action' ? $this->list->reasons($booking) : [],
                'task' => $tab !== 'action' ? null : match (true) {
                    (bool) $booking->getAttribute('needs_refund') => 'refund',
                    (bool) $booking->getAttribute('needs_cancellation') => 'cancellation',
                    (bool) $booking->getAttribute('needs_outcome') && $canComplete => 'complete',
                    default => null,
                },
                'amount' => $amount === null ? '—' : Rupiah::format($amount),
                'payment_status' => $payment instanceof Payment ? $payment->status : 'Belum tercatat',
                'waiting' => $hold ? 'Menunggu pembayaran online, berakhir '.$hold->setTimezone('Asia/Jakarta')->format('H:i').' WIB' : null,
            ]];
        });
    }
}
