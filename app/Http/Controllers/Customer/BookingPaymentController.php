<?php

namespace App\Http\Controllers\Customer;

use App\Actions\Booking\GetBookingTimeRanges;
use App\Actions\Booking\GetInvoiceAmounts;
use App\Actions\Customer\GetCustomerInvoice;
use App\Actions\Customer\GetCustomerTicket;
use App\Actions\Customer\GetPaymentExtras;
use App\Actions\CustomerAccess\CancelCheckoutPayment;
use App\Actions\CustomerAccess\OpenManagementAfterPayment;
use App\Actions\Payment\OutcomeIntakeResult;
use App\Actions\Payment\PaymentOutcomeIntake;
use App\Domain\Booking\BookingState;
use App\Domain\Payment\PaymentRules;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Support\CustomerBookingRoutes;
use App\Support\Rupiah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class BookingPaymentController extends StorefrontBookingController
{
    public function showPayment(Request $request, string $slug_usaha, Payment $payment, OpenManagementAfterPayment $management)
    {
        $tenant = $this->resolveTenant($slug_usaha);
        if (! $tenant || $payment->idtenant !== $tenant->id) {
            abort(404);
        }

        if ($payment->status === 'sukses') {
            return CustomerBookingRoutes::route('customer.booking.invoice', [$slug_usaha, $payment]);
        }
        // Recorded by the business and paid there: nothing to pay on this page
        abort_if(PaymentRules::isPaidAtBusiness($payment), 404);

        // Paid too late: the page that says where the money goes, and asks for the account
        if ($payment->status === 'gagal' && Refund::where('payment_id', $payment->id)->exists()
            && ($manageUrl = $management->execute($request, $payment)) !== null) {
            return redirect()->away($manageUrl);
        }

        $payment->load(['bookings.layanan', 'bookings.staff']);
        $remainingSeconds = max(0, $payment->expired_at ? (int) now()->diffInSeconds($payment->expired_at, false) : 900);
        $ranges = app(GetBookingTimeRanges::class)->execute($payment->bookings);
        $timeRanges = $ranges + [
            'ticket' => app(GetCustomerTicket::class)->execute($payment->bookings, $ranges),
            'displayBookings' => $payment->bookings,
            'paymentTotal' => Rupiah::format($payment->jumlah),
            'sessionAmounts' => app(GetInvoiceAmounts::class)->execute($payment)['invoiceSlotAmounts'],
            'paymentExtras' => app(GetPaymentExtras::class)->execute($payment),
            'paymentDeadline' => ($payment->expired_at ? Carbon::parse($payment->expired_at)->timezone('Asia/Jakarta') : now('Asia/Jakarta')->addSeconds($remainingSeconds))->format('H.i'),
            'paymentSeconds' => $remainingSeconds,
        ];

        $provider = $payment->provider ?: ($payment->metode === 'singapay' ? 'singapay' : config('payment.default', 'singapay'));
        $isMidtrans = $provider === 'midtrans';
        $clientKey = $isMidtrans ? config('payment.drivers.midtrans.client_key') : null;
        $snapUrl = $isMidtrans ? config('payment.drivers.midtrans.snap_url') : null;

        if ($payment->status === 'gagal') {
            return view('customer.booking.payment', $timeRanges + [
                'tenant' => $tenant,
                'payment' => $payment,
                'provider' => $provider,
                'paymentState' => 'failed',
                'paymentUrl' => null,
                'snapToken' => null,
                'clientKey' => $clientKey,
                'snapUrl' => $snapUrl,
            ]);
        }

        if ($payment->isExpired()) {
            return view('customer.booking.payment', $timeRanges + [
                'tenant' => $tenant,
                'payment' => $payment,
                'provider' => $provider,
                'paymentState' => 'expired',
                'paymentUrl' => null,
                'snapToken' => null,
                'clientKey' => $clientKey,
                'snapUrl' => $snapUrl,
            ]);
        }

        return view('customer.booking.payment', $timeRanges + [
            'tenant' => $tenant,
            'payment' => $payment,
            'provider' => $provider,
            'paymentState' => 'pending',
            'paymentUrl' => $payment->payment_url,
            'snapToken' => $payment->snap_token,
            'clientKey' => $clientKey,
            'snapUrl' => $snapUrl,
        ]);
    }

    public function cancelPayment(string $slug_usaha, Payment $payment)
    {
        $tenant = $this->resolveTenant($slug_usaha);
        if (! $tenant || $payment->idtenant !== $tenant->id) {
            abort(404);
        }

        try {
            app(CancelCheckoutPayment::class)->execute(request()->attributes->get('customer_access'), $payment);
        } catch (HttpException $refused) {
            // Paid or expired meanwhile: a form submit returns to the payment page, which shows the real state.
            if ($refused->getStatusCode() !== 422 || request()->expectsJson()) {
                throw $refused;
            }

            return CustomerBookingRoutes::route('customer.booking.payment', [$slug_usaha, $payment->order_id])
                ->with('error', 'Pesanan tidak dapat dibatalkan karena pembayarannya sudah diterima atau sudah berakhir.');
        }

        $this->drafts->clear();

        return CustomerBookingRoutes::route('customer.booking.program', $slug_usaha)
            ->with('info', 'Transaksi dibatalkan. Anda dapat memilih layanan atau jadwal baru.');
    }

    public function checkPaymentStatus(string $slug_usaha, Payment $payment, PaymentOutcomeIntake $intake)
    {
        $tenant = $this->resolveTenant($slug_usaha);
        if (! $tenant || $payment->idtenant !== $tenant->id) {
            abort(404);
        }

        return $this->paymentStatusResponse($intake->check($payment, request()->attributes->get('customer_access')), $slug_usaha, $payment);
    }

    public function handleCallback(string $slug_usaha, Payment $payment, PaymentOutcomeIntake $intake)
    {
        $tenant = $this->resolveTenant($slug_usaha);
        if (! $tenant || $payment->idtenant !== $tenant->id) {
            abort(404);
        }

        return $this->paymentStatusResponse($intake->check($payment, request()->attributes->get('customer_access')), $slug_usaha, $payment);
    }

    private function paymentStatusResponse(OutcomeIntakeResult $result, string $slug_usaha, Payment $payment)
    {
        $current = $result->payment ?? $payment;

        $status = $result->status();

        return match ($status) {
            'sukses' => response()->json([
                'status' => $status,
                'message' => 'Pembayaran sudah dikonfirmasi.',
                'redirect' => CustomerBookingRoutes::url('customer.booking.invoice', [$slug_usaha, $payment]),
            ]),
            'gagal' => response()->json(array_filter([
                'status' => $status,
                'is_expired' => $current->isExpired() ?: null,
                'message' => $current->isExpired()
                    ? 'Waktu pembayaran telah habis. Silakan buat reservasi baru.'
                    : 'Pembayaran gagal atau dibatalkan.',
            ], fn ($value) => $value !== null)),
            default => response()->json([
                'status' => 'pending',
                'message' => 'Menunggu pembayaran diselesaikan...',
            ]),
        };
    }

    public function showInvoice(Request $request, string $slug_usaha, Payment $payment, GetCustomerInvoice $invoice, OpenManagementAfterPayment $management)
    {
        $tenant = $this->resolveTenant($slug_usaha);
        if (! $tenant || $payment->idtenant !== $tenant->id) {
            abort(404);
        }

        // Section 10: Invoice hanya boleh diakses jika payment sukses
        if ($payment->status === 'pending') {
            return CustomerBookingRoutes::route('customer.booking.payment', [$slug_usaha, $payment->order_id])
                ->with('info', 'Pembayaran Anda belum kami terima. Jika baru saja membayar, tunggu sebentar: halaman ini membuka bukti reservasi sendiri.');
        }

        // Closed without a receipt, also when the customer comes back from paying too late: that page says what happens now
        if ($payment->status !== 'sukses') {
            return CustomerBookingRoutes::route('customer.booking.payment', [$slug_usaha, $payment->order_id]);
        }

        $bookings = Booking::with(['layanan', 'staff'])
            ->where('idpayment', $payment->id)
            ->orderBy('tanggalbooking')
            ->orderBy('jam')
            ->get();

        if ($bookings->isEmpty()) {
            abort(404, 'Data booking tidak ditemukan.');
        }

        return view('customer.booking.invoice', $invoice->execute($tenant, $payment, $bookings,
            CustomerBookingRoutes::url('customer.booking.program', $slug_usaha),
            $bookings->contains('status', BookingState::STATUS_CANCELLED) ? null : $management->execute($request, $payment)));
    }
}
