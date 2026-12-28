@extends('owner.layouts.app')

@section('title', 'Bayar paket')

@php $isSingaPay = ($provider ?? '') === 'singapay' || ! empty($paymentUrl); @endphp

@section('content')
<div class="bq-page" x-data="paymentPage()">
    @include('owner.checkout.partials.checkout-steps', ['step' => 2])

    <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <section class="bq-rows grid justify-items-center gap-4 px-4 py-8 text-center sm:px-8 sm:py-10" aria-labelledby="pay-title">
            <h1 id="pay-title" class="text-bq-form font-semibold text-bq-text-muted" x-text="countdown > 0 ? 'Bayar dalam' : 'Waktu habis'">Bayar dalam</h1>
            <p class="bq-num -my-2 text-6xl font-bold sm:text-7xl" role="timer" x-bind:class="countdown <= 300 ? 'text-bq-danger' : 'text-bq-ink'" x-text="countdownDisplay">--.--</p>
            <span class="h-2.5 w-full max-w-80 overflow-hidden rounded-full bg-bq-background" aria-hidden="true"><span class="block h-full rounded-full bg-bq-accent" x-bind:style="'width: ' + Math.min(100, countdown / total * 100) + '%'"></span></span>
            <p x-show="countdown <= 300 && countdown > 0" x-cloak class="font-semibold text-bq-danger">Waktu hampir habis. Selesaikan pembayaran sekarang.</p>

            <div class="grid w-full max-w-80 gap-2" x-show="countdown > 0">
                @if ($isSingaPay)
                    <a href="{{ $paymentUrl ?? $payment->payment_url }}" id="btn-pay-now" x-on:click="paymentOpened = true" target="_blank" rel="noopener noreferrer" class="bq-btn bq-btn-primary w-full"><x-owner.icon name="external" class="size-5" /><span x-text="paymentOpened ? 'Buka lagi halaman pembayaran' : 'Buka halaman pembayaran'">Buka halaman pembayaran</span></a>
                @else
                    <button type="button" id="btn-pay-now" x-on:click="openPayment()" class="bq-btn bq-btn-primary w-full"><span x-text="paymentOpened ? 'Buka lagi pembayaran' : 'Buka pembayaran'">Buka pembayaran</span></button>
                @endif
                <x-ui.button id="btn-check-status" x-on:click="checkStatus(false)" x-bind:disabled="isChecking && manual"><span x-text="isChecking && manual ? 'Memeriksa…' : 'Saya sudah bayar'">Saya sudah bayar</span></x-ui.button>
            </div>
            <x-ui.button variant="primary" x-show="countdown <= 0" x-cloak :href="route('owner.subscription')">Buat pesanan baru</x-ui.button>

            <p x-show="statusMessage" x-cloak role="status" class="w-full max-w-md rounded-bq-control px-4 py-3 font-semibold" x-bind:class="{ 'bg-bq-success-bg text-bq-success': statusType === 'sukses', 'bg-bq-warning-bg text-bq-warning-copy': statusType === 'pending', 'bg-bq-danger-bg text-bq-danger': statusType === 'gagal' || statusType === 'error' }" x-text="statusMessage"></p>
            <p class="max-w-md text-bq-text-muted">QRIS, virtual account, atau e-wallet lewat {{ $isSingaPay ? 'SingaPay' : 'Midtrans' }}. Halaman ini berganti sendiri begitu pembayaran masuk.</p>
        </section>

        <aside class="grid grid-cols-[minmax(0,1fr)] gap-3">
            <section class="rounded-bq-panel bg-bq-primary-light p-4 sm:p-5" aria-label="Ringkasan pesanan">
                @include('owner.checkout.partials.checkout-summary', ['lines' => [], 'total' => $payment->jumlah])
            </section>
            <p class="px-1 text-bq-text-muted">Nomor pesanan <span class="font-semibold break-all text-bq-text">{{ $payment->order_id }}</span>, atas nama <span class="wrap-anywhere">{{ $payment->nama_pembayar }}</span>.</p>
            <a href="{{ route('owner.subscription') }}" id="btn-back-subscription" class="bq-link inline-flex min-h-11 items-center gap-2 px-1 font-semibold"><x-owner.icon name="chevron-left" class="size-4.5" />Bayar nanti, kembali ke Paket & Tagihan</a>
        </aside>
    </div>
</div>

{{-- Midtrans Snap JS --}}
@if(!empty($snapUrl) && !empty($clientKey))
<script src="{{ $snapUrl }}" data-client-key="{{ $clientKey }}"></script>
@endif

