<?php

declare(strict_types=1);

namespace App\Actions\Payout;

use App\Domain\Payment\PaymentRules;
use App\Domain\Payment\PaymentState;
use App\Domain\Payout\PayoutEligibility;
use App\Domain\Payout\PayoutState;
use App\Domain\Subscription\EntitlementRules;
use App\Models\Booking;
use App\Models\OwnerPayout;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantPayoutAccount;
use App\Models\User;
use App\Support\DateIs;
use App\Support\PaymentFeeLines;
use App\Support\PaymentMethodLabel;
use App\Support\Rupiah;
use App\Support\StatusBadge;
use App\Support\TenantContext;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The Pembayaran page (owner-portal.md §8.12): Saldo & pencairan, Transaksi, Rekening and Cara kerja. Only the active tab's lists are loaded. Balance changes stay in the existing payout,
 * payment lifecycle and ledger actions; this only reads.
 */
class GetPaymentsPage
{
    public const TABS = [
        'saldo' => 'Saldo & pencairan',
        'transaksi' => 'Transaksi',
        'rekening' => 'Rekening',
        'cara' => 'Cara kerja',
    ];

    public function __construct(private GetBalanceLedger $getBalanceLedger) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function execute(Tenant $tenant, User $user, ?string $tab, array $filters = []): array
    {
        app(TenantContext::class)->setTenantId($tenant->id);

        $tab = $tab === 'pengaturan' ? 'cara' : $tab;
        $activeTab = array_key_exists((string) $tab, self::TABS) ? (string) $tab : 'saldo';
        $accounts = TenantPayoutAccount::where('idtenant', $tenant->id)->orderByDesc('is_default')->latest()->get();
        $eligibilityReasons = PayoutEligibility::reasons($tenant, $user);
        $transactionStatuses = [
            PaymentState::STATUS_SUKSES => 'Berhasil',
            PaymentState::STATUS_PENDING => 'Menunggu pembayaran',
            PaymentState::STATUS_GAGAL => 'Gagal',
        ];
        $status = is_string($filters['status'] ?? null) ? $filters['status'] : '';
        $transactionFilters = [
            'search' => is_string($filters['search'] ?? null) ? mb_substr(trim($filters['search']), 0, 100) : '',
            'status' => isset($transactionStatuses[$status]) ? $status : '',
            'from' => self::validDate($filters['from'] ?? null),
            'to' => self::validDate($filters['to'] ?? null),
        ];

        $page = [
            'activeTab' => $activeTab,
            'summary' => $this->summary($tenant),
            'accounts' => $accounts,
            'maxAccounts' => (int) config('payouts.max_accounts', 3),
            'eligibilityReasons' => $eligibilityReasons,
            'payoutRules' => $this->payoutRules($tenant),
            'requestKey' => (string) Str::uuid(),
        ];

        return $page + match ($activeTab) {
            'transaksi' => [
                'transactions' => $this->transactions($tenant, 20, $transactionFilters),
                'transactionFilters' => $transactionFilters,
                'transactionStatuses' => $transactionStatuses,
            ],
            'saldo' => [
                'ledger' => $ledger = $this->getBalanceLedger->execute($tenant),
                'ledgerBookings' => $this->ledgerBookings($ledger['rows']),
                'runningPayout' => $running = $this->runningPayout($tenant),
                'explanation' => $this->explanation($tenant),
                'payouts' => OwnerPayout::where('idtenant', $tenant->id)->with('payoutAccount')
                    // The one on its way has its own block with the stages.
                    ->when($running, fn (Builder $query): Builder => $query->whereKeyNot($running['id']))
                    ->latest('requested_at')->latest('id')->paginate(15, ['*'], 'pencairan')->withQueryString()
                    ->through(fn (OwnerPayout $payout): array => $this->payoutRow($payout)),
            ],
            'cara' => ['explanation' => $this->explanation($tenant)],
            default => [],
        };
    }

