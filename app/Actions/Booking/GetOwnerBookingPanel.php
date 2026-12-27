<?php

namespace App\Actions\Booking;

use App\Actions\Customer\GetCustomerPanel;
use App\Actions\Subscription\TenantHasFeature;
use App\Domain\Booking\BookingMode;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Booking\BookingTimeRange;
use App\Domain\Customer\CustomerIdentity;
use App\Domain\Payment\PaymentRules;
use App\Domain\Payment\PaymentState;
use App\Domain\Payment\RefundRequestState;
use App\Domain\Team\TenantPermission;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundRequest;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\User;
use App\Support\PaymentFeeLines;
use App\Support\PaymentMethodLabel;
use App\Support\Rupiah;
use App\Support\ServiceArtwork;
use App\Support\StatusBadge;
use Carbon\Carbon;

final class GetOwnerBookingPanel
{
    public function __construct(private GetBookingTimeRanges $ranges, private TenantHasFeature $hasFeature, private GetBookingReminderUrl $reminderUrl) {}

    /** @return array<string, mixed> */
    public function execute(Tenant $tenant, int $id, TenantMember $member): array
    {
        $booking = Booking::where('idtenant', $tenant->id)->with(['staff', 'layanan.units' => fn ($query) => $query->where('units.is_active', true)])->findOrFail($id);
        $payment = Payment::where('idtenant', $tenant->id)->find($booking->idpayment);
        $family = $payment
            ? $payment->bookings()->where('idtenant', $tenant->id)->with(['logs', 'schedule'])->orderBy('tanggalbooking')->orderBy('jam')->get()
            : collect([$booking->load(['logs', 'schedule'])]);
        $timeRanges = $this->ranges->execute($family)['sessionRanges'];
        $request = $payment ? RefundRequest::where('idtenant', $tenant->id)->where('idpayment', $payment->id)->latest('id')->first() : null;
        $refund = $payment ? Refund::where('payment_id', $payment->id)->first() : null;
        $walkIn = $payment && str_starts_with((string) $payment->order_id, 'WLK-');
        $service = $booking->layanan;
        $breakdown = $payment?->price_breakdown;
        $amount = $payment?->status === PaymentState::STATUS_SUKSES ? self::rupiah((float) $payment->jumlah) : '—';

        return [
            'code' => $booking->booking_code ?? 'BKQ-'.$booking->id,
            'source' => $walkIn ? 'Dicatat kasir' : 'Online',
            'service' => $service instanceof Service ? $service->namalayanan : 'Layanan dihapus',
            'picture' => $service instanceof Service ? $service->picture_url : ServiceArtwork::urlFor(null),
            'status' => array_combine(['label', 'tone'], StatusBadge::forBooking($booking->status,
                BookingRules::heldPendingIds((int) $tenant->id, [(int) $booking->id]) !== [], $payment?->status)),
            'sessions' => $family->map(fn (Booking $row): array => [
                'date' => $timeRanges[$row->id]->start->locale('id')->translatedFormat('l, j M'),
                'time' => $timeRanges[$row->id]->displayLabel(),
            ])->values()->all(),
            'series' => $this->series($tenant, $booking),
            'participants' => $booking->layanan instanceof Service && $booking->layanan->booking_mode === BookingMode::Private ? null : $booking->peserta,
            'unit' => $service instanceof Service ? $service->units->pluck('name')->implode(', ') : null,
            'staff' => $booking->staffName(),
            'customer' => [
                'name' => $booking->namapelanggan, 'phone' => $booking->nomorhp, 'email' => $booking->email,
                'whatsapp_url' => GetCustomerPanel::whatsAppUrl((string) $booking->nomorhp),
                'reminder_url' => $this->reminderUrl->execute($tenant, $booking, $payment, $family->map(fn (Booking $row): BookingTimeRange => $timeRanges[$row->id])->values()->all()),
                'panel_url' => $this->hasFeature->execute($tenant, 'customers') ? route('owner.customers.panel', CustomerIdentity::forBooking($booking)) : null,
            ],
            'payment' => [
                'status' => self::badge('payment', $payment->status ?? 'Belum tercatat'),
                'method' => PaymentMethodLabel::for($payment?->metode), 'amount' => $amount,
                'breakdown' => self::breakdownLines($breakdown),
                // Only for the role that sees the balance; the panel shows the other roles the amount paid, as before.
                'balance' => $payment && TenantPermission::allowsRole($member->role, 'payouts.manage') ? PaymentFeeLines::for($payment) : [],
                'paid_at' => $payment?->balance_credited_at ? Carbon::parse($payment->balance_credited_at)->locale('id')->translatedFormat('j M Y, H.i') : null,
                'deadline' => $payment?->status === PaymentState::STATUS_PENDING && $payment->expired_at ? Carbon::parse($payment->expired_at)->locale('id')->translatedFormat('j M Y, H.i') : null,
                'refund' => $refund ? ['status' => self::badge('refund', $refund->status), 'amount' => Rupiah::format($refund->jumlah)]
                    : ($request ? ['status' => self::badge('refund_request', $request->status->value), 'amount' => null] : null),
            ],
            'refund_reason' => TenantPermission::allowsRole($member->role, 'refunds.decide') ? $request?->reason : null,
            // Older recorded bookings carry this fixed text; it was never written by the customer.
            'note' => $booking->catatan === 'Walk-in booking via Owner Calendar' ? null : $booking->catatan,
            'walkin_method' => $walkIn ? PaymentMethodLabel::for($payment->metode) : null,
            'history' => $this->history($family->flatMap(fn (Booking $row) => $row->logs)->filter(fn ($log) => $log instanceof BookingLog)->values()->all(), $tenant),
            'actions' => $this->actions($booking, $payment, $request, $member, $timeRanges[$booking->id], $family),
            'action_hint' => match (true) {
                $payment !== null && BookingRules::onlinePaymentHoldEnd($booking, $payment) !== null => 'Tindakan tersedia setelah pembayaran selesai.',
                ! BookingRules::canMoveTogether($family) && $booking->status === BookingState::STATUS_PAID
                    && $timeRanges[$booking->id]->start->isFuture()
                    && TenantPermission::allowsRole($member->role, 'bookings.reschedule') => 'Jam booking ini tidak berurutan, jadi tidak dapat dipindah sekaligus.',
                // The online order is closed and its link may still be paid, so it is never marked "Lunas" (ADR-0023).
                $payment !== null && PaymentRules::hasProviderLink($payment) && $payment->status !== PaymentState::STATUS_SUKSES
                    && $refund === null && $timeRanges[$booking->id]->start->isFuture()
                    && TenantPermission::allowsRole($member->role, 'bookings.walkin') => 'Pembayaran online sudah berakhir. Pelanggan membayar di tempat? Catat lewat tombol + Booking.',
                default => null,
            },
        ];
    }

