<?php

namespace App\Actions\Booking;

use App\Domain\Booking\BookingPricing;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Booking\BookingTimeRange;
use App\Domain\Booking\LapsedBooking;
use App\Domain\Payment\PaymentState;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Tenant;
use App\Rules\PhoneNumber;
use App\Support\DateIs;
use App\Support\LikePattern;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class ListOwnerBookings
{
    /** The tabs of the owner Booking page; `paid` and `today` stay reachable by link only. */
    public const TABS = [
        'action' => 'Perlu tindakan', 'upcoming' => 'Mendatang', 'pending' => 'Menunggu bayar',
        'completed' => 'Selesai', 'cancelled' => 'Dibatalkan', 'all' => 'Semua',
    ];

    /**
     * Perlu tindakan opens first (BQ-162, prototype); a search or a filter without a tab looks in Semua.
     *
     * @param  array<string, mixed>  $filters
     */
    public function selectedTab(array $filters): string
    {
        $tab = $filters['tab'] ?? $filters['status'] ?? ($this->narrows($filters) ? 'all' : 'action');

        return isset(self::TABS[$tab]) || in_array($tab, ['paid', 'today'], true) ? $tab : 'all';
    }

    /**
     * Whether a search or a filter leaves bookings out of the list.
     *
     * @param  array<string, mixed>  $filters
     */
    public function narrows(array $filters): bool
    {
        return collect(['katakunci', 'from', 'to', 'service', 'source'])->contains(fn (string $key): bool => filled($filters[$key] ?? null));
    }

    /** Mendatang and Menunggu bayar start with the nearest session, Semua with today; the others with the latest. */
    public static function defaultSort(string $tab): string
    {
        return match ($tab) {
            'upcoming', 'pending' => 'asc',
            'all' => 'near',
            default => 'desc',
        };
    }

    /**
     * `near`: today and what comes next, then the past from the latest day back.
     *
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    public function sort(Builder $query, string $sort): Builder
    {
        if ($sort === 'near') {
            $today = Carbon::now('Asia/Jakarta')->toDateString();
            $query->orderByRaw('CASE WHEN bookings.tanggalbooking >= ? THEN 0 ELSE 1 END', [$today])
                ->orderByRaw('CASE WHEN bookings.tanggalbooking >= ? THEN bookings.tanggalbooking END', [$today])
                ->orderByRaw('CASE WHEN bookings.tanggalbooking >= ? THEN bookings.jam END', [$today]);
        }
        $direction = $sort === 'asc' ? 'asc' : 'desc';

        return $query->orderBy('bookings.tanggalbooking', $direction)->orderBy('bookings.jam', $direction)->orderBy('bookings.id');
    }

    /** @param array<string, mixed> $filters
     * @return Builder<Booking>
     */
    public function query(?Tenant $tenant, array $filters): Builder
    {
        $keyword = trim((string) ($filters['katakunci'] ?? ''));
        $phone = PhoneNumber::searchKey($keyword);
        $query = Booking::query()->with([
            'layanan' => fn (BelongsTo $service) => $service->where('services.idtenant', $tenant?->id),
            'staff' => fn (BelongsTo $staff) => $staff->where('staff.idtenant', $tenant?->id),
            'payment' => fn (BelongsTo $payment) => $payment->where('payments.idtenant', $tenant?->id),
        ]);
        if ($tenant === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('bookings.idtenant', $tenant->id)
            ->when($keyword !== '', fn (Builder $rows) => $rows->where(function (Builder $search) use ($keyword, $phone): void {
                foreach (['booking_code', 'namapelanggan', 'email', 'nomorhp'] as $column) {
                    $search->orWhereLike($column, LikePattern::contains($keyword));
                }
                if ($phone !== null) {
                    $search->orWhereLike('nomorhp', '%'.$phone.'%');
                }
            }))
            ->when($filters['from'] ?? null, fn (Builder $rows, string $from) => $rows->where(DateIs::from('tanggalbooking', $from)))
            ->when($filters['to'] ?? null, fn (Builder $rows, string $to) => $rows->where(DateIs::until('tanggalbooking', $to)))
            ->when($filters['service'] ?? null, fn (Builder $rows, int $service) => $rows->where('idlayanan', $service))
            ->when(($filters['source'] ?? null) === 'walkin', fn (Builder $rows) => $rows->whereHas('payment', fn (Builder $payment) => $payment->where('payments.idtenant', $tenant->id)->whereLike('order_id', 'WLK-%')))
            ->when(($filters['source'] ?? null) === 'online', fn (Builder $rows) => $rows->whereDoesntHave('payment', fn (Builder $payment) => $payment->where('payments.idtenant', $tenant->id)->whereLike('order_id', 'WLK-%')));
    }

    /** @param Builder<Booking> $query
     * @return Builder<Booking>
     */
    public function tab(Builder $query, ?Tenant $tenant, string $tab, bool $canReview): Builder
    {
        return match ($tab) {
            'action' => $tenant === null ? $query->whereRaw('1 = 0') : $query->whereIn('bookings.id', self::idList(array_reduce($this->actionIds($tenant, $canReview),
                fn (?QueryBuilder $all, QueryBuilder $ids): QueryBuilder => $all === null ? $ids : $all->unionAll($ids)))),
            // Every confirmed session that is not over, the one that runs now included: over means "Perlu tindakan".
            'upcoming' => $tenant === null ? $query->whereRaw('1 = 0') : $query->where('bookings.status', BookingState::STATUS_PAID)
                ->where(DateIs::from('bookings.tanggalbooking', Carbon::now('Asia/Jakarta')))
                ->whereNotIn('bookings.id', self::idList($this->actionIds($tenant, false)['needs_outcome'])),
            'completed' => $query->whereIn('status', ['completed', 'no_show']),
            'today' => $query->where(DateIs::on('tanggalbooking', Carbon::now('Asia/Jakarta'))),
            // T-38: "Menunggu bayar" lists what can still be paid, the same pending bookings whose slot is
            // held that Beranda counts; an expired hold waits for bookings:expire-payments under "Dibatalkan".
            'pending' => BookingRules::applyOccupiesSlotCondition($query->where('bookings.status', BookingState::STATUS_PENDING)),
            'cancelled' => $query->where(fn (Builder $rows) => $rows->where('bookings.status', BookingState::STATUS_CANCELLED)
                ->orWhere(fn (Builder $lapsed) => $lapsed->where('bookings.status', BookingState::STATUS_PENDING)
                    // Paid after its hold ended: not cancelled, so it is not here.
                    ->whereNotIn('bookings.id', LapsedBooking::exclude(DB::table('bookings')->select('bookings.id')
                        ->where('bookings.idtenant', $tenant?->id)->where('bookings.status', BookingState::STATUS_PENDING))))),
            'paid' => $query->where('status', $tab),
            default => $query,
        };
    }

    /**
     * The bookings behind each reason of "Perlu tindakan", as id lists: a few index lookups instead of one check
     * per booking of the business (BQ-199).
     *
     * @return array<string, QueryBuilder>
     */
    private function actionIds(Tenant $tenant, bool $canReview): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $date = $now->toDateString();
        $paid = fn (): QueryBuilder => DB::table('bookings as ended')->select('ended.id')
            ->where('ended.idtenant', $tenant->id)->where('ended.status', BookingState::STATUS_PAID);
        $endedToday = $paid()->where(DateIs::on('ended.tanggalbooking', $date))
            ->join('schedules', fn ($join) => $join->on('schedules.id', '=', 'ended.idschedule')->on('schedules.idtenant', '=', 'ended.idtenant'))
            // A session that runs past midnight has not ended on its own date
            ->whereColumn('schedules.jam_selesai', '>=', 'schedules.jam_mulai')
            ->where('schedules.jam_selesai', '<', $now->format('H:i:s'));

        $ids = ['needs_outcome' => $paid()->where(DateIs::before('ended.tanggalbooking', $date))->unionAll($endedToday)];
        if ($canReview) {
            $ids['needs_refund'] = DB::table('refund_requests')->select('refunded.id')
                ->join('bookings as refunded', fn ($join) => $join->on('refunded.idpayment', '=', 'refund_requests.idpayment')->on('refunded.idtenant', '=', 'refund_requests.idtenant'))
                ->where('refund_requests.idtenant', $tenant->id)->where('refund_requests.status', 'open');
            $ids['needs_cancellation'] = DB::table('booking_cancellation_requests')->select('booking_id as id')
                ->where('idtenant', $tenant->id)->where('status', 'pending');
        }

        return $ids;
    }

    /** A derived table is read once; a bare union inside IN would run again for every booking. */
    private static function idList(QueryBuilder $ids): QueryBuilder
    {
        return DB::query()->fromSub($ids, 'action_bookings')->select('id');
    }

    /**
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    public function withActionReasons(Builder $query, ?Tenant $tenant, bool $canReview): Builder
    {
        $query->select('bookings.*');
        foreach ($tenant === null ? [] : $this->actionIds($tenant, $canReview) as $reason => $ids) {
            $ids = self::idList($ids);
            $query->selectRaw('bookings.id IN ('.$ids->toSql().') AS '.$reason, $ids->getBindings());
        }

        return $query;
    }

    /** @return list<string> */
    public function reasons(Booking $booking): array
    {
        return array_values(array_filter([
            $booking->getAttribute('needs_refund') ? 'Permintaan refund menunggu keputusan' : null,
            $booking->getAttribute('needs_cancellation') ? 'Permintaan pembatalan dari Kasir' : null,
            $booking->getAttribute('needs_outcome') ? 'Sesi berakhir, hasil belum ditandai' : null,
        ]));
    }

    /** @return LengthAwarePaginator<int, stdClass> */
    public function cancellationRequests(Tenant $tenant): LengthAwarePaginator
    {
        return $this->pendingCancellationRequests($tenant)
            ->join('bookings', fn ($join) => $join->on('bookings.id', '=', 'requests.booking_id')->on('bookings.idtenant', '=', 'requests.idtenant'))
            ->leftJoin('services', fn ($join) => $join->on('services.id', '=', 'bookings.idlayanan')->on('services.idtenant', '=', 'requests.idtenant'))
            ->leftJoin('schedules', fn ($join) => $join->on('schedules.id', '=', 'bookings.idschedule')->on('schedules.idtenant', '=', 'requests.idtenant'))
            ->paginate(10, ['requests.id', 'requests.booking_id', 'requests.reason', 'bookings.booking_code', 'bookings.namapelanggan', 'bookings.idpayment',
                'bookings.tanggalbooking', 'bookings.jam', 'schedules.jam_mulai', 'schedules.jam_selesai', 'users.namalengkap as requester', 'services.namalayanan as service'],
                pageName: 'permintaan')
            ->withQueryString()
            ->through(function (stdClass $item) use ($tenant): stdClass {
                $item->consequence = $this->cancelConsequence($tenant, $item);
                $date = Carbon::parse($item->tanggalbooking);
                $range = $item->jam_mulai !== null && $item->jam_selesai !== null
                    ? BookingTimeRange::forSlot($date->toDateString(), $item->jam_mulai, $item->jam_selesai)
                    : BookingTimeRange::withoutSlot($date->toDateString(), (string) $item->jam);
                $item->session = $date->locale('id')->translatedFormat('j M Y').' · '.$range->displayLabel().' WIB';

                return $item;
            });
    }

    /** @param array<int, int|string> $bookingIds
     * @return Collection<int, stdClass>
     */
    public function cancellationRequestsForBookings(Tenant $tenant, array $bookingIds): Collection
    {
        if ($bookingIds === []) {
            return collect();
        }

        return $this->pendingCancellationRequests($tenant)->whereIn('requests.booking_id', $bookingIds)
            ->join('bookings', fn ($join) => $join->on('bookings.id', '=', 'requests.booking_id')->on('bookings.idtenant', '=', 'requests.idtenant'))
            ->get(['requests.id', 'requests.booking_id', 'requests.reason', 'bookings.namapelanggan', 'bookings.idpayment', 'users.namalengkap as requester'])
            ->each(function (stdClass $item) use ($tenant): void {
                $item->consequence = $this->cancelConsequence($tenant, $item);
            })->keyBy('booking_id');
    }

    private function cancelConsequence(Tenant $tenant, stdClass $item): string
    {
        return GetOwnerBookingPanel::cancelConsequence($item->idpayment === null ? null : Payment::where('idtenant', $tenant->id)->find($item->idpayment));
    }

    private function pendingCancellationRequests(Tenant $tenant): QueryBuilder
    {
        return DB::table('booking_cancellation_requests as requests')
            ->leftJoin('tenant_members', fn ($join) => $join->on('tenant_members.iduser', '=', 'requests.requested_by')->on('tenant_members.idtenant', '=', 'requests.idtenant'))
            ->leftJoin('users', 'users.id', '=', 'tenant_members.iduser')
            ->where('requests.idtenant', $tenant->id)->where('requests.status', 'pending')->orderBy('requests.id');
    }

    /** Bookings the team records itself carry an order number that starts with `WLK-`. */
    public static function sourceLabel(mixed $payment): string
    {
        return $payment instanceof Payment && str_starts_with((string) $payment->order_id, 'WLK-') ? 'Dicatat tim Anda' : 'Online';
    }

    public function paidAmount(Booking $booking): ?int
    {
        $payment = $booking->payment;
        if (! $payment instanceof Payment || $payment->status !== PaymentState::STATUS_SUKSES) {
            return null;
        }

        return $this->slotAmount($booking, $payment);
    }

    /** What the customer still has to pay for this slot, or null when nothing is open. */
    public function dueAmount(Booking $booking): ?int
    {
        $payment = $booking->payment;

        return $booking->status === BookingState::STATUS_PENDING && $payment instanceof Payment && $payment->status === PaymentState::STATUS_PENDING
            ? $this->slotAmount($booking, $payment) : null;
    }

    private function slotAmount(Booking $booking, Payment $payment): int
    {
        // One slot: the payment itself, add-ons and promo included (AC-BKG-02). Several slots share one payment, so each row shows its share of it.
        $sharesPayment = count($payment->price_breakdown['lines'] ?? []) > 1;

        return ($sharesPayment ? BookingPricing::paidSlotAmount($payment, (int) $booking->idschedule) : null) ?? (int) $payment->jumlah;
    }
}
