<?php

namespace App\Actions\Booking;

use App\Actions\Subscription\TenantHasFeature;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Team\TenantPermission;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Support\CustomerBookingRoutes;
use App\Support\Rupiah;
use App\Support\ServiceArtwork;
use App\Support\StatusBadge;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Everything the owner Booking page shows for one tab and filter: counted tabs, prepared rows, the
 * requests that wait for a decision, and what the member's role and plan allow.
 */
final class GetOwnerBookingPage
{
    private const PER_PAGE = 25;

    public function __construct(
        private ListOwnerBookings $list,
        private GetBookingTimeRanges $timeRanges,
        private CompleteBookings $completeBookings,
        private TenantHasFeature $hasFeature,
        private GetBookingReminderUrl $reminderUrl,
        private GetBookingBadges $badges,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function execute(?Tenant $tenant, ?TenantMember $member, array $filters, int $panelId): array
    {
        $tab = $this->list->selectedTab($filters);
        $filters['sort'] ??= ListOwnerBookings::defaultSort($tab);
        $can = fn (string $ability): bool => $member !== null && TenantPermission::allowsRole($member->role, $ability);
        $canReview = $can('bookings.cancel');
        $canComplete = $can('bookings.complete');
        $canWalkIn = $can('bookings.walkin');

        // Tab counts stay the real totals while searching or filtering; the result has its own count (BQ-191).
        $all = $this->list->query($tenant, []);
        $tabCounts = [];
        foreach (array_keys(ListOwnerBookings::TABS) as $key) {
            $tabCounts[$key] = $this->list->tab(clone $all, $tenant, $key, $canReview)->count();
        }
        $selection = $this->list->tab($this->list->query($tenant, $filters), $tenant, $tab, $canReview);
        if ($tab === 'action') {
            $this->list->withActionReasons($selection, $tenant, $canReview);
        }
        // FR-BOOKING-025: ended sessions the team may close at once from "Perlu tindakan".
        $endedCount = $tab === 'action' && $canComplete && $tenant !== null && $this->hasFeature->execute($tenant, 'automation-basic')
            ? $this->completeBookings->endedCount($tenant, Carbon::now('Asia/Jakarta'))
            : 0;
        $showUnits = EntitlementRules::canAccessFeature($tenant?->subscription, 'units')['allowed'] && config('modules.units') === 'released';
        if ($showUnits) {
            $selection->with('layanan.units');
        }
        // Marking the last bookings of the last page empties it: the owner then sees the page before it.
        $total = $selection->toBase()->getCountForPagination();
        $pageNumber = min(LengthAwarePaginator::resolveCurrentPage(), max(1, (int) ceil($total / self::PER_PAGE)));
        $bookings = $this->list->sort($selection, $filters['sort'])->paginate(self::PER_PAGE, page: $pageNumber, total: $total)->withQueryString();

        $resultLabel = $this->list->narrows($filters) ? $this->resultLabel($bookings->total(), $filters, $tab) : null;

        return [
            'tenant' => $tenant,
            'daftarbooking' => $bookings,
            'resultLabel' => $bookings->total() > 0 ? $resultLabel : null,
            'tab' => $tab,
            'tabs' => ListOwnerBookings::TABS,
            'tabCounts' => $tabCounts,
            'rows' => $this->rows($bookings->getCollection()->when($tab === 'cancelled', fn (Collection $rows) => $rows->load(['logs' => fn ($logs) => $logs->where('event', 'cancelled')])), $tab, $showUnits, $canComplete, $tenant),
            'refunds' => $tab === 'action' && $can('refunds.decide') ? $this->refunds($bookings->getCollection()) : collect(),
            'services' => $tenant ? Service::where('idtenant', $tenant->id)->orderBy('namalayanan')->get() : collect(),
            'canWalkIn' => $canWalkIn,
            'filters' => ['sort' => $filters['sort'] === ListOwnerBookings::defaultSort($tab) ? '' : $filters['sort']] + $filters,
            'sortOptions' => self::sortOptions($tab),
            'narrowed' => $this->list->narrows($filters),
            'cancellationRequests' => $canReview && $tenant !== null && $tab === 'all' && ! $this->list->narrows($filters)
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
            'emptyTitle' => $resultLabel ?? match ($tab) {
                'action' => 'Tidak ada booking yang perlu ditangani',
                'upcoming' => 'Tidak ada booking mendatang',
                'pending' => 'Tidak ada booking yang menunggu bayar',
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
     * The orders of a tab in its own words; the empty key is its usual order.
     *
     * @return array<string, string>
     */
    private static function sortOptions(string $tab): array
    {
        return match (ListOwnerBookings::defaultSort($tab)) {
            'near' => ['' => 'Hari ini dulu', 'desc' => 'Tanggal terjauh dulu', 'asc' => 'Tanggal terlama dulu'],
            'asc' => ['' => 'Sesi terdekat dulu', 'desc' => 'Sesi terjauh dulu'],
            default => ['' => 'Terbaru dulu', 'asc' => 'Terlama dulu'],
        };
    }

    /** @param array<string, mixed> $filters */
    private function resultLabel(int $total, array $filters, string $tab): string
    {
        $keyword = trim((string) ($filters['katakunci'] ?? ''));

        return ($total === 0 ? 'Tidak ada booking' : number_format($total, 0, ',', '.').' booking')
            .($keyword !== '' ? ' cocok dengan “'.$keyword.'”' : ' cocok dengan filter')
            .(isset(ListOwnerBookings::TABS[$tab]) && $tab !== 'all' ? ' di '.ListOwnerBookings::TABS[$tab] : '');
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return Collection<int, covariant array<string, mixed>>
     */
    private function rows(Collection $bookings, string $tab, bool $showUnits, bool $canComplete, ?Tenant $tenant): Collection
    {
        $timeRanges = $this->timeRanges->execute($bookings->all())['sessionRanges'];
        $badges = $tenant === null ? [] : $this->badges->execute((int) $tenant->id, $bookings);

        return $bookings->mapWithKeys(function (Booking $booking) use ($badges, $timeRanges, $showUnits, $tab, $canComplete, $tenant): array {
            $payment = $booking->payment;
            $hold = $payment instanceof Payment ? BookingRules::onlinePaymentHoldEnd($booking, $payment) : null;
            $amount = $this->list->paidAmount($booking);
            $badge = $badges[(int) $booking->id] ?? StatusBadge::for('booking', (string) $booking->status);
            $due = $badge === StatusBadge::for('booking', BookingState::STATUS_PENDING) ? $this->list->dueAmount($booking) : null;
            $service = $booking->layanan;

            return [$booking->id => [
                'status' => $badge,
                'time' => $timeRanges[$booking->id]->displayLabel(),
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
                'amount' => $amount === null && $due === null ? null : Rupiah::format($amount ?? $due),
                'due' => $due !== null,
                'payment_status' => $payment instanceof Payment ? $payment->status : 'Belum tercatat',
                'hold' => $tab === 'pending' && $hold !== null && $booking->created_at !== null ? [
                    'from' => $booking->created_at->getTimestampMs(), 'until' => $hold->getTimestampMs(), 'time' => $hold->copy()->setTimezone('Asia/Jakarta')->format('H.i'),
                ] : null,
                'reminder' => $tab === 'pending' && $tenant !== null ? $this->reminderUrl->execute($tenant, $booking, $payment instanceof Payment ? $payment : null, [$timeRanges[$booking->id]]) : null,
                'cancelled' => $tab === 'cancelled' ? $this->cancelReason($booking) : null,
                'waiting' => $hold ? 'Menunggu pembayaran online, berakhir '.$hold->setTimezone('Asia/Jakarta')->format('H.i').' WIB' : null,
            ]];
        });
    }

    private function cancelReason(Booking $booking): ?string
    {
        $reason = $booking->logs->sortByDesc('id')->first()?->getAttribute('description');

        return match ($reason) {
            null, '' => null,
            'Pembayaran ditutup.', 'Waktu pembayaran berakhir.' => 'Tidak dibayar sampai batas waktu',
            default => $reason,
        };
    }

    /**
     * What the customer wrote and paid for each open refund request on this page, by booking.
     *
     * @param  Collection<int, Booking>  $bookings
     * @return Collection<int, array{reason: string, amount: string}>
     */
    private function refunds(Collection $bookings): Collection
    {
        $waiting = $bookings->filter(fn (Booking $booking): bool => (bool) $booking->getAttribute('needs_refund') && $booking->idpayment !== null);
        $reasons = $waiting->isEmpty() ? collect() : RefundRequest::whereIn('idpayment', $waiting->pluck('idpayment'))->where('status', 'open')->pluck('reason', 'idpayment');

        return $waiting->mapWithKeys(fn (Booking $booking): array => [(int) $booking->id => [
            'reason' => (string) $reasons->get($booking->idpayment, ''),
            'amount' => Rupiah::format((float) ($booking->payment->jumlah ?? 0)),
        ]]);
    }
}
