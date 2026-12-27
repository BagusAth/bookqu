<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Booking\CreateRecurringBooking;
use App\Actions\Booking\PlanRecurringBooking;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreRecurringWalkInRequest;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Http\JsonResponse;

class OwnerRecurringBookingController extends Controller
{
    use ResolvesOwnerTenant;

    public function preview(StoreRecurringWalkInRequest $request, PlanRecurringBooking $plan): JsonResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');

        return response()->json(PlanRecurringBooking::summary($plan->execute($tenant, $request->validated())));
    }

    public function store(StoreRecurringWalkInRequest $request, CreateRecurringBooking $create): JsonResponse
    {
        $tenant = $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
        $result = $create->execute($tenant, $request->validated());
        $booking = $result['booking'];

        if ($booking === null) {
            return response()->json(['message' => $result['message']] + PlanRecurringBooking::summary($result['meetings']), 409);
        }

        $notice = [
            'code' => $booking->booking_code,
            'panelUrl' => route('owner.bookings.panel', $booking->id),
            'href' => route('owner.bookings', ['panel' => $booking->id]),
        ];
        $request->session()->flash('sukses', "{$result['created']} pertemuan atas nama {$booking->namapelanggan} berhasil dicatat.");
        $request->session()->flash('walkin_booking', $notice);

        return response()->json($notice + ['created' => $result['created'], 'skipped' => $result['skipped']], 201);
    }
}
