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
        <div id="countdown-card" class="sf-card-raised relative overflow-hidden">
            <div class="p-[18px] md:p-8 md:pb-7">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span id="payment-status-pill" class="sf-pill" data-tone="warning" role="status"><span id="payment-status-text">Menunggu pembayaran</span></span>
                    <span class="sf-num text-[13px] text-sf-muted">No. {{ $payment->order_id }}</span>
                </div>
                <p class="mt-5 text-sm font-semibold text-sf-muted md:mt-7">Total pembayaran</p>
                <p class="sf-num text-[42px] font-bold leading-[1.15] tracking-[-1.2px] md:text-[60px] md:tracking-[-2px]">{{ $paymentTotal }}</p>

                {{-- Time left in one line, with a thin bar that runs down. --}}
                <div class="mt-3.5 flex items-center gap-2 text-sm md:mt-4 md:text-[15px]">
                    <x-customer.icon name="clock" :size="18" :stroke="2" class="text-sf-warning" />
                    <strong class="sf-countdown-value sf-num" aria-hidden="true"><span id="countdown-min">00</span><span id="countdown-colon">.</span><span id="countdown-sec">00</span></strong>
                    <span class="min-w-0 text-[13px] text-sf-muted md:text-[15px]">Jadwal Anda ditahan sampai <span class="sf-num whitespace-nowrap font-semibold text-sf-text">{{ $paymentDeadline }} WIB</span></span>
                </div>
                <div id="countdown-progress" role="progressbar" aria-label="Sisa waktu pembayaran" aria-valuemin="0"
                    aria-valuemax="{{ $countdownTotal }}" aria-valuenow="{{ (int) $paymentSeconds }}" class="sf-timebar mt-2.5">
                    <span data-countdown-bar style="width: {{ round(min(100, max(0, $paymentSeconds / $countdownTotal * 100))) }}%"></span>
                </div>
                <p class="sf-countdown-urgent mt-2 text-[13px] font-semibold text-sf-error" role="status">Waktu bayar segera berakhir</p>
                <p id="countdown-title" class="sr-only"><span id="countdown-title-text">Sisa waktu</span></p>

                <button type="button" id="pay-button" data-pay-button class="sf-btn sf-btn-lg mt-6 hidden min-h-[60px] w-full text-[17px] md:inline-flex">Bayar sekarang</button>
                <button type="button" id="check-status-btn" data-check-status aria-busy="false" class="sf-btn-secondary mt-4 w-full md:mt-2.5">Sudah bayar? Periksa status</button>
            </div>

            <div class="sf-ticket-tear" aria-hidden="true"></div>

            <div class="p-[18px] md:px-8 md:py-6">
                <h2 class="text-[15px] font-bold">Cara bayar</h2>
                <ol class="mt-3 grid gap-2.5 text-sm leading-5 md:grid-cols-3 md:gap-5">
                    @foreach (['Pilih Bayar sekarang, lalu pilih metodenya.', 'Ikuti petunjuk di halaman pembayaran.', 'Kembali ke sini. Status berubah sendiri saat pembayaran diterima.'] as $payStep)
                        <li class="flex gap-3 md:flex-col md:gap-2"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-sf-tint-strong text-[13px] font-bold text-sf-primary-text" aria-hidden="true">{{ $loop->iteration }}</span><span class="pt-0.5 md:pt-0">{{ $payStep }}</span></li>
                    @endforeach
                </ol>
                <p class="mt-3.5 text-[13px] text-sf-muted">Bila waktunya lewat, jadwal dilepas dan Anda perlu memesan lagi.</p>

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
                @include('customer.booking.partials.payment.action-buttons')
            </div>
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

        <aside aria-label="Rincian reservasi" class="sf-card mt-4 overflow-hidden lg:mt-0" x-data="{ detailsOpen: false }">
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
                        <dd class="sf-num text-right font-semibold">{{ $sessionRanges[$booking->id]->start->locale('id')->translatedFormat('D, j M Y') }} · {{ $sessionRanges[$booking->id]->displayLabel() }} WIB</dd>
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
