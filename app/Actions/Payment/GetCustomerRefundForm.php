<?php

namespace App\Actions\Payment;

use App\Domain\Booking\BookingRules;
use App\Domain\CustomerAccess\AccessContext;
use App\Domain\CustomerAccess\AccessOperation;
use App\Domain\Payment\PaymentRules;
use App\Domain\Payment\PaymentState;
use App\Domain\Payment\RefundCause;
use App\Domain\Payment\RefundRequestState;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundRequest;
use App\Support\Rupiah;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * What the customer may do about a refund, and how far a refund is: `refundBookingCode` when a request can be sent,
 * `refund` once there is one. The money never goes back twice, so there is at most one of each per payment.
 */
final class GetCustomerRefundForm
{
    /** @return array{refundBookingCode: ?string, refund: ?array<string, mixed>} */
    public function execute(AccessContext $access, ?Booking $booking): array
    {
        $data = ['refundBookingCode' => null, 'refund' => null];
        $payment = $access->payment;
        if ($booking === null || $payment === null || ! $access->allows(AccessOperation::CancelBooking, $payment, $booking)) {
            return $data;
        }

        $refund = Refund::where('payment_id', $payment->id)->first();
        $request = RefundRequest::where('idtenant', $access->grant->idtenant)->where('idpayment', $payment->id)->latest('id')->first();
        if ($refund !== null) {
            $data['refund'] = $this->owed($payment, $refund, $request);
        } elseif ($request !== null) {
            $data['refund'] = $this->requested($payment, $request);
        }

        if ($refund === null && $request?->status !== RefundRequestState::Open && $payment->status === PaymentState::STATUS_SUKSES
            && PaymentRules::providerOf($payment) !== 'manual' && (float) $payment->jumlah > 0
            && $access->bookings->every(BookingRules::canRequestRefund(...))) {
            $data['refundBookingCode'] = $booking->booking_code;
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function requested(Payment $payment, RefundRequest $request): array
    {
        $open = $request->status === RefundRequestState::Open;

        return [
            'state' => $open ? 'open' : 'rejected',
            'pill' => $open ? 'Ditinjau bisnis' : 'Tidak disetujui',
            'tone' => 'warning',
            'amount' => $open ? null : Rupiah::format($payment->jumlah),
            'paid' => Rupiah::format($payment->jumlah),
            'account' => $open ? $this->account($request) : null,
            'needsAccount' => false,
            'answer' => $open ? null : $request->decision_reason,
            'steps' => [
                $this->step('Diajukan', $request->created_at, 'done'),
                $this->step('Dijawab bisnis', $open ? null : $request->decided_at, $open ? 'due' : 'done', 'ditunggu'),
                ...($open ? [$this->step('Ditransfer', null, 'next', 'bila disetujui')] : []),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function owed(Payment $payment, Refund $refund, ?RefundRequest $request): array
    {
        $cause = RefundCause::tryFrom((string) $refund->cause);
        $request = $refund->refund_request_id === null ? null : $request;
        $isLate = $cause === RefundCause::LateSuccess || $cause === RefundCause::DoublePayment;
        $needsAccount = SaveRefundAccount::awaitsAccount($refund);
        $isPart = (float) $refund->jumlah < (float) $payment->jumlah;

        return [
            'state' => match ($refund->status) {
                'processed' => 'processed',
                'failed' => 'failed',
                default => 'approved',
            },
            'cause' => $cause?->value,
            'pill' => match (true) {
                $refund->status === 'processed' => 'Sudah ditransfer',
                $refund->status === 'failed' => 'Transfer diulang',
                $needsAccount => 'Perlu rekening',
                $isPart => 'Disetujui '.round((float) $refund->jumlah / (float) $payment->jumlah * 100).'%',
                $isLate => 'Dana dicatat',
                default => 'Disetujui',
            },
            'tone' => $refund->status === 'failed' || $needsAccount ? 'warning' : 'success',
            'amount' => Rupiah::format($refund->jumlah),
            'paid' => $isPart ? Rupiah::format($payment->jumlah) : null,
            'account' => $request === null ? null : $this->account($request),
            'needsAccount' => $needsAccount,
            'answer' => null,
            'steps' => [
                match (true) {
                    $isLate => $this->step('Dibayar', null, 'done', $cause === RefundCause::DoublePayment ? 'dua kali' : 'setelah batas'),
                    $cause === RefundCause::BusinessCancel => $this->step('Dibatalkan', $refund->created_at, 'done'),
                    default => $this->step('Diajukan', $request?->created_at, 'done'),
                },
                $this->step($isLate || $cause === RefundCause::BusinessCancel ? 'Dicatat' : 'Disetujui', $refund->created_at, 'done'),
                match ($refund->status) {
                    'processed' => $this->step('Ditransfer', $refund->updated_at, 'done'),
                    'failed' => $this->step('Ditransfer', null, 'due', 'dicoba lagi'),
                    default => $this->step('Ditransfer', null, 'due', $needsAccount ? 'perlu rekening' : 'sedang diproses'),
                },
            ],
        ];
    }

    private function account(RefundRequest $request): string
    {
        return $request->bank_nama.' '.$request->maskedAccount();
    }

    /** @return array{label: string, at: ?string, state: string} */
    private function step(string $label, mixed $moment, string $state, ?string $note = null): array
    {
        $at = $moment instanceof CarbonInterface ? Carbon::instance($moment)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M') : $note;

        return ['label' => $label, 'at' => $at, 'state' => $state];
    }
}
