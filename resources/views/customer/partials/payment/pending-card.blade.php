{{--
    Waiting for payment (design A §7.4). The element ids are the contract of partials/payment/scripts
    (countdown, status pill, check button, feedback banner, overlay); keep them when changing the markup.
--}}
@php
    $firstBooking = $displayBookings->first();
    $countdownTotal = max(900, (int) $paymentSeconds);
@endphp

<section id="state-pending-card" class="{{ $currentState === 'pending' ? 'block' : 'hidden' }} relative space-y-4">
    <div class="lg:grid lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start lg:gap-6">
        <div id="countdown-card" class="sf-card relative -mt-14 md:-mt-16 overflow-hidden p-[18px] md:p-7">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span id="payment-status-pill" class="sf-pill" data-tone="warning" role="status"><span id="payment-status-text">Menunggu pembayaran</span></span>
                <span class="sf-num text-[13px] text-sf-muted">No. {{ $payment->order_id }}</span>
            </div>

            <div class="mt-4 flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-sm text-sf-muted">Total pembayaran</p>
                    <p class="sf-num mt-0.5 text-[30px] font-bold leading-[1.15] tracking-[-0.6px] md:text-[42px]">{{ $paymentTotal }}</p>
                </div>
                <div id="countdown-progress" role="progressbar" aria-label="Sisa waktu pembayaran" aria-valuemin="0"
                    aria-valuemax="{{ $countdownTotal }}" aria-valuenow="{{ (int) $paymentSeconds }}" class="sf-ring size-24 shrink-0 md:size-28">
                    <svg viewBox="0 0 92 92" fill="none" stroke-width="7" stroke-linecap="round" aria-hidden="true" class="absolute inset-0 size-full -rotate-90">
                        <circle cx="46" cy="46" r="41" class="sf-ring-track" />
                        <circle cx="46" cy="46" r="41" class="sf-ring-value" data-countdown-ring pathLength="100" stroke-dasharray="100"
                            style="stroke-dashoffset: {{ 100 - round(min(100, max(0, $paymentSeconds / $countdownTotal * 100))) }}" />
                    </svg>
                    <span class="sf-countdown-value sf-num text-[21px] font-bold md:text-2xl" aria-hidden="true"><span id="countdown-min">00</span><span id="countdown-colon">.</span><span id="countdown-sec">00</span></span>
                </div>
            </div>
            <p class="sf-countdown-urgent mt-2 text-right text-[13px] font-semibold text-sf-error" role="status">Waktu bayar segera berakhir</p>
            <p id="countdown-title" class="sr-only"><span id="countdown-title-text">Sisa waktu</span></p>
            <x-customer.status-note tone="warning" icon="clock" class="mt-4">Jadwal Anda ditahan sampai <strong class="sf-num">{{ $paymentDeadline }} WIB</strong>. Setelah itu jadwal dilepas.</x-customer.status-note>

            <div class="mt-[22px] hidden flex-wrap gap-2.5 md:flex">
                <button type="button" id="pay-button" data-pay-button class="sf-btn sf-btn-lg min-h-[54px] flex-[2_1_220px] text-base">Bayar sekarang</button>
                <button type="button" id="check-status-btn" data-check-status aria-busy="false" class="sf-btn-secondary min-h-[54px] flex-[1_1_180px]">Periksa status</button>
            </div>
            <button type="button" data-check-status aria-busy="false" class="sf-btn-secondary mt-4 w-full md:hidden">Periksa status</button>

            <div class="mt-5 border-t border-sf-divider pt-4">
                <h2 class="text-[15px] font-bold">Cara bayar</h2>
                <ol class="mt-2.5 grid gap-2.5 text-sm leading-5">
                    @foreach (['Pilih Bayar sekarang, lalu pilih metodenya.', 'Ikuti petunjuk di halaman pembayaran.', 'Kembali ke sini. Status berubah sendiri saat pembayaran diterima.'] as $payStep)
                        <li class="flex gap-3"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-sf-tint-strong text-[13px] font-bold text-sf-primary-text" aria-hidden="true">{{ $loop->iteration }}</span><span class="pt-0.5">{{ $payStep }}</span></li>
                    @endforeach
                </ol>
            </div>

            <div id="inline-feedback-banner" class="hidden" role="alert">
                <span id="inline-feedback-icon" aria-hidden="true"></span>
                <span id="inline-feedback-text" class="min-w-0 flex-1"></span>
                <button type="button" onclick="hideInlineFeedback()" aria-label="Tutup pesan" class="sf-btn-icon grid min-h-11 place-items-center">
                    <x-customer.icon name="x" :size="16" :stroke="2" />
                </button>
            </div>

            <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2">
                <span class="inline-flex items-center gap-2.5 text-[13px] text-sf-muted">
                    <span class="size-2 rounded-full bg-sf-success shadow-[0_0_0_4px_var(--sf-success-bg)]" aria-hidden="true"></span>
                    <span id="realtime-status-text" role="status">Status dipantau otomatis.</span>
                </span>
                @include('customer.partials.payment.action-buttons')
            </div>

            <div id="loading-overlay" class="absolute inset-0 z-30 hidden items-center justify-center bg-sf-surface/95 p-4 text-center" aria-live="polite">
                <div>
                    <p id="loading-spinner" class="text-[13px] text-sf-muted">Mohon tunggu…</p>
                    <span id="success-icon" class="hidden justify-center text-sf-success" aria-hidden="true"><x-customer.icon name="check" :size="28" :stroke="2.4" /></span>
                    <h2 id="overlay-title" class="text-lg font-bold">Membuka pembayaran</h2>
                    <p id="overlay-desc" class="mt-1 text-sm text-sf-muted">Tunggu hingga halaman siap.</p>
                </div>
            </div>
        </div>

        <aside aria-label="Rincian reservasi" class="sf-card mt-3 overflow-hidden md:mt-4 lg:-mt-16" x-data="{ detailsOpen: false }">
            @php
                $firstService = $firstBooking?->layanan;
                $serviceName = $firstService?->namalayanan ?? 'Reservasi';
            @endphp
            <button type="button" class="flex w-full items-center gap-3.5 p-3 text-left md:hidden"
                x-on:click="detailsOpen = !detailsOpen" x-bind:aria-expanded="detailsOpen.toString()" aria-controls="rincian-pembayaran">
                <x-customer.service-picture :src="$firstService?->picture_url" :name="$serviceName" class="size-14 rounded-sf-card-small" />
                <span class="min-w-0 grow">
                    <span class="line-clamp-2 text-[15px] font-bold leading-5" title="{{ $serviceName }}">{{ $serviceName }}</span>
                    <span class="block text-[13px] font-bold text-sf-primary-text" x-text="detailsOpen ? 'Tutup rincian' : 'Lihat rincian'">Lihat rincian</span>
                </span>
                <x-customer.icon name="chevron-down" :stroke="2" class="text-sf-muted transition-transform duration-150 motion-reduce:transition-none" x-bind:class="detailsOpen && 'rotate-180'" />
            </button>
            <div class="hidden md:block">
                <x-customer.service-picture :src="$firstService?->picture_url" :name="$serviceName" class="h-32 w-full" />
                <p class="px-5 pt-4 text-[13px] text-sf-muted">Rincian reservasi</p>
                <p class="px-5 text-lg font-bold leading-6">{{ $serviceName }}</p>
            </div>
            <dl id="rincian-pembayaran" class="flex-col gap-2.5 px-5 py-4 text-sm md:flex" x-bind:class="detailsOpen ? 'flex' : 'hidden'">
                @foreach ($displayBookings as $booking)
                    <div class="flex justify-between gap-3">
                        <dt class="text-sf-muted">{{ $loop->count > 1 ? ($booking->layanan?->namalayanan ?? 'Sesi') : 'Jadwal' }}</dt>
                        <dd class="sf-num text-right font-semibold">{{ $sessionRanges[$booking->id]->start->locale('id')->translatedFormat('D, d M Y') }} · {{ $sessionRanges[$booking->id]->displayLabel() }} WIB</dd>
                    </div>
                @endforeach
                @if ($firstBooking?->staff)
                    <div class="flex justify-between gap-3">
                        <dt class="text-sf-muted">Staf</dt>
                        <dd class="text-right font-semibold">{{ $firstBooking->staff->name }}</dd>
                    </div>
                @endif
                @if ($firstBooking?->namapelanggan)
                    <div class="flex justify-between gap-3">
                        <dt class="text-sf-muted">Pemesan</dt>
                        <dd class="text-right font-semibold">{{ $firstBooking->namapelanggan }}</dd>
                    </div>
                @endif
                @if ($sessionAmounts !== [] || $paymentExtras !== [])
                    <div class="mt-1 flex flex-col gap-2.5 border-t border-sf-divider pt-3">
                        @foreach ($displayBookings as $booking)
                            @isset($sessionAmounts[$booking->id])
                                <div class="flex justify-between gap-3">
                                    <dt class="text-sf-muted">Sesi @if ($loop->count > 1)<span class="sf-num">{{ $sessionRanges[$booking->id]->displayLabel() }}</span>@endif</dt>
                                    <dd class="sf-num whitespace-nowrap">{{ $sessionAmounts[$booking->id] }}</dd>
                                </div>
                            @endisset
                        @endforeach
                        @foreach ($paymentExtras as $extra)
                            <div class="flex justify-between gap-3">
                                <dt class="min-w-0 text-sf-muted">{{ $extra['label'] }}</dt>
                                <dd @class(['sf-num whitespace-nowrap', 'text-sf-success' => $extra['discount']])>{{ $extra['amount'] }}</dd>
                            </div>
                        @endforeach
                    </div>
                @endif
                <div class="flex justify-between gap-3 border-t border-sf-divider pt-2.5">
                    <dt class="text-sf-muted">Total</dt>
                    <dd class="sf-num text-right font-bold">{{ $paymentTotal }}</dd>
                </div>
            </dl>
        </aside>
    </div>

    {{-- The bar sits inside the section, so it shows only while this state is shown. --}}
    <x-customer.bottom-bar class="md:hidden" aria-label="Bayar">
        <button type="button" data-pay-button class="sf-btn sf-btn-lg w-full">Bayar sekarang · <span class="sf-num">{{ $paymentTotal }}</span></button>
    </x-customer.bottom-bar>
</section>
