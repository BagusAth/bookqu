<?php

declare(strict_types=1);

namespace App\Actions\CustomerAccess;

use App\Domain\CustomerAccess\AccessContext;
use App\Domain\CustomerAccess\AccessOperation;
use App\Domain\CustomerAccess\AccessProfile;
use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * The browser that paid may open the management page without waiting for the email (D-047). Its checkout grant is the
 * proof; an order that was not paid gives nothing, and the management grant lives in the same server-side session.
 */
final class OpenManagementAfterPayment
{
    public function __construct(
        private IssueCustomerAccess $issue,
        private ResolveCustomerAccess $resolve,
        private CustomerAccessSession $session,
        private CustomerAccessLinks $links,
    ) {}

    public function execute(Request $request, Payment $payment): ?string
    {
        $manage = $this->session->find($request, fn (AccessContext $context): bool => $context->allows(AccessOperation::Manage, $payment));
        if ($manage === null) {
            $checkout = $request->attributes->get('customer_access');
            if (! $checkout instanceof AccessContext || ! $checkout->allows(AccessOperation::Payment, $payment)) {
                return null;
            }
            $manage = $this->resolve->execute((int) $this->issue->execute($payment, AccessProfile::Management)->grant->id);
            $this->session->establish($request, $manage);
        }

        return $this->links->destination($manage);
    }
}
