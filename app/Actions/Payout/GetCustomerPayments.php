<?php

declare(strict_types=1);

namespace App\Actions\Payout;

use App\Domain\Payment\PaymentState;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\DateIs;
use App\Support\PaymentFeeLines;
use App\Support\PaymentMethodLabel;
use App\Support\Rupiah;
use App\Support\StatusBadge;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The Transaksi tab (owner-portal.md §8.12): what customers paid, split by method, and the payments per day.
 * Every total is an aggregate over the filters, never a sum of the rows on the page: a day keeps its real total
 * when only its first payments are shown. One day alone lists all its payments, 20 per page.
 */
class GetCustomerPayments
{
    public const STATUSES = [
        PaymentState::STATUS_SUKSES => 'Berhasil',
        PaymentState::STATUS_PENDING => 'Menunggu bayar',
        PaymentState::STATUS_GAGAL => 'Tidak jadi dibayar',
    ];

    private const DAYS_PER_PAGE = 7;

    private const ROWS_PER_PAGE = 20;

    private const ROWS_PER_DAY = 6;

    /** The split names at most this many methods; the smaller ones share the last place. */
    private const METHODS = 4;

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function execute(Tenant $tenant, array $filters): array
    {
        $status = is_string($filters['status'] ?? null) ? $filters['status'] : '';
        $filters = [
            'search' => is_string($filters['search'] ?? null) ? mb_substr(trim($filters['search']), 0, 100) : '',
            'status' => isset(self::STATUSES[$status]) ? $status : '',
            'from' => self::validDate($filters['from'] ?? null),
            'to' => self::validDate($filters['to'] ?? null),
        ];
        // Dates the wrong way round choose nothing: the page says so and keeps them in the fields.
        $typed = ['from' => $filters['from'], 'to' => $filters['to']];
        $reversed = $filters['from'] !== null && $filters['to'] !== null && $filters['from'] > $filters['to'];
        if ($reversed) {
            [$filters['from'], $filters['to']] = [null, null];
        }
        $oneDay = $filters['from'] !== null && $filters['from'] === $filters['to'];
        $listed = $this->payments($tenant, $filters)->when($filters['status'], fn (Builder $query, string $status) => $query->where('status', $status));

        $days = $this->days($listed, $filters, $oneDay);
        $rows = $oneDay ? (clone $listed)->with(self::relations())->latest('created_at')->latest('id')->paginate(self::ROWS_PER_PAGE)->withQueryString() : null;
        $payments = $rows ? collect($rows->items()) : $this->firstOfEachDay($listed, $days->getCollection());
        $rowsByDay = collect($this->rows($payments))->groupBy('date');

        return [
            'transactionFilters' => $filters,
            'transactionDates' => $typed + ['reversed' => $reversed],
            'transactionTotals' => $this->totals($tenant, $filters),
            'transactionPeriods' => self::periods($filters),
            'transactionPeriodLabel' => self::periodLabel($filters['from'], $filters['to']),
            'transactionPager' => $rows ?? $days,
            'transactionPagerNoun' => $rows ? 'transaksi' : 'hari',
            'transactionDays' => $days->getCollection()->map(function (array $day) use ($rowsByDay, $rows): array {
                /** @var Collection<int, array<string, mixed>> $shown */
                $shown = $rowsByDay->get($day['date'], collect());

                return $day + ['rows' => $shown, 'more' => $rows ? 0 : $day['payments'] - $shown->count()];
            }),
        ];
    }

    /**
     * @param  array{search: string, status: string, from: ?string, to: ?string}  $filters
     * @return Builder<Payment>
     */
    private function payments(Tenant $tenant, array $filters): Builder
    {
        return Payment::where('idtenant', $tenant->id)
            ->where('tipe', PaymentState::TIPE_BOOKING)
            ->whereNotNull('created_at')
            ->when($filters['from'], fn (Builder $query, string $from) => $query->where(DateIs::from('created_at', $from)))
            ->when($filters['to'], fn (Builder $query, string $to) => $query->where(DateIs::until('created_at', $to)))
            ->when($filters['search'], function (Builder $query, string $search) use ($tenant): void {
                $term = '%'.$search.'%';
                $matchingPayments = DB::table('bookings')->select('bookings.idpayment')->whereNotNull('bookings.idpayment')->where('bookings.idtenant', $tenant->id)
                    ->where(fn (QueryBuilder $details) => $details->whereLike('booking_code', $term)->orWhereLike('namapelanggan', $term));
                $query->where(fn (Builder $matching) => $matching->whereLike('order_id', $term)
                    ->orWhereLike('nama_pembayar', $term)
                    ->orWhereIn('id', $matchingPayments));
            });
    }

