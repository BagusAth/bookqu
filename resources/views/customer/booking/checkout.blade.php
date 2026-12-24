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
        'participants' => $participantLimit > 1 ? (int) old('peserta', 1) : 1,
        'voucherCode' => $oldPromoCode,
        'addOnOptions' => $addOnOptions,
        'quantities' => $oldAddOnQuantities,
        'name' => old('namapelanggan', ''),
        'email' => old('email', ''),
        'phone' => old('nomorhp', ''),
        'note' => old('catatan', ''),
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
    <x-customer.step-header title="Data & pembayaran" :pattern="$branding['pattern']" :step="3" :back-url="$scheduleUrl" back-label="Kembali ke jadwal" :service="$service->namalayanan"
        :service-meta="$checkoutSummary['date'].' · '.$timeLabel" :service-image="$service->picture_url" :change-url="$scheduleUrl"
        :logo="$businessLogo ?? null" :initials="$businessInitials ?? null" :home-url="$storefrontUrl ?? null" />

    <div id="booking-checkout-root" data-tenant-slug="{{ $tenant->slug }}" x-data="customerCheckout(@js($checkoutConfig))"
        @booking-reset-submitting.window="submitting = false">
        <form id="booking-checkout-form" method="POST" @submit="submit($event)"
            action="{{ \App\Support\CustomerBookingRoutes::url('customer.booking.process-checkout', $tenant->slug) }}"
            class="sf-lift mx-auto grid max-w-[1240px] gap-3.5 px-4 md:px-8 lg:grid-cols-[minmax(0,1fr)_380px] lg:items-start lg:gap-6 lg:px-14">
            <input type="hidden" name="_token" value="{{ csrf_token() }}" x-ref="checkoutToken">
            <input type="hidden" name="checkout_fingerprint" value="{{ $checkoutFingerprint }}" x-ref="checkoutFingerprint">

            <div class="min-w-0 space-y-3.5">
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

                @include('customer.booking.partials.checkout-form')
            </div>

            {{-- Desktop: sticky summary with the pay button. --}}
            <x-customer.summary-panel class="hidden lg:block" eyebrow="Ringkasan reservasi" :title="$service->namalayanan" :image="$service->picture_url">
                @include('customer.booking.partials.checkout-summary-desktop')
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
