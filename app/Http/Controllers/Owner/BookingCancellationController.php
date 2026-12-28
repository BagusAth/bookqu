<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Booking\DecideBookingCancellation;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\TenantMember;
use App\Traits\ReturnsRefusalsToThePage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class BookingCancellationController extends Controller
{
    use ReturnsRefusalsToThePage;

    public function store(Request $request, Booking $booking, DecideBookingCancellation $cancellation): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $actor = $request->attributes->get('tenant_member');
        abort_unless($actor instanceof TenantMember && (int) $actor->idtenant === (int) $booking->idtenant, 404);

        return $this->orBackWithReason($request, fn () => $cancellation->request($booking, $actor, $data['reason']), 'Permintaan pembatalan dikirim.');
    }

    public function decide(Request $request, int $cancellationId, DecideBookingCancellation $cancellation): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,reject']]);
        $actor = $request->attributes->get('tenant_member');
        abort_unless($actor instanceof TenantMember, 403);
        $approve = $data['decision'] === 'approve';

        return $this->orBackWithReason($request, fn () => $cancellation->decide($cancellationId, $actor, $approve),
            $approve ? 'Pembatalan disetujui. Booking dibatalkan.' : 'Pembatalan ditolak. Booking tetap berlaku.');
    }
}
