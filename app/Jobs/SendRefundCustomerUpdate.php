<?php

namespace App\Jobs;

use App\Mail\RefundUpdateMail;
use App\Models\Booking;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

final class SendRefundCustomerUpdate implements ShouldQueue
{
    use Queueable;

    public function __construct(private int $tenantId, private int $bookingId, private string $event) {}

    public function handle(): void
    {
        $booking = app(TenantContext::class)->run($this->tenantId, fn (): ?Booking => Booking::find($this->bookingId));
        if ($booking === null || ! $booking->email) {
            return;
        }

        Mail::to($booking->email)->send(new RefundUpdateMail($booking, $this->event));
    }
}
