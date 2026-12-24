<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Payment\CreateSubscriptionPayment;
use App\Actions\Payment\OutcomeIntakeResult;
use App\Actions\Payment\PaymentOutcomeIntake;
use App\Domain\Payment\PaymentRules;
use App\Domain\Payment\PaymentState;
use App\Domain\Subscription\PlanCapability;
use App\Domain\Subscription\PlanPricing;
use App\Domain\Subscription\SubscriptionState;
use App\Http\Controllers\Controller;
use App\Http\Requests\Subscription\ProcessSubscriptionCheckoutRequest;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\CustomerBookingRoutes;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class OwnerCheckoutController extends Controller
{
    /**
     * Resolve tenant dari session / auth user.
     */
    use ResolvesOwnerTenant;

    /**
     * Halaman 1: Review Pesanan & Data Kontak.
     */
    public function showCheckout(Plan $plan)
    {
        $tenant = $this->resolveTenant();
        $user = auth()->user();

        if (! $tenant) {
            return redirect()->route('owner.subscription')
                ->with('pesan', 'Silakan lengkapi profil bisnis terlebih dahulu.');
        }

        abort_unless(PlanCapability::isPurchasable((string) $plan->namapaket), 404);

        // Cek apakah sudah ada pending payment untuk plan ini
        $existingPayment = Payment::where('idtenant', $tenant->id)
            ->where('idplan', $plan->id)
            ->where('status', 'pending')
            ->where('expired_at', '>', now())
            ->first();

        $current = Subscription::with('plan')->where('idtenant', $tenant->id)->latest('id')->first();
        $paidAt = now();
        $periodEnd = SubscriptionState::paidPeriodEnd($current, (int) $plan->id, $paidAt);

        return view('owner.checkout', [
            'tenant' => $tenant,
            'storefrontUrl' => CustomerBookingRoutes::storefront($tenant),
            'periodStart' => $periodEnd->copy()->subMonthNoOverflow(),
            'periodEnd' => $periodEnd,
            'extendsCurrentPeriod' => $periodEnd->copy()->subMonthNoOverflow()->greaterThan($paidAt),
            'plan' => $plan,
            'price' => PlanPricing::monthly($tenant, $plan, $current),
            'user' => $user,
            'existingPayment' => $existingPayment,
            'biayaPlatform' => PaymentRules::providerFee(PlanPricing::monthly($tenant, $plan, $current)),
        ]);
    }

    /**
     * Proses checkout: buat Payment record & generate Snap token via CreateSubscriptionPayment action.
     */
    public function processCheckout(ProcessSubscriptionCheckoutRequest $request, CreateSubscriptionPayment $createSubscriptionPayment)
    {
        $tenant = $this->resolveTenant();
        if (! $tenant) {
            return redirect()->route('owner.subscription')
                ->with('pesan', 'Tenant tidak ditemukan.');
        }

        $plan = Plan::findOrFail($request->validated()['plan_id']);

        try {
            $payment = $createSubscriptionPayment->execute(
                $tenant,
                $plan,
                [
                    'nama_pembayar' => $request->nama_pembayar,
                    'email_pembayar' => $request->email_pembayar,
                    'hp_pembayar' => $request->hp_pembayar,
                    'catatan' => $request->catatan,
                ]
            );
        } catch (\Throwable $e) {
            Log::error('Owner checkout error', [
                'exception_type' => $e::class, 'exception_file' => $e->getFile(), 'exception_line' => $e->getLine(),
                'tenant_id' => $tenant->id, 'plan_id' => $plan->id,
            ]);

            return redirect()->route('owner.checkout', $plan)->withInput()
                ->with('pesan', 'Gagal memproses pembayaran. Silakan coba lagi.');
        }

        return redirect()->route('owner.checkout.payment', $payment);
    }

    /**
     * Halaman 2: Pembayaran (Midtrans Snap Wrapper).
     */
    public function showPayment(Payment $payment)
    {
        $tenant = $this->resolveTenant();

        // Security: pastikan payment milik tenant yang sedang login
        if (! $tenant || $payment->idtenant !== $tenant->id) {
            abort(403, 'Unauthorized');
        }
        abort_unless($payment->tipe === PaymentState::TIPE_SUBSCRIPTION, 404);

        // Jika sudah sukses, redirect ke invoice
        if ($payment->status === 'sukses') {
            return redirect()->route('owner.checkout.invoice', $payment);
        }

        if ($payment->status === 'gagal') {
            return redirect()->route('owner.subscription')
                ->with('pesan', 'Pembayaran ini tidak selesai. Silakan buat pesanan baru.');
        }

        // Jika expired, kembali ke subscription
        if ($payment->isExpired()) {
            // Reclaiming asks the provider first; a success in flight still activates the plan
            if (app(PaymentOutcomeIntake::class)->check($payment)->status() === 'sukses') {
                return redirect()->route('owner.checkout.invoice', $payment);
            }

            return redirect()->route('owner.subscription')
                ->with('pesan', 'Waktu pembayaran telah habis. Silakan buat pesanan baru.');
        }

        $plan = $payment->plan;

        $provider = $payment->provider ?: $payment->metode ?: 'midtrans';

        return view('owner.checkout-payment', [
            'tenant' => $tenant,
            'payment' => $payment,
            'plan' => $plan,
            'provider' => $provider,
            'paymentUrl' => $payment->payment_url,
            'snapToken' => $payment->snap_token,
            'clientKey' => ($provider === 'midtrans') ? config('payment.drivers.midtrans.client_key') : null,
            'snapUrl' => ($provider === 'midtrans') ? config('payment.drivers.midtrans.snap_url') : null,
        ]);
    }

    /**
     * Cek status pembayaran ke gateway provider aktif.
     */
    public function checkPaymentStatus(Payment $payment, PaymentOutcomeIntake $intake)
    {
        $tenant = $this->resolveTenant();

        if (! $tenant || $payment->idtenant !== $tenant->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return $this->statusResponse($intake->check($payment), $payment);
    }

    /**
     * Halaman 3: Invoice & Sukses.
     */
    public function showInvoice(Payment $payment)
    {
        $tenant = $this->resolveTenant();

        if (! $tenant || $payment->idtenant !== $tenant->id) {
            abort(403, 'Unauthorized');
        }
        abort_unless($payment->tipe === PaymentState::TIPE_SUBSCRIPTION, 404);

        // Only a paid order has an invoice.
        if ($payment->status !== 'sukses') {
            return redirect()->route('owner.checkout.payment', $payment);
        }

        $payment->load('plan');

        // The running period belongs to the latest payment of this plan; an older invoice does not repeat it.
        $isLatest = Payment::where('idtenant', $tenant->id)->where('idplan', $payment->idplan)
            ->where('tipe', PaymentState::TIPE_SUBSCRIPTION)->where('status', 'sukses')->max('id') === $payment->id;
        $subscription = ! $isLatest ? null : Subscription::where('idtenant', $tenant->id)
            ->where('idplan', $payment->idplan)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        return view('owner.checkout-invoice', [
            'tenant' => $tenant,
            'payment' => $payment,
            'plan' => $payment->plan,
            'subscription' => $subscription,
            // One paid month, ending on the last day of the running period (the same span as the checkout page).
            'periodStart' => $subscription?->langganan_berakhir?->copy()->subMonthNoOverflow(),
        ]);
    }

    /**
     * Callback dari gateway (client-side). The browser's payload is never trusted:
     * the callback only triggers a server-side status query (BQ-070).
     */
    public function handleCallback(Payment $payment, PaymentOutcomeIntake $intake)
    {
        $tenant = $this->resolveTenant();

        if (! $tenant || $payment->idtenant !== $tenant->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return $this->statusResponse($intake->check($payment), $payment);
    }

    private function statusResponse(OutcomeIntakeResult $result, Payment $payment): JsonResponse
    {
        return match ($result->status()) {
            'sukses' => response()->json([
                'status' => 'sukses',
                'message' => 'Pembayaran berhasil dikonfirmasi!',
                'redirect' => route('owner.checkout.invoice', $payment),
            ]),
            'gagal' => response()->json([
                'status' => 'gagal',
                'message' => 'Pembayaran gagal, dibatalkan, atau waktu pembayaran telah habis.',
            ]),
            default => response()->json([
                'status' => 'pending',
                'message' => 'Menunggu pembayaran diselesaikan...',
            ]),
        };
    }
}
