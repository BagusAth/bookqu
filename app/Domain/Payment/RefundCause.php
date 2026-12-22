<?php

declare(strict_types=1);

namespace App\Domain\Payment;

/**
 * Why a refund exists (`refunds.cause`), and who pays the fees of the refunded payment (D-032 point 18).
 */
enum RefundCause: string
{
    /** The business cancelled a booking that was paid online. */
    case BusinessCancel = 'business_cancel';

    /** The business accepted the refund request of the customer (D-001). */
    case CustomerRequest = 'customer_request';

    /** The money arrived after the order was closed, or its slot was already lost. */
    case LateSuccess = 'late_success';

    /** The customer paid online for a booking that was already settled. */
    case DoublePayment = 'double-payment';

    /** Whether BookQu caused the refund, so both fees go back to the owner. */
    public function returnsFees(): bool
    {
        return match ($this) {
            self::LateSuccess, self::DoublePayment => true,
            self::BusinessCancel, self::CustomerRequest => false,
        };
    }
}
