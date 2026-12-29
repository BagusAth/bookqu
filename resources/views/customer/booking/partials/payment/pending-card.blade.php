{{--
    Waiting for payment (BQ-216): time left as a ring, the amount, and the order on one ticket. The element ids are the
    contract of partials/payment/scripts (countdown, status pill, check button, feedback banner, overlay).
--}}
@php
    $firstBooking = $displayBookings->first();
    $countdownTotal = max(900, (int) $paymentSeconds);
    $circle = 2 * M_PI * 64;
    $left = min(1, max(0, $paymentSeconds / $countdownTotal));
@endphp

<section id="state-pending-card" class="{{ $currentState === 'pending' ? 'block' : 'hidden' }} relative space-y-4">
    <div id="countdown-card" class="sf-card-raised relative overflow-hidden">
        <div class="md:flex md:items-stretch">
            <div class="flex min-w-0 grow flex-col items-center gap-4 p-5 text-center md:flex-row md:gap-8 md:p-8 md:text-left">
                <div class="sf-ring">
                    <svg viewBox="0 0 144 144" aria-hidden="true">
                        <circle class="sf-ring-track" cx="72" cy="72" r="64" />
                        <circle class="sf-ring-left" data-countdown-bar cx="72" cy="72" r="64" stroke-dasharray="{{ round($circle, 1) }}" stroke-dashoffset="{{ round($circle * (1 - $left), 1) }}" />
                    </svg>
                    <div id="countdown-progress" role="progressbar" aria-label="Sisa waktu pembayaran" aria-valuemin="0"
                        aria-valuemax="{{ $countdownTotal }}" aria-valuenow="{{ (int) $paymentSeconds }}">
                        <strong class="sf-countdown-value sf-num block text-[28px] leading-8 tracking-[-0.5px]" aria-hidden="true"><span id="countdown-min">00</span><span id="countdown-colon">.</span><span id="countdown-sec">00</span></strong>
                        <span class="block text-[13px] leading-[18px] text-sf-muted">sisa waktu</span>
                    </div>
                </div>
                <div class="min-w-0">
                    <p id="payment-status-pill" class="text-sm font-semibold text-sf-muted" role="status"><span id="payment-status-text">Menunggu pembayaran</span></p>
                    <p class="sf-num sf-amount mt-0.5 font-bold md:text-[40px]" @if (strlen($paymentTotal) > 13) data-long @endif>{{ $paymentTotal }}</p>
                    <p class="mt-1 text-sm text-sf-muted">Jadwal Anda ditahan sampai <strong class="sf-num whitespace-nowrap text-sf-text">{{ $paymentDeadline }} WIB</strong></p>
                    <p class="sf-countdown-urgent mt-1 text-[13px] font-semibold text-sf-error" role="status">Waktu bayar segera berakhir</p>
                    <p id="countdown-title" class="sr-only"><span id="countdown-title-text">Sisa waktu</span></p>
                    <div class="mt-5 hidden md:block">
                        <button type="button" id="pay-button" data-pay-button class="sf-btn sf-btn-lg px-8">Bayar sekarang</button>
                        <div class="mt-2 flex flex-wrap gap-x-5">
                            <button type="button" data-check-status aria-busy="false" class="min-h-11 text-sm font-bold text-sf-primary-text">Sudah bayar? Periksa status</button>
                            <button type="button" class="min-h-11 text-sm font-semibold text-sf-muted" x-data x-on:click="$dispatch('open-dialog', { id: 'batalkan-pesanan', trigger: $el })">Batalkan pesanan</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="sf-ticket-tear md:hidden" aria-hidden="true"></div>

            <div class="hidden w-[250px] shrink-0 flex-col justify-center border-l-2 border-dashed border-sf-divider p-6 md:flex lg:w-[300px]">
                <x-customer.service-picture :src="$ticket['picture']" :name="$ticket['service']" class="h-28 w-full rounded-sf-card-small" />
                <p class="mt-3 line-clamp-3 text-base font-bold leading-[21px] [overflow-wrap:anywhere]" title="{{ $ticket['service'] }}">{{ $ticket['service'] }}</p>
                <p class="sf-num mt-1 text-[13px] leading-[19px] text-sf-muted">{{ $ticket['date'] }} {{ $ticket['year'] }}<br>{{ $ticket['time'] }} WIB</p>
            </div>
            <details class="md:hidden">
                <summary class="sf-row">
                    <x-customer.order-line class="min-w-0 grow" :service="$ticket['service']" :image="$ticket['picture']" :lines="[$ticket['date'].' '.$ticket['year'].' · '.$ticket['time']]" />
                    <x-customer.icon name="chevron-down" :stroke="2" class="sf-row-chevron" />
                </summary>
                <div class="px-[18px] pb-[18px]">@include('customer.booking.partials.payment.price-lines')</div>
            </details>
        </div>

        <div id="loading-overlay" class="absolute inset-0 z-30 hidden items-center justify-center bg-sf-surface/95 p-4 text-center" aria-live="polite">
            <div>
                <p id="loading-spinner" class="text-[13px] text-sf-muted">Tunggu sebentar…</p>
                <span id="success-icon" class="hidden justify-center text-sf-success" aria-hidden="true"><x-customer.icon name="check" :size="28" :stroke="2.4" /></span>
                <h2 id="overlay-title" class="text-lg font-bold">Membuka pembayaran</h2>
                <p id="overlay-desc" class="mt-1 text-sm text-sf-muted">Tunggu hingga halaman siap.</p>
            </div>
        </div>
    </div>

    <div id="inline-feedback-banner" class="hidden" role="alert">
        <span id="inline-feedback-icon" aria-hidden="true"></span>
        <span id="inline-feedback-text" class="min-w-0 flex-1"></span>
        <button type="button" onclick="hideInlineFeedback()" aria-label="Tutup pesan" class="sf-btn-icon grid min-h-11 place-items-center">
            <x-customer.icon name="x" :size="16" :stroke="2" />
        </button>
    </div>

    <ol class="sf-card grid gap-3.5 p-[18px] text-sm leading-5 md:grid-cols-3 md:gap-5 md:px-8 md:py-6" aria-label="Cara bayar">
        @foreach ([['cash', 'Tekan Bayar sekarang'], ['phone', 'Pilih cara dan bayar'], ['refresh', 'Kembali, status berubah sendiri']] as [$stepIcon, $payStep])
            <li class="flex items-center gap-3.5"><span class="sf-row-icon" aria-hidden="true"><x-customer.icon :name="$stepIcon" /></span><span class="font-semibold">{{ $payStep }}</span></li>
        @endforeach
    </ol>

    <details class="sf-card hidden md:block">
        <summary class="sf-row"><span class="sf-row-icon"><x-customer.icon name="receipt" /></span><span class="min-w-0 grow text-[15px] font-bold">Rincian pesanan</span><x-customer.icon name="chevron-down" :stroke="2" class="sf-row-chevron" /></summary>
        <div class="px-[18px] pb-[18px]">@include('customer.booking.partials.payment.price-lines')</div>
    </details>

    <div class="grid justify-items-center gap-1 md:hidden">
        <button type="button" id="check-status-btn" data-check-status aria-busy="false" class="sf-btn-secondary w-full">Sudah bayar? Periksa status</button>
        <button type="button" class="min-h-11 px-3 text-sm font-semibold text-sf-muted" x-data x-on:click="$dispatch('open-dialog', { id: 'batalkan-pesanan', trigger: $el })">Batalkan pesanan</button>
    </div>
    <p class="text-center text-[13px] text-sf-muted" id="realtime-status-text" role="status">Status dipantau otomatis.</p>

    {{-- The bar sits inside the section, so it shows only while this state is shown. --}}
    <x-customer.bottom-bar class="md:hidden" aria-label="Bayar">
        <button type="button" data-pay-button class="sf-btn sf-btn-lg w-full">Bayar sekarang</button>
    </x-customer.bottom-bar>
</section>
