@extends('customer.layouts.booking-shell')

@section('title', 'Data & pembayaran')
@section('immersive', true)
@section('bottom_bar', true)

@php
    $scheduleUrl = \App\Support\CustomerBookingRoutes::url('customer.booking.schedule', $tenant->slug);
    $oldAddOnQuantities = collect(old('selected_addons', []))->pluck('quantity', 'id')->filter(fn ($quantity) => is_numeric($quantity))->all();
    $oldPromoCode = is_string(old('voucher_code')) ? old('voucher_code') : '';
    $checkoutConfig = [
        'slug' => $tenant->slug,
        'quoteUrl' => \App\Support\CustomerBookingRoutes::url('customer.booking.validate-voucher', $tenant->slug),
        'total' => $checkoutSummary['total'],
        'participants' => (int) old('peserta', 1),
        'voucherCode' => $oldPromoCode,
        'addOnOptions' => $addOnOptions,
        'quantities' => $oldAddOnQuantities,
        'name' => old('namapelanggan', ''),
        'email' => old('email', ''),
        'phone' => old('nomorhp', ''),
    ];
    $sessionTimes = collect($checkoutSummary['sessions'])->pluck('time');
    $timeLabel = $sessionTimes->count() > 1
        ? \Illuminate\Support\Str::before($sessionTimes->first(), ' – ').' – '.\Illuminate\Support\Str::after($sessionTimes->last(), ' – ')
        : $sessionTimes->first();
    $policyLines = [
        'Jadwal bisa diubah sendiri paling lambat '.($bookingPolicy['reschedule_before_hours'] ?? 24).' jam sebelum sesi.',
        ($bookingPolicy['refunds_enabled'] ?? false)
            ? 'Pengembalian dana bisa diajukan paling lambat '.($bookingPolicy['cancel_before_hours'] ?? 24).' jam sebelum sesi dan ditinjau bisnis.'
            : 'Pembatalan dan pengembalian dana diatur lewat bisnis.',
        'Jadwal ditahan selama pembayaran berlangsung.',
    ];
@endphp