    /**
     * Money and numbers for the band above the list. They follow the search and the dates; the chosen status only narrows the list.
     *
     * @param  array{search: string, status: string, from: ?string, to: ?string}  $filters
     * @return array{paid: string, counts: array<string, int>, refunded: ?string, methods: list<array{label: string, count: int, amount: string, share: float}>}
     */
    private function totals(Tenant $tenant, array $filters): array
    {
        $payments = $this->payments($tenant, $filters);
        $groups = (clone $payments)->toBase()->select('status', 'metode')->selectRaw('COUNT(*) AS payments, SUM(jumlah) AS amount')->groupBy('status', 'metode')->get();
        $paid = $groups->where('status', PaymentState::STATUS_SUKSES);
        $total = (float) $paid->sum('amount');
        $refunded = (float) Refund::whereIn('payment_id', (clone $payments)->select('id'))->sum('jumlah');

        $methods = $paid
            ->groupBy(fn (object $row): string => PaymentMethodLabel::for($row->metode) ?? 'Tidak tercatat')
            ->map(fn (Collection $rows, string $label): array => ['label' => $label, 'count' => (int) $rows->sum('payments'), 'amount' => (float) $rows->sum('amount')])
            ->sortByDesc('amount')->values();
        if ($methods->count() > self::METHODS) {
            $rest = $methods->slice(self::METHODS - 1);
            $methods = $methods->take(self::METHODS - 1)->push(['label' => 'Cara lain', 'count' => $rest->sum('count'), 'amount' => $rest->sum('amount')]);
        }

        return [
            'paid' => Rupiah::format($total),
            'counts' => array_map(fn (string $status): int => (int) $groups->where('status', $status)->sum('payments'), array_combine(array_keys(self::STATUSES), array_keys(self::STATUSES))),
            'refunded' => $refunded > 0 ? Rupiah::format($refunded) : null,
            'methods' => $methods->map(fn (array $method): array => ['amount' => Rupiah::format($method['amount']), 'share' => $total > 0 ? round($method['amount'] / $total * 100, 2) : 0.0] + $method)->all(),
        ];
    }

    /**
     * The days with payments, newest first, each with the total of the whole day.
     *
     * @param  Builder<Payment>  $listed
     * @param  array{search: string, status: string, from: ?string, to: ?string}  $filters
     * @return LengthAwarePaginator<int, mixed>
     */
    private function days(Builder $listed, array $filters, bool $oneDay): LengthAwarePaginator
    {
        $dated = (clone $listed)->toBase()->selectRaw('DATE(created_at) AS day, status, jumlah');
        $byStatus = fn (string $what): string => "SUM(CASE WHEN status = ? THEN {$what} ELSE 0 END)";
        [$paid, $waiting, $failed] = [PaymentState::STATUS_SUKSES, PaymentState::STATUS_PENDING, PaymentState::STATUS_GAGAL];

        /** @var LengthAwarePaginator<int, object> $days */
        $days = DB::query()->fromSub($dated, 'dated')->select('day')
            ->selectRaw('COUNT(*) AS payments, SUM(jumlah) AS amount')
            ->selectRaw("{$byStatus('1')} AS paid_count, {$byStatus('jumlah')} AS paid_amount, {$byStatus('1')} AS waiting_count, {$byStatus('1')} AS failed_count", [$paid, $paid, $waiting, $failed])
            ->groupBy('day')->orderByDesc('day')->paginate(self::DAYS_PER_PAGE, ['*'], 'page', $oneDay ? 1 : null);

        return $days->withQueryString()->through(function (object $day) use ($filters): array {
            $moment = CarbonImmutable::parse((string) $day->day, 'Asia/Jakarta');
            $isPaid = (int) $day->paid_count > 0;

            return self::dayName($moment) + [
                'date' => $moment->toDateString(),
                'payments' => (int) $day->payments,
                'isPaid' => $isPaid,
                // Without a paid one, the amount is what was asked, not what came in.
                'amount' => Rupiah::format($isPaid ? $day->paid_amount : $day->amount),
                'summary' => collect([
                    (int) $day->paid_count > 0 ? $day->paid_count.' pembayaran' : null,
                    (int) $day->waiting_count > 0 ? $day->waiting_count.' menunggu' : null,
                    (int) $day->failed_count > 0 ? $day->failed_count.' tidak jadi' : null,
                ])->filter()->implode(', '),
                'href' => route('owner.payments', array_filter(['tab' => 'transaksi', 'search' => $filters['search'], 'status' => $filters['status'], 'from' => $moment->toDateString(), 'to' => $moment->toDateString()])),
            ];
        });
    }

    /**
     * @param  Builder<Payment>  $listed
     * @param  Collection<int, mixed>  $days
     * @return Collection<int, Payment>
     */
    private function firstOfEachDay(Builder $listed, Collection $days): Collection
    {
        if ($days->isEmpty()) {
            return collect();
        }

        $numbered = (clone $listed)->toBase()
            ->where(DateIs::between('created_at', $days->min('date'), $days->max('date')))
            ->selectRaw('id, ROW_NUMBER() OVER (PARTITION BY DATE(created_at) ORDER BY created_at DESC, id DESC) AS place');

        return Payment::whereIn('id', DB::query()->fromSub($numbered, 'numbered')->where('place', '<=', self::ROWS_PER_DAY)->select('id'))
            ->with(self::relations())->latest('created_at')->latest('id')->get()->toBase();
    }

    /** @return list<string> */
    private static function relations(): array
    {
        return ['bookings:id,idpayment,idlayanan,booking_code,namapelanggan', 'bookings.layanan:id,namalayanan,image_url'];
    }