    /**
     * @param  iterable<Booking>  $family
     * @return list<array<string, mixed>>
     */
    private function actions(Booking $booking, ?Payment $payment, ?RefundRequest $request, TenantMember $member, BookingTimeRange $range, iterable $family): array
    {
        if ($booking->idpayment && $payment === null) {
            return [];
        }
        if ($payment && BookingRules::onlinePaymentHoldEnd($booking, $payment) !== null) {
            return filled($booking->email) && filled($payment->email_pembayar)
                ? [['label' => 'Kirim ulang link', 'url' => route('owner.bookings.resend-link', $booking->id)]]
                : [];
        }

        $allowed = fn (string $ability): bool => TenantPermission::allowsRole($member->role, $ability);
        $statusUrl = route('owner.bookings.status', $booking->id);
        $service = $booking->layanan;
        $actions = [];
        // A meeting that is still to be paid at the business can move too, as when it rains (BQ-194)
        $unpaid = $booking->status === BookingState::STATUS_PENDING && $payment !== null && PaymentRules::isPaidAtBusiness($payment);
        $move = null;
        if ($allowed('bookings.reschedule') && ($booking->status === BookingState::STATUS_PAID || $unpaid)
            && $range->start->isFuture() && BookingRules::canMoveTogether($family) && $service instanceof Service) {
            $move = [
                'label' => 'Pindah jadwal',
                'reschedule' => [
                    'id' => $booking->id, 'booking_code' => $booking->booking_code,
                    'namapelanggan' => $booking->namapelanggan, 'idschedule' => $booking->idschedule,
                    'tanggalbooking' => Carbon::parse($booking->tanggalbooking)->toDateString(), 'jam' => $booking->jam,
                    'layanan' => ['namalayanan' => $service->namalayanan],
                    'session_count' => count(collect($family)),
                ],
            ];
        }
        if ($move !== null && ! $unpaid) {
            $actions[] = $move;
        }
        if ($allowed('bookings.settle') && $payment !== null && PaymentRules::canSettleAtBusiness($payment)
            && collect($family)->every(fn (Booking $row): bool => $row->status === BookingState::STATUS_PENDING)) {
            $money = $allowed('revenue.view') ? 'uang '.self::rupiah((float) $payment->jumlah) : 'uangnya';
            foreach (PaymentState::SETTLEMENT_METHODS as $method) {
                $actions[] = [
                    'label' => 'Lunas, '.mb_strtolower((string) PaymentMethodLabel::for($method)), 'url' => $statusUrl, 'method' => 'PATCH',
                    'fields' => ['status' => BookingState::STATUS_PAID, 'metode' => $method], 'group' => 'settle',
                    'confirm' => ['title' => 'Tandai lunas?', 'message' => 'Pastikan '.$money.' sudah Anda terima. Uang ini tidak masuk saldo BookQu.'],
                ];
            }
        }
        if ($move !== null && $unpaid) {
            $actions[] = $move;
        }
        // An open refund or cancellation request is decided first (INV-BOOK-07).
        $undecided = $booking->status === BookingState::STATUS_PAID && BookingRules::hasUndecidedRequest($booking);
        if ($allowed('bookings.complete') && ! $undecided && $booking->status === BookingState::STATUS_PAID && BookingRules::sessionHasStarted($range)
            && BookingState::canTransition($booking->status, BookingState::STATUS_COMPLETED)) {
            $actions[] = [
                'label' => 'Tandai selesai', 'url' => $statusUrl, 'method' => 'PATCH', 'fields' => ['status' => 'completed'], 'group' => 'attendance', 'primary' => true,
                'confirm' => ['title' => 'Tandai booking selesai?', 'message' => 'Pastikan sesi pelanggan sudah selesai.'
                    .(BookingRules::outcomeFollowers($booking, $family, BookingState::STATUS_COMPLETED) === [] ? '' : ' Jam lain yang berurutan dan sudah dimulai ikut ditandai selesai.')],
            ];
        }

        $absent = BookingRules::outcomeFollowers($booking, $family, BookingState::STATUS_NO_SHOW);
        if ($allowed('bookings.no_show') && ! $undecided && $booking->status === BookingState::STATUS_PAID
            && BookingRules::sessionHasEnded([$booking->loadMissing('schedule'), ...$absent])) {
            $actions[] = [
                'label' => 'Tidak datang', 'url' => $statusUrl, 'method' => 'PATCH',
                'fields' => ['status' => BookingState::STATUS_NO_SHOW], 'group' => 'attendance',
                'confirm' => ['title' => 'Tandai tidak datang?', 'message' => 'Pastikan pelanggan tidak datang pada sesi ini.'
                    .($absent === [] ? '' : ' Jam lain yang berurutan ikut ditandai tidak datang.')],
            ];
        }

        if ($booking->status !== BookingState::STATUS_CANCELLED
            && collect($family)->every(fn (Booking $row): bool => BookingState::canTransition($row->status, BookingState::STATUS_CANCELLED))
            && ($booking->status === BookingState::STATUS_PAID || ($payment && PaymentRules::providerOf($payment) === 'manual'))) {
            $reason = ['name' => 'reason', 'label' => 'Alasan pembatalan', 'starts' => ['Alat atau ruangan sedang diperbaiki', 'Kami tutup di tanggal itu', 'Diminta pelanggan lewat telepon']];
            if ($allowed('bookings.cancel')) {
                $fullRefund = $payment?->status === PaymentState::STATUS_SUKSES && PaymentRules::providerOf($payment) !== 'manual' && (float) $payment->jumlah > 0;
                $actions[] = [
                    'label' => 'Batalkan booking', 'url' => $statusUrl, 'method' => 'PATCH', 'tone' => 'danger',
                    'fields' => ['status' => 'cancelled'], 'reason' => $reason,
                    'confirm' => ['title' => 'Batalkan booking?', 'message' => $fullRefund
                        ? 'Pelanggan mendapat refund penuh '.self::rupiah((float) $payment->jumlah).'.'.self::feeNote($payment)
                        : 'Booking akan dibatalkan.'],
                ];
            } elseif ($allowed('bookings.request-cancel')) {
                $actions[] = ['label' => 'Ajukan pembatalan', 'url' => route('owner.bookings.cancellation-requests.store', $booking->id), 'reason' => $reason];
            }
        }

        if ($request?->status === RefundRequestState::Open && $allowed('refunds.decide')) {
            foreach (['accepted_full', 'accepted_half', 'rejected'] as $decision) {
                $refundAmount = RefundRequestState::from($decision)->amount((float) $payment?->jumlah);
                $label = $refundAmount === null ? 'Tolak refund' : 'Kembalikan '.self::rupiah($refundAmount).($decision === 'accepted_half' ? ' (separuh)' : '');
                $actions[] = [
                    'label' => $label, 'url' => route('owner.refunds.decide', $request->id), 'method' => 'PATCH',
                    'fields' => ['decision' => $decision], 'group' => 'refund', 'primary' => $decision === 'accepted_full', 'wide' => true,
                    'reason' => $decision === 'rejected' ? ['name' => 'reason', 'label' => 'Alasan penolakan', 'starts' => ['Sudah lewat batas waktu pembatalan', 'Silakan pindah jadwal, tidak ada biaya', 'Ruangan sudah kami siapkan']] : null,
                    'confirm' => ['title' => $label.'?', 'button' => $refundAmount === null ? 'Tolak' : 'Kembalikan', 'message' => $refundAmount === null
                        ? 'Booking tetap berlaku.'
                        : 'Booking dibatalkan. Admin akan memproses refund '.self::rupiah($refundAmount).'.'.self::feeNote($payment)],
                ];
            }
        }

        if ($allowed('bookings.view') && filled($payment ? $payment->email_pembayar : $booking->email)) {
            $actions[] = ['label' => 'Kirim ulang link booking', 'url' => route('owner.bookings.resend-link', $booking->id), 'group' => 'link'];
            $actions[] = [
                'label' => 'Ganti link booking', 'url' => route('owner.bookings.replace-link', $booking->id), 'group' => 'link',
                'confirm' => ['title' => 'Ganti link booking?', 'message' => 'Pakai ini bila link pelanggan jatuh ke orang lain. Semua link lama langsung tidak berlaku, lalu link baru dikirim ke email pelanggan.'],
            ];
        }

        return array_map(function (array $action) use ($booking): array {
            if (isset($action['reason'])) {
                $action['form_key'] = 'booking-reason-'.$booking->id.'-'.(
                    $action['fields']['decision'] ?? $action['fields']['status'] ?? 'request-cancel'
                );
            }

            return $action;
        }, $actions);
    }