@section('content')
    <x-customer.step-header title="Data & pembayaran" :step="3" :back-url="$scheduleUrl" back-label="Kembali ke jadwal" :service="$service->namalayanan"
        :service-meta="$checkoutSummary['date'].' · '.$timeLabel" :service-image="$service->picture_url" :change-url="$scheduleUrl" overlap />

    <div id="booking-checkout-root" data-tenant-slug="{{ $tenant->slug }}" x-data="customerCheckout(@js($checkoutConfig))"
        @booking-reset-submitting.window="submitting = false">
        <form id="booking-checkout-form" method="POST" @submit="submit($event)"
            action="{{ \App\Support\CustomerBookingRoutes::url('customer.booking.process-checkout', $tenant->slug) }}"
            class="relative mx-auto grid max-w-[1240px] gap-3.5 px-4 md:px-8 lg:grid-cols-[minmax(0,1fr)_380px] lg:items-start lg:gap-6 lg:px-14">
            <input type="hidden" name="_token" value="{{ csrf_token() }}" x-ref="checkoutToken">
            <input type="hidden" name="checkout_fingerprint" value="{{ $checkoutFingerprint }}" x-ref="checkoutFingerprint">

            <div class="-mt-[46px] min-w-0 space-y-3.5 lg:-mt-12">
                {{-- Phone: collapsible order summary on the header. --}}
                <section aria-label="Ringkasan pesanan" class="sf-card overflow-hidden md:hidden" x-data="{ summaryOpen: false }">
                    <button type="button" class="flex w-full items-center gap-3.5 p-3 text-left" x-on:click="summaryOpen = !summaryOpen"
                        x-bind:aria-expanded="summaryOpen.toString()" aria-controls="ringkasan-ponsel">
                        <x-customer.service-picture :src="$service->picture_url" :name="$service->namalayanan" class="size-16 rounded-sf-card-small" />
                        <span class="min-w-0 grow">
                            <span class="line-clamp-2 text-base font-bold leading-[21px]" title="{{ $service->namalayanan }}">{{ $service->namalayanan }}</span>
                            <span class="sf-num mt-0.5 block text-[13px] text-sf-muted">{{ $checkoutSummary['date'] }}, {{ $timeLabel }}</span>
                            <span class="block text-[13px] font-bold text-sf-primary-text" x-text="summaryOpen ? 'Tutup rincian' : 'Lihat rincian'">Lihat rincian</span>
                        </span>
                        <x-customer.icon name="chevron-down" :stroke="2" class="text-sf-muted transition-transform duration-150 motion-reduce:transition-none" x-bind:class="summaryOpen && 'rotate-180'" />
                    </button>
                    <div id="ringkasan-ponsel" x-show="summaryOpen" x-cloak class="border-t border-sf-divider px-4 pb-4 pt-3">
                        <dl class="space-y-2.5 text-sm">
                            @include('customer.partials.booking.checkout-summary-desktop')
                            <div class="flex justify-between gap-4 border-t border-sf-divider pt-2.5 text-[15px] font-bold">
                                <dt>Total</dt>
                                <dd class="sf-num" x-text="totalLabel">{{ $checkoutSummary['total'] }}</dd>
                            </div>
                        </dl>
                        <a href="{{ $scheduleUrl }}" class="sf-btn-secondary mt-3 w-full">Ubah jadwal</a>
                    </div>
                </section>

                @if ($pendingCheckout)
                    <x-customer.status-note tone="warning" title="Pembayaran sebelumnya belum selesai">
                        {{ $pendingCheckout['service'] }} · {{ $pendingCheckout['date'] }} · <span class="sf-num">{{ $pendingCheckout['times'] }} WIB</span>.
                        Bayar sebelum <span class="sf-num">{{ $pendingCheckout['deadline'] }}</span> atau batalkan dulu dari halaman pembayaran.
                        <a href="{{ $pendingCheckout['url'] }}" class="mt-1 block font-bold underline">Lanjutkan pembayaran</a>
                    </x-customer.status-note>
                @endif

                @if ($errors->any())
                    <x-customer.status-note tone="danger" role="alert" :title="'Periksa '.$errors->count().' isian.'">{{ $errors->first() }}</x-customer.status-note>
                @endif

                @include('customer.partials.booking.checkout-form')
            </div>

            {{-- Desktop: sticky summary with the pay button. --}}
            <x-customer.summary-panel class="relative hidden lg:-mt-12 lg:block" eyebrow="Ringkasan reservasi" :title="$service->namalayanan" :image="$service->picture_url">
                @include('customer.partials.booking.checkout-summary-desktop')
                <x-slot:total><span x-text="totalLabel">{{ $checkoutSummary['total'] }}</span></x-slot:total>
                <x-slot:action>
                    <button type="submit" id="submit-checkout-btn" class="sf-btn sf-btn-lg w-full" disabled
                        :disabled="!ready || submitting" :aria-busy="submitting.toString()">
                        Lanjut ke pembayaran
                    </button>
                </x-slot:action>
                <x-slot:note>
                    <ul class="space-y-1">
                        @foreach ($policyLines as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                    </ul>
                </x-slot:note>
            </x-customer.summary-panel>

            <x-customer.bottom-bar aria-label="Total dan pembayaran">
                <x-slot:summary>
                    <p class="text-[13px] text-sf-muted">Total</p>
                    <p class="sf-num text-xl font-bold" x-text="totalLabel">{{ $checkoutSummary['total'] }}</p>
                </x-slot:summary>
                <button type="submit" id="mobile-submit-checkout-btn" class="sf-btn sf-btn-lg px-6" disabled
                    :disabled="!ready || submitting" :aria-busy="submitting.toString()">Lanjut ke pembayaran</button>
            </x-customer.bottom-bar>
        </form>
    </div>
@endsection

@section('scripts')
    @vite('resources/js/customer/checkout.js')
@endsection
