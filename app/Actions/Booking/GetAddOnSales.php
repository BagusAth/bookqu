<?php

namespace App\Actions\Booking;

use App\Domain\Payment\PaymentState;
use App\Models\Payment;
use App\Models\Tenant;

final class GetAddOnSales
{
    /** @return array{sold: array<int, int>, month: float} pieces sold per add-on, and what add-ons brought in this month */
    public function execute(Tenant $tenant): array
    {
        $sales = [];
        $month = 0.0;
        $since = now('Asia/Jakarta')->startOfMonth();
        $payments = Payment::query()->where('idtenant', $tenant->id)->where('tipe', 'booking')
            ->where('status', PaymentState::STATUS_SUKSES)->whereNotNull('price_breakdown')
            ->select(['id', 'price_breakdown', 'created_at'])->lazyById();
        foreach ($payments as $payment) {
            foreach ($payment->price_breakdown['add_ons'] ?? [] as $line) {
                $id = (int) $line['id'];
                $sales[$id] = ($sales[$id] ?? 0) + (int) $line['quantity'];
                $month += $payment->created_at?->gte($since) ? (float) ($line['amount'] ?? 0) : 0;
            }
        }

        return ['sold' => $sales, 'month' => $month];
    }
}
