<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Actions\CustomerAccess\ResolveCustomerAccess;
use App\Domain\CustomerAccess\AccessContext;
use App\Domain\CustomerAccess\AccessOperation;
use App\Domain\Payment\RefundRequestState;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The customer says where BookQu transfers a refund that is already owed and has no account yet: the money arrived too
 * late, or the business cancelled a paid reservation (D-047). Nothing is left to decide, so the request is accepted.
 */
final class SaveRefundAccount
{
    public function __construct(private ResolveCustomerAccess $access) {}

    /** @param array{bank_nama: string, nomor_rekening: string, nama_pemilik_rekening: string} $account */
    public function execute(Booking $booking, AccessContext $grant, #[\SensitiveParameter] array $account): void
    {
        DB::transaction(function () use ($booking, $grant, $account): void {
            $payment = $this->access->underLock($grant, AccessOperation::CancelBooking, $booking)->payment;
            $refund = $payment instanceof Payment ? Refund::where('payment_id', $payment->id)->lockForUpdate()->first() : null;
            if (! $payment instanceof Payment || $refund === null || ! self::awaitsAccount($refund)) {
                throw ValidationException::withMessages(['account' => 'Rekening untuk pengembalian dana ini sudah tersimpan.']);
            }

            $request = RefundRequest::create($account + [
                'idtenant' => $payment->idtenant, 'idpayment' => $payment->id, 'booking_id' => $booking->id,
                'reason' => 'Rekening diisi pelanggan untuk dana yang harus dikembalikan.',
                'status' => RefundRequestState::AcceptedFull, 'decided_at' => now(),
            ]);
            $refund->update(['refund_request_id' => $request->id]);
        });
    }

    public static function awaitsAccount(Refund $refund): bool
    {
        return $refund->status === 'pending' && $refund->refund_request_id === null;
    }
}
