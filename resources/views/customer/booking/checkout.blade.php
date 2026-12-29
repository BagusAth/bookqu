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
        'participants' => $participantLimit > 1 ? min($seatsLeft, max(1, (int) old('peserta', 1))) : 1,
        'maxParticipants' => $seatsLeft,
        'voucherCode' => $oldPromoCode,
        'addOnOptions' => $addOnOptions,
        'quantities' => $oldAddOnQuantities,
        'name' => old('namapelanggan', ''),
        'email' => old('email', ''),
        'phone' => old('nomorhp', ''),
        'note' => old('catatan', ''),
        'refused' => $errors->any(),
    ];
    $submitLabel = $checkoutSummary['total'] === 'Rp0' ? 'Buat reservasi' : 'Lanjut ke pembayaran';
    $sessionTimes = collect($checkoutSummary['sessions'])->pluck('time');
    $timeLabel = $sessionTimes->count() > 1
        ? \Illuminate\Support\Str::before($sessionTimes->first(), ' – ').' – '.\Illuminate\Support\Str::after($sessionTimes->last(), ' – ')
        : $sessionTimes->first();
    $policy = 'Ubah jadwal sampai '.($bookingPolicy['reschedule_before_hours'] ?? 24).' jam sebelum sesi. '
        .(($bookingPolicy['refunds_enabled'] ?? false)
            ? 'Pengembalian dana bisa diajukan sampai '.($bookingPolicy['cancel_before_hours'] ?? 24).' jam sebelum sesi dan ditinjau bisnis.'
            : 'Pembatalan dan pengembalian dana diatur lewat bisnis.');
    // Errors that belong to no field on this page.
    $generalErrors = collect($errors->getMessages())->except(['namapelanggan', 'email', 'nomorhp', 'catatan', 'peserta', 'voucher_code'])->flatten();
@endphp

@section('content')
    <x-customer.step-header title="Data & pembayaran" :pattern="$branding['pattern']" :step="3" :business="$tenant->namabisnis" :back-url="$scheduleUrl" back-label="Kembali ke jadwal"
        :logo="$businessLogo ?? null" :initials="$businessInitials ?? null" :home-url="$storefrontUrl ?? null" width="max-w-[1120px]" />

    <div id="booking-checkout-root" data-tenant-slug="{{ $tenant->slug }}" x-data="customerCheckout(@js($checkoutConfig))"
        @booking-reset-submitting.window="submitting = false">
        <form id="booking-checkout-form" method="POST" x-ref="form" @submit="submit($event)"
            action="{{ \App\Support\CustomerBookingRoutes::url('customer.booking.process-checkout', $tenant->slug) }}"
            class="sf-lift mx-auto grid max-w-[1120px] gap-3.5 px-4 md:grid-cols-[minmax(0,1fr)_290px] md:items-start md:gap-5 md:px-8 lg:grid-cols-[minmax(0,1fr)_380px] lg:gap-6 lg:px-14">
            <input type="hidden" name="_token" value="{{ csrf_token() }}" x-ref="checkoutToken">
            <input type="hidden" name="checkout_fingerprint" value="{{ $checkoutFingerprint }}" x-ref="checkoutFingerprint">

            <div class="min-w-0 space-y-3.5">
                <x-customer.order-line class="sf-card-raised p-3.5 md:hidden" :service="$service->namalayanan" :image="$service->picture_url"
                    :lines="[$checkoutSummary['date'].' · '.$timeLabel, $checkoutSummary['staff'] ? 'Staf: '.$checkoutSummary['staff'] : null]">
                    <a href="{{ $scheduleUrl }}" class="grid min-h-11 shrink-0 place-items-center px-1 text-sm font-bold text-sf-primary-text">Ganti</a>
                </x-customer.order-line>

                @if ($pendingCheckout)
                    <x-customer.status-note tone="warning" title="Pembayaran sebelumnya belum selesai">
                        {{ $pendingCheckout['service'] }} · {{ $pendingCheckout['date'] }} · <span class="sf-num">{{ $pendingCheckout['times'] }} WIB</span>.
                        Bayar sebelum <span class="sf-num">{{ $pendingCheckout['deadline'] }}</span> atau batalkan dulu dari halaman pembayaran.
                        <a href="{{ $pendingCheckout['url'] }}" class="mt-1 block font-bold underline">Lanjutkan pembayaran</a>
                    </x-customer.status-note>
                @endif

                @if ($generalErrors->isNotEmpty())
                    <x-customer.status-note tone="danger" role="alert">{{ $generalErrors->first() }}</x-customer.status-note>
                @endif

                @include('customer.booking.partials.checkout-form')
            </div>

            {{-- From tablet up: sticky summary with the pay button. --}}
            <x-customer.summary-panel class="hidden md:sticky md:top-6 md:block" eyebrow="Ringkasan reservasi" :title="$service->namalayanan" :image="$service->picture_url" :image-name="$service->namalayanan">
                @include('customer.booking.partials.checkout-summary-desktop')
                <x-slot:total><span x-text="totalLabel">{{ $checkoutSummary['total'] }}</span></x-slot:total>
                <x-slot:action>
                    <button type="submit" id="submit-checkout-btn" class="sf-btn sf-btn-lg w-full" disabled
                        :disabled="submitting" :aria-busy="(submitting || submitWhenReady).toString()" x-text="submitLabel">{{ $submitLabel }}</button>
                </x-slot:action>
                <x-slot:note>{{ $policy }}</x-slot:note>
            </x-customer.summary-panel>

            <x-customer.bottom-bar wrap class="md:hidden" aria-label="Total dan pembayaran">
                <x-slot:summary>
                    <button type="button" class="-my-1 block min-h-11 max-w-full text-left" x-on:click="$dispatch('open-dialog', { id: 'rincian-harga', trigger: $el })">
                        <span class="flex items-center gap-1 whitespace-nowrap text-[13px] font-semibold leading-[18px] text-sf-primary-text">Lihat rincian<x-customer.icon name="chevron-down" :size="14" :stroke="2.4" class="rotate-180" /></span>
                        <span class="sf-num block text-lg font-bold leading-6" x-text="totalLabel">{{ $checkoutSummary['total'] }}</span>
                    </button>
                </x-slot:summary>
                <button type="submit" id="mobile-submit-checkout-btn" class="sf-btn sf-btn-lg shrink-0 grow max-[379px]:px-3 max-[379px]:text-sm" disabled
                    :disabled="submitting" :aria-busy="(submitting || submitWhenReady).toString()" x-text="submitLabel">{{ $submitLabel }}</button>
            </x-customer.bottom-bar>
        </form>

        <x-customer.sheet id="rincian-harga" title="Rincian harga">
            <dl class="space-y-2.5 text-sm">
                @include('customer.booking.partials.checkout-summary-desktop')
                <div class="flex justify-between gap-4 border-t border-sf-divider pt-3 text-base font-bold">
                    <dt>Total</dt>
                    <dd class="sf-num" x-text="totalLabel">{{ $checkoutSummary['total'] }}</dd>
                </div>
            </dl>
        </x-customer.sheet>
    </div>
@endsection

@section('scripts')
    @vite(['resources/js/shared/ui.js', 'resources/js/customer/checkout.js'])
@endsection