    /**
     * @param  Collection<int, Payment>  $payments
     * @return array<int, array<string, mixed>>
     */
    private function rows(Collection $payments): array
    {
        /** @var Collection<int, float> $refunded */
        $refunded = Refund::whereIn('payment_id', $payments->pluck('id'))->selectRaw('payment_id, SUM(jumlah) AS total')->groupBy('payment_id')->pluck('total', 'payment_id');

        return $payments->map(function (Payment $payment) use ($refunded): array {
            $bookings = $payment->bookings;
            $first = $bookings->first();
            $refund = (float) ($refunded[$payment->id] ?? 0);
            [$label, $tone] = StatusBadge::for('payment', (string) $payment->status);
            $label = self::STATUSES[(string) $payment->status];

            return [
                'orderId' => (string) ($payment->order_id ?: 'PAY-'.$payment->id),
                'date' => $payment->created_at?->timezone('Asia/Jakarta')->toDateString(),
                'clock' => $payment->created_at?->timezone('Asia/Jakarta')->format('H.i'),
                'picture' => $first instanceof Booking && $first->layanan instanceof Service ? $first->layanan->picture_url : null,
                'customer' => (string) ($first->namapelanggan ?? $payment->nama_pembayar ?: 'Tanpa nama'),
                'service' => $bookings->map(fn ($booking): string => (string) ($booking->layanan->namalayanan ?? ''))->filter()->unique()->implode(', ') ?: 'Tanpa booking',
                'bookingCode' => (string) ($first->booking_code ?? ''),
                'bookingPanel' => $first instanceof Booking && filled($first->booking_code) ? route('owner.bookings.panel', $first->id) : null,
                'bookingHref' => $first instanceof Booking ? route('owner.bookings', ['panel' => $first->id]) : null,
                'amount' => Rupiah::format($payment->jumlah),
                'balance' => PaymentFeeLines::for($payment),
                'method' => PaymentMethodLabel::for($payment->metode) ?? 'Belum dipilih',
                'paid' => $payment->status === PaymentState::STATUS_SUKSES,
                // An unpaid booking is no danger: only the money did not come.
                'status' => ['label' => $label, 'tone' => $tone === 'danger' ? 'neutral' : $tone],
                'refund' => $refund > 0 ? 'Refund '.Rupiah::format($refund) : null,
            ];
        })->all();
    }

    /**
     * "Kemarin, Minggu, 27 Des" for the last week by name; an older day by its date.
     *
     * @return array{title: string, subtitle: string}
     */
    private static function dayName(CarbonInterface $day): array
    {
        $day = $day->locale('id');
        $date = $day->translatedFormat($day->isCurrentYear() ? 'j M' : 'j M Y');
        $weekday = $day->translatedFormat('l');

        return match (true) {
            $day->isToday() => ['title' => 'Hari ini', 'subtitle' => $weekday.', '.$date],
            $day->isYesterday() => ['title' => 'Kemarin', 'subtitle' => $weekday.', '.$date],
            $day->isPast() && $day->diffInDays(now('Asia/Jakarta')->startOfDay()) < 7 => ['title' => $weekday, 'subtitle' => $date],
            default => ['title' => $date, 'subtitle' => $weekday],
        };
    }

    /**
     * Ready-made periods beside the two date fields.
     *
     * @param  array{search: string, status: string, from: ?string, to: ?string}  $filters
     * @return list<array{label: string, href: string, active: bool}>
     */
    private static function periods(array $filters): array
    {
        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $lastMonth = $today->subMonthNoOverflow();

        return array_map(function (array $period) use ($filters): array {
            [$label, $from, $to] = $period;
            [$from, $to] = [$from?->toDateString(), $to?->toDateString()];

            return [
                'label' => $label,
                'href' => route('owner.payments', array_filter(['tab' => 'transaksi', 'search' => $filters['search'], 'status' => $filters['status'], 'from' => $from, 'to' => $to])),
                'active' => $filters['from'] === $from && $filters['to'] === $to,
            ];
        }, [
            ['Semua tanggal', null, null],
            ['Hari ini', $today, $today],
            ['7 hari terakhir', $today->subDays(6), $today],
            ['Bulan ini', $today->startOfMonth(), $today->endOfMonth()],
            ['Bulan lalu', $lastMonth->startOfMonth(), $lastMonth->endOfMonth()],
        ]);
    }

    private static function periodLabel(?string $from, ?string $to): string
    {
        $write = function (string $date): string {
            $day = CarbonImmutable::parse($date, 'Asia/Jakarta')->locale('id');

            return $day->translatedFormat($day->isCurrentYear() ? 'j M' : 'j M Y');
        };

        return match (true) {
            $from !== null && $from === $to => $write($from),
            $from !== null && $to !== null => $write($from).' sampai '.$write($to),
            $from !== null => 'Mulai '.$write($from),
            $to !== null => 'Sampai '.$write($to),
            default => 'Semua tanggal',
        };
    }

    private static function validDate(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)) {
            return null;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $value : null;
    }
}