<script>
function paymentPage() {
    return {
        isChecking: false,
        manual: false,
        statusMessage: '',
        statusType: '',
        countdown: {{ $payment->expired_at ? (int) max(0, now()->diffInSeconds($payment->expired_at, false)) : 0 }},
        paymentOpened: false,
        total: {{ $payment->expired_at && $payment->created_at ? (int) max(1, $payment->created_at->diffInSeconds($payment->expired_at, false)) : 3600 }},
        countdownDisplay: '--.--',
        timer: null,
        pollTimer: null,
        isSuccessRedirecting: false,
        csrfToken: '{{ csrf_token() }}',
        callbackUrl: '{{ route("owner.checkout.callback", $payment) }}',
        checkStatusUrl: '{{ route("owner.checkout.check-status", $payment) }}',

        init() {
            this.startCountdown();
            this.startAutoPolling();

            // Dengarkan tab visibility agar saat user kembali dari app bank, langsung cek!
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden && !this.isSuccessRedirecting) {
                    this.checkStatus(true);
                }
            });

            // Auto-open Snap setelah halaman dimuat jika belum expired dan provider midtrans
            @if(($provider ?? '') === 'midtrans' && !empty($snapToken))
            this.$nextTick(() => {
                setTimeout(() => this.openPayment(), 800);
            });
            @endif
        },

        startCountdown() {
            this.updateDisplay();
            this.timer = setInterval(() => {
                this.countdown--;
                this.updateDisplay();
                if (this.countdown <= 0) {
                    clearInterval(this.timer);
                    this.stopPolling();
                    this.countdownDisplay = '00.00';
                    this.statusMessage = 'Waktu pembayaran habis. Buat pesanan baru dari Paket & Tagihan.';
                    this.statusType = 'gagal';
                }
            }, 1000);
        },

        updateDisplay() {
            if (this.countdown <= 0) {
                this.countdownDisplay = '00.00';
                return;
            }
            const mins = Math.floor(this.countdown / 60);
            const secs = this.countdown % 60;
            this.countdownDisplay = String(mins).padStart(2, '0') + '.' + String(secs).padStart(2, '0');
        },

        startAutoPolling() {
            if (this.pollTimer) clearInterval(this.pollTimer);
            this.pollTimer = setInterval(() => {
                if (!document.hidden && !this.isSuccessRedirecting) {
                    this.checkStatus(true);
                }
            }, 2500);
        },

        stopPolling() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
        },

        openPayment() {
            if (this.countdown <= 0 || this.isSuccessRedirecting) return;

            const paymentUrl = @json($paymentUrl ?? $payment->payment_url ?? null);
            if (paymentUrl) {
                window.location.href = paymentUrl;
                return;
            }

            if (typeof window.snap === 'undefined') {
                console.warn('Midtrans Snap SDK not ready');
                return;
            }

            const self = this;

            this.paymentOpened = true;
            window.snap.pay(@js($snapToken), {
                onSuccess: function(result) {
                    self.statusMessage = 'Pembayaran berhasil. Membuka invoice…';
                    self.statusType = 'sukses';
                    self.sendCallback(result);
                },
                onPending: function(result) {
                    self.statusMessage = 'Pembayaran sedang diproses. Silakan selesaikan pembayaran Anda.';
                    self.statusType = 'pending';
                    self.sendCallback(result);
                },
                onError: function(result) {
                    self.statusMessage = 'Pembayaran gagal. Silakan coba lagi.';
                    self.statusType = 'gagal';
                    self.sendCallback(result);
                },
                onClose: function() {
                    self.checkStatus(true);
                }
            });
        },

        openSnap() {
            this.openPayment();
        },

        async sendCallback(result) {
            if (this.isSuccessRedirecting) return;

            try {
                const response = await fetch(this.callbackUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken
                    },
                    body: JSON.stringify({ result: result })
                });

                const data = await response.json();
                if (data.status === 'sukses' && data.redirect) {
                    this.triggerSuccess(data.redirect);
                }
            } catch (e) {
                console.error('Callback error:', e);
            }
        },

        async checkStatus(isSilent = false) {
            if (this.isSuccessRedirecting || (this.isChecking && isSilent)) return;
            this.isChecking = true;
            this.manual = ! isSilent;

            try {
                const response = await fetch(this.checkStatusUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken
                    }
                });

                const data = await response.json();

                if (data.status === 'sukses' && data.redirect) {
                    this.triggerSuccess(data.redirect);
                    return;
                }

                if (!isSilent) {
                    this.statusMessage = data.message || 'Status pembayaran diperbarui.';
                    this.statusType = data.status || 'pending';
                }
            } catch (e) {
                if (!isSilent) {
                    this.statusMessage = 'Belum bisa memeriksa. Periksa koneksi lalu coba lagi.';
                    this.statusType = 'error';
                }
            } finally {
                this.isChecking = false;
            }
        },

        triggerSuccess(redirectUrl) {
            if (this.isSuccessRedirecting) return;
            this.isSuccessRedirecting = true;
            this.stopPolling();

            this.statusMessage = 'Pembayaran berhasil. Membuka invoice…';
            this.statusType = 'sukses';

            setTimeout(() => {
                window.location.href = redirectUrl;
            }, 1200);
        },

        destroy() {
            if (this.timer) clearInterval(this.timer);
            this.stopPolling();
        }
    }
}
</script>
@endsection