    /**
     * Which meeting of a weekly booking this is; meetings are recorded in date order, each with its own payment.
     *
     * @return array{position: int, total: int}|null
     */
    private function series(Tenant $tenant, Booking $booking): ?array
    {
        if ($booking->series_id === null) {
            return null;
        }
        $payments = Booking::where('idtenant', $tenant->id)->where('series_id', $booking->series_id)
            ->distinct()->orderBy('idpayment')->pluck('idpayment')->map(fn ($id): int => (int) $id);
        $position = $payments->search((int) $booking->idpayment);

        return $position === false ? null : ['position' => $position + 1, 'total' => $payments->count()];
    }

    /** @param list<BookingLog> $logs
     * @return list<array{at: ?string, text: string, actor: string}>
     */
    private function history(array $logs, Tenant $tenant): array
    {
        $actorIds = collect($logs)->pluck('metadata.actor_iduser')->filter()->unique();
        $names = User::whereIn('id', $actorIds)->where(function ($query) use ($tenant): void {
            $query->where('id', $tenant->iduser)->orWhereIn('id', TenantMember::where('idtenant', $tenant->id)->select('iduser'));
        })->pluck('namalengkap', 'id');

        // Opening the link again and again is one line in the history: the last time before anything else happened.
        $entries = collect($logs)->reject(fn (BookingLog $log): bool => (bool) ($log->getAttribute('metadata')['follows_group'] ?? false))->sortBy('created_at')->values();
        $entries = $entries->reject(fn (BookingLog $log, int $index): bool => $log->event === 'viewed' && $entries->get($index + 1)?->event === 'viewed');

        return $entries->map(function (BookingLog $log) use ($names): array {
            $metadata = $log->getAttribute('metadata');
            $role = $metadata['actor_role'] ?? null;
            $actor = match ($role) {
                'system' => 'Sistem', 'customer' => 'Pelanggan', null => 'Tidak tercatat',
                default => ($names[$metadata['actor_iduser'] ?? 0] ?? 'Anggota tim').' ('.ucfirst((string) $role).')',
            };

            $description = $log->event === 'viewed' ? 'Link booking dibuka.' : ($log->description ?? $log->event_label);
            if ($log->event === 'rescheduled' && ($metadata['role'] ?? null) === 'owner' && array_key_exists('reason', $metadata)) {
                $description = 'Jadwal diubah oleh '.$actor.'. Alasan: '.($metadata['reason'] ?? '—');
            }
            if (isset($metadata['price_difference'])) {
                $difference = (int) $metadata['price_difference'];
                $description .= ' Selisih harga: '.($difference < 0 ? '−' : ($difference > 0 ? '+' : '')).self::rupiah(abs($difference)).'.';
            }

            return ['at' => $log->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H.i'), 'text' => $description, 'actor' => $actor];
        })->values()->all();
    }

    /**
     * What the customer paid for, line by line: the sessions, each add-on and the discount.
     *
     * @param  array<string, mixed>|null  $breakdown  the stored price breakdown of the payment
     * @return list<array{label: string, amount: string}>
     */
    private static function breakdownLines(?array $breakdown): array
    {
        if (! isset($breakdown['base_subtotal'])) {
            return [];
        }

        $subtotal = (float) $breakdown['base_subtotal'];
        $lines = [['label' => 'Subtotal sesi', 'amount' => self::rupiah($subtotal)]];
        foreach ((array) ($breakdown['add_ons'] ?? []) as $addOn) {
            $quantity = (int) ($addOn['quantity'] ?? 1);
            $subtotal += (float) ($addOn['amount'] ?? 0);
            $lines[] = ['label' => ($addOn['name'] ?? 'Tambahan').($quantity > 1 ? ' × '.$quantity : ''), 'amount' => self::rupiah((float) ($addOn['amount'] ?? 0))];
        }
        $discount = $subtotal - (float) ($breakdown['total'] ?? $subtotal);
        if ($discount > 0) {
            $lines[] = ['label' => 'Potongan promo', 'amount' => '−'.self::rupiah($discount)];
        }

        return $lines;
    }

    /** @return array{label: string, tone: string} */
    private static function badge(string $type, string $status): array
    {
        [$label, $tone] = StatusBadge::for($type, $status);

        return compact('label', 'tone');
    }

    /** Says before the decision that the fees of the payment stay with the business (D-032 point 18). */
    private static function feeNote(?Payment $payment): string
    {
        return $payment !== null && (int) $payment->provider_fee + (int) $payment->platform_fee > 0
            ? ' Biaya pembayaran online tidak kembali ke saldo.' : '';
    }

    private static function rupiah(float $amount): string
    {
        return Rupiah::format($amount);
    }
}