    private static function validDate(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)) {
            return null;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $value : null;
    }

    /**
     * @return array{available: float, inProcess: float, withdrawn: float, counts: array<string, int>}
     */
    private function summary(Tenant $tenant): array
    {
        $payouts = OwnerPayout::where('idtenant', $tenant->id);
        $bookingPayments = Payment::where('idtenant', $tenant->id)->where('tipe', PaymentState::TIPE_BOOKING);

        return [
            'available' => (float) $tenant->saldo_platform,
            'inProcess' => (float) (clone $payouts)->whereIn('status', [PayoutState::PENDING, PayoutState::APPROVED])->sum('jumlah'),
            'withdrawn' => (float) (clone $payouts)->where('status', PayoutState::SUCCESS)->sum('jumlah'),
            'counts' => [
                'sukses' => (clone $bookingPayments)->where('status', PaymentState::STATUS_SUKSES)->count(),
                'pending' => (clone $bookingPayments)->where('status', PaymentState::STATUS_PENDING)->count(),
                'gagal' => (clone $bookingPayments)->where('status', PaymentState::STATUS_GAGAL)->count(),
                'refund' => Refund::whereIn('payment_id', (clone $bookingPayments)->select('id'))->distinct()->count('payment_id'),
            ],
        ];
    }

    /**
     * Customer payments with their booking, service and refunded amount.
     *
     * @param  array{search?: string, status?: string, from?: ?string, to?: ?string}  $filters
     * @return LengthAwarePaginator<int, mixed>
     */
    private function transactions(Tenant $tenant, int $perPage, array $filters): LengthAwarePaginator
    {
        $payments = Payment::where('idtenant', $tenant->id)
            ->where('tipe', PaymentState::TIPE_BOOKING)
            ->when($filters['status'] ?? '', fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->where(DateIs::from('created_at', $from)))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->where(DateIs::until('created_at', $to)))
            ->when($filters['search'] ?? '', function (Builder $query, string $search) use ($tenant): void {
                $term = '%'.$search.'%';
                $matchBooking = fn (string $id): QueryBuilder => DB::table('bookings')->select($id)->where('bookings.idtenant', $tenant->id)
                    ->where(fn (QueryBuilder $details) => $details->whereLike('booking_code', $term)->orWhereLike('namapelanggan', $term));
                $query->where(fn (Builder $matching) => $matching->whereLike('order_id', $term)
                    ->orWhereLike('nama_pembayar', $term)
                    ->orWhereIn('id', $matchBooking('bookings.idpayment')->whereNotNull('bookings.idpayment'))
                    ->orWhereIn('idbooking', $matchBooking('bookings.id')));
            })
            ->with(['bookings:id,idpayment,idlayanan,booking_code,namapelanggan', 'bookings.layanan:id,namalayanan,image_url', 'booking:id,idlayanan,booking_code,namapelanggan', 'booking.layanan:id,namalayanan,image_url'])
            ->latest('created_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        /** @var Collection<int, float> $refunded */
        $refunded = Refund::whereIn('payment_id', $payments->getCollection()->pluck('id'))
            ->selectRaw('payment_id, SUM(jumlah) AS total')
            ->groupBy('payment_id')
            ->pluck('total', 'payment_id');

        return $payments->through(function (Payment $payment) use ($refunded): array {
            $bookings = $payment->bookings->isNotEmpty() ? $payment->bookings : collect([$payment->booking])->filter();
            $first = $bookings->first();
            $refund = (float) ($refunded[$payment->id] ?? 0);

            return [
                'orderId' => (string) ($payment->order_id ?: 'PAY-'.$payment->id),
                'clock' => $payment->created_at?->timezone('Asia/Jakarta')->format('H.i') ?? '—',
                'day' => $payment->created_at ? self::day($payment->created_at) : '',
                'picture' => $first instanceof Booking && $first->layanan instanceof Service ? $first->layanan->picture_url : null,
                'customer' => (string) ($first->namapelanggan ?? '-'),
                'service' => $bookings->map(fn ($booking): string => (string) ($booking->layanan->namalayanan ?? ''))->filter()->unique()->implode(', ') ?: '-',
                'bookingCode' => (string) ($first->booking_code ?? ''),
                'bookingPanel' => $first instanceof Booking && filled($first->booking_code) ? route('owner.bookings.panel', $first->id) : null,
                'bookingHref' => $first instanceof Booking ? route('owner.bookings', ['panel' => $first->id]) : null,
                'amount' => Rupiah::format($payment->jumlah),
                'balance' => PaymentFeeLines::for($payment),
                'method' => PaymentMethodLabel::for($payment->metode) ?? '-',
                'status' => array_combine(['label', 'tone'], StatusBadge::for('payment', (string) $payment->status)),
                'refund' => $refund > 0 ? 'Refund '.Rupiah::format($refund) : null,
            ];
        });
    }

    /** "Hari ini", "Kemarin" or the date, with the year only when it is another year. */
    private static function day(CarbonInterface $moment): string
    {
        $day = $moment->timezone('Asia/Jakarta')->locale('id');

        return match (true) {
            $day->isToday() => 'Hari ini',
            $day->isYesterday() => 'Kemarin',
            default => $day->translatedFormat($day->isCurrentYear() ? 'j M' : 'j M Y'),
        };
    }

    /**
     * The customer and service behind each booking movement of the ledger page, by booking code.
     *
     * @param  LengthAwarePaginator<int, object>  $rows
     * @return Collection<string, array{customer: string, service: string, picture: string|null, panel: string}>
     */
    private function ledgerBookings(LengthAwarePaginator $rows): Collection
    {
        $bookings = Booking::whereIn('booking_code', collect($rows->items())->pluck('booking_code')->filter()->unique())
            ->with('layanan:id,namalayanan,image_url')
            ->get(['id', 'idlayanan', 'booking_code', 'namapelanggan']);
        $people = [];
        foreach ($bookings as $booking) {
            $service = $booking->layanan instanceof Service ? $booking->layanan : null;
            $people[(string) $booking->booking_code] = [
                'customer' => (string) $booking->namapelanggan,
                'service' => (string) $service?->namalayanan,
                'picture' => $service?->picture_url,
                'panel' => route('owner.bookings.panel', $booking->id),
            ];
        }

        return collect($people);
    }

    /**
     * The newest payout that is not finished, and how many more are open.
     *
     * @return array<string, mixed>|null
     */
    private function runningPayout(Tenant $tenant): ?array
    {
        $open = OwnerPayout::where('idtenant', $tenant->id)->whereIn('status', [PayoutState::PENDING, PayoutState::APPROVED]);
        $payout = (clone $open)->with('payoutAccount')->latest('requested_at')->latest('id')->first();

        return $payout === null ? null : $this->payoutRow($payout) + ['others' => $open->count() - 1];
    }

    /**
     * @return array<string, mixed>
     */
    private function payoutRow(OwnerPayout $payout): array
    {
        $status = (string) $payout->status;
        $account = $payout->payoutAccount;

        return [
            'id' => (int) $payout->id,
            'requestedAt' => ($payout->requested_at ?? $payout->created_at)?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H.i'),
            'amount' => Rupiah::format($payout->jumlah),
            'account' => trim(($payout->bank_nama ?? '-').' '.($account instanceof TenantPayoutAccount ? $account->masked_number : '••••'.substr((string) $payout->nomor_rekening, -4))),
            // An open payout is named after the stage it reached, the same words as the stages below.
            'label' => match ($status) {
                PayoutState::PENDING => 'Diajukan',
                PayoutState::APPROVED => 'Disetujui',
                default => PayoutState::ownerLabel($status),
            },
            'tone' => PayoutState::ownerTone($status),
            // Stages diajukan → disetujui → ditransfer (§8.12).
            'stages' => [
                ['label' => 'Diajukan', 'done' => true, 'at' => $this->stageTime($payout->requested_at ?? $payout->created_at)],
                ['label' => 'Disetujui', 'done' => $payout->approved_at !== null || $status === PayoutState::SUCCESS || $status === PayoutState::FAILED, 'at' => $this->stageTime($payout->approved_at)],
                ['label' => 'Ditransfer', 'done' => $status === PayoutState::SUCCESS, 'at' => $status === PayoutState::SUCCESS ? $this->stageTime($payout->processed_at) : null],
            ],
            'rejectionReason' => $payout->rejection_reason,
            'reference' => $payout->transfer_reference,
            'proofUrl' => $payout->proof_path ? route('owner.payouts.proof', $payout->id) : null,
        ];
    }

    private function stageTime(mixed $moment): ?string
    {
        return $moment instanceof CarbonInterface ? self::day($moment).' '.$moment->timezone('Asia/Jakarta')->format('H.i') : null;
    }

    /**
     * @return array{min: int, cap: int|null}
     */
    private function payoutRules(Tenant $tenant): array
    {
        $cap = config('payouts.max_amount_per_request');

        return ['min' => (int) config('payouts.min_amount', 10000), 'cap' => $cap === null ? null : (int) $cap];
    }

    /**
     * @return array<string, mixed>
     */
    private function explanation(Tenant $tenant): array
    {
        $platformFee = EntitlementRules::platformFee(Subscription::currentFor((int) $tenant->id));

        return [
            'providerFeePercent' => str_replace('.', ',', (string) config('payment.provider_fee_percent')),
            'platformFee' => $platformFee > 0 ? Rupiah::format($platformFee).' per pembayaran online' : 'Tidak ada di paket Anda',
            // What is left of an online payment of Rp100.000, as BookQu would split it today.
            'example' => PaymentRules::bookingFees(100000, $platformFee),
            'deadlineMinutes' => PaymentRules::deadlineMinutes(PaymentState::TIPE_BOOKING),
            'refundsEnabled' => (bool) $tenant->refunds_enabled,
            'cancelBeforeHours' => (int) $tenant->cancel_before_hours,
            'rescheduleBeforeHours' => (int) $tenant->reschedule_before_hours,
        ];
    }
}
