@extends('customer.layouts.booking-shell')

@section('title', 'Invoice')
@section('immersive', true)

@php
    // Right after paying (storefront route) the ticket comes first; opened from Kelola it is the invoice alone (BQ-216).
    $isSuccess = request()->routeIs('customer.booking.*');
    $isPaid = $invoice['status'] === 'Lunas';
    $statusLabel = $isPaid && $invoice['isFree'] ? 'Gratis' : $invoice['status'];
    $sentTo = $invoice['email'] ? 'Bukti dikirim ke '.$invoice['email'] : 'Reservasi Anda sudah terkonfirmasi';
@endphp

@section('content')
    @if ($isSuccess)
        <x-customer.step-header :title="$invoice['isFree'] ? 'Reservasi berhasil' : 'Pembayaran berhasil'" :done="$sentTo" :pattern="$branding['pattern']" :business="$tenant->namabisnis"
            :back-url="$invoiceBackUrl" back-label="Kembali" :logo="$invoice['logo']" :initials="$businessInitials ?? 'BQ'" :home-url="$storefrontUrl ?? null" :wa-url="$merchantWaUrl ?? null" width="max-w-[1180px]" />

        <div class="sf-lift mx-auto grid max-w-[1180px] gap-3.5 px-4 pb-6 print:mt-0 md:px-8 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start lg:gap-5 lg:px-14">
            <x-customer.ticket class="no-print lg:col-start-1" :ticket="$ticket" :status="$statusLabel" :tone="$isPaid ? 'success' : 'neutral'" :code="$invoice['sessions'][0]['code']" :location="$tenant->alamat" :struck="$invoice['isCancelled']" />
            <details class="sf-card order-3 min-w-0 overflow-hidden md:order-2 lg:col-start-1 print:shadow-none" data-print>
                    <summary class="sf-row no-print">
                        <span class="sf-row-icon"><x-customer.icon name="receipt" /></span>
                        <span class="min-w-0 grow"><span class="sf-num block text-[15px] font-bold leading-5">Invoice · {{ $invoice['amount'] }}</span><span class="mt-0.5 block text-[13px] leading-[18px] text-sf-muted">{{ $invoice['isFree'] ? 'Dibuat' : 'Dibayar' }} {{ $invoice['shortDate'] }}</span></span>
                        <x-customer.icon name="chevron-down" :stroke="2" class="sf-row-chevron" />
                    </summary>
                    <div class="px-[18px] pb-[18px] pt-1 md:px-6">@include('customer.booking.partials.invoice-sheet')</div>
                </details>

            <div class="no-print order-2 grid min-w-0 gap-4 md:order-3 md:rounded-sf-card md:bg-sf-surface md:p-6 md:shadow-sf-card lg:col-start-2 lg:row-span-2 lg:row-start-1">
                <div class="flex justify-between gap-2 py-1">
                    @unless ($invoice['isCancelled'])
                        <x-customer.quick icon="calendar-add" label="Kalender" name="Tambahkan ke Google Calendar" :href="$calendarUrl" />
                    @endunless
                    @if ($mapsUrl)
                        <x-customer.quick icon="map-pin" label="Arah" name="Petunjuk arah" :href="$mapsUrl" />
                    @endif
                    @unless ($invoice['isCancelled'])
                        <x-customer.quick icon="share" label="Bagikan" name="Bagikan ke WhatsApp" :href="$shareUrl" />
                    @endunless
                    <x-customer.quick icon="download" label="Unduh" name="Unduh invoice" onclick="window.print()" />
                </div>
                @if ($manageUrl)
                    <a href="{{ $manageUrl }}" class="sf-btn sf-btn-lg w-full">Kelola reservasi</a>
                @endif
                <p class="hidden text-center text-[13px] text-sf-muted [overflow-wrap:anywhere] md:block">{{ $sentTo }}</p>
            </div>
        </div>
    @else
        <x-customer.step-header title="Invoice pembayaran" :pattern="$branding['pattern']" :business="$tenant->namabisnis" :back-url="$invoiceBackUrl" back-label="Kembali ke kelola reservasi"
            :logo="$invoice['logo']" :initials="$businessInitials ?? 'BQ'" :home-url="$storefrontUrl ?? null" width="max-w-[820px]">
            <x-slot:actions>
                <button type="button" class="sf-btn-secondary shrink-0 px-3.5 text-sm" onclick="window.print()" aria-label="Unduh atau cetak invoice">
                    <x-customer.icon name="download" :size="18" />Unduh
                </button>
            </x-slot:actions>
        </x-customer.step-header>

        <div class="sf-lift mx-auto max-w-[820px] px-4 pb-6 print:mt-0 md:px-8 lg:px-14">
            <section aria-labelledby="judul-invoice" class="sf-card-raised p-[18px] md:p-[26px] print:shadow-none">
                @include('customer.booking.partials.invoice-sheet')
            </section>
        </div>
    @endif
@endsection

@section('scripts')
    @if ($isSuccess)
        <script>
            // The order exists: what was typed for it is no longer kept in this tab.
            try { sessionStorage.removeItem('bookqu_checkout_draft:' + @js($tenant->slug)); } catch { /* storage is off */ }
            // A closed fold does not print.
            addEventListener('beforeprint', () => document.querySelector('[data-print]').open = true);
        </script>
    @endif
@endsection
