@extends('layouts.owner-layout')

@section('title', 'Invoice paket')

@php
    $paidAt = $payment->updated_at?->copy()->timezone('Asia/Jakarta')->locale('id');
    $planLabel = \App\Domain\Subscription\PlanCapability::label($plan->namapaket);
@endphp

@section('content')
<div class="bq-page">
    @include('owner.partials.checkout-steps', ['step' => 3])
    <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <section id="invoice-card" class="bq-rows order-2 p-5 sm:p-7 @4xl/page:order-1" aria-labelledby="invoice-title">
            <header class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3"><img src="{{ asset('images/logo.png') }}" alt="BookQu" class="h-7 w-auto"><h2 id="invoice-title" class="text-xl font-bold text-bq-ink">Invoice</h2></div>
                <x-ui.status-dot tone="success" class="font-bold">Lunas</x-ui.status-dot>
            </header>
            <dl class="mt-6 grid gap-4 sm:grid-cols-3">
                <div class="min-w-0"><dt class="text-bq-text-muted">Nomor pesanan</dt><dd class="font-bold break-all text-bq-ink">{{ $payment->order_id }}</dd></div>
                <div><dt class="text-bq-text-muted">Dibayar</dt><dd class="font-bold text-bq-ink">{{ $paidAt?->translatedFormat('j F Y, H.i') }}</dd><dd class="text-bq-text-muted">{{ $payment->metode === 'singapay' ? 'SingaPay' : \Illuminate\Support\Str::headline((string) $payment->metode) }}</dd></div>
                <div class="min-w-0"><dt class="text-bq-text-muted">Kepada</dt><dd class="font-bold break-words text-bq-ink">{{ $payment->nama_pembayar }}</dd><dd class="break-words text-bq-text-muted">{{ $tenant->namabisnis }}</dd><dd class="break-all text-bq-text-muted">{{ $payment->email_pembayar }}</dd></div>
            </dl>
            {{-- AC-PKT-04: the invoice shows what was paid, never the plan's current price --}}
            <table class="mt-6 w-full border-t border-bq-border">
                <thead><tr class="text-bq-small text-bq-text-muted"><th class="py-3 text-left font-medium">Paket</th><th class="py-3 text-right font-medium">Jumlah</th></tr></thead>
                <tbody><tr class="border-t border-bq-border"><td class="py-3.5"><b class="text-bq-ink">Paket {{ $planLabel }}, 1 bulan</b>@if ($subscription?->langganan_berakhir)<span class="block text-bq-text-muted">Aktif sampai {{ $subscription->langganan_berakhir->locale('id')->translatedFormat('j M Y') }}</span>@endif</td><td class="bq-num py-3.5 text-right font-semibold whitespace-nowrap text-bq-ink">{{ \App\Support\Rupiah::format($payment->jumlah) }}</td></tr></tbody>
                <tfoot><tr class="border-t border-bq-border"><th class="pt-4 text-left text-bq-form font-bold text-bq-ink">Total</th><td class="bq-num pt-4 text-right text-3xl font-bold whitespace-nowrap text-bq-ink">{{ \App\Support\Rupiah::format($payment->jumlah) }}</td></tr></tfoot>
            </table>
            @if ($payment->catatan)<p class="mt-5 rounded-bq-control bg-bq-background px-4 py-3"><b class="text-bq-ink">Catatan.</b> {{ $payment->catatan }}</p>@endif
        </section>
        <section class="bq-ringed bq-ringed-success order-1 rounded-bq-panel bg-bq-success-bg p-5 sm:p-6 @4xl/page:order-2">
            <span class="grid size-14 place-items-center rounded-bq-control bg-bq-success text-white" aria-hidden="true"><x-owner.icon name="check" class="size-7" /></span>
            <h1 class="mt-4 text-2xl leading-8 font-bold text-balance text-bq-ink">{{ $subscription?->langganan_berakhir ? $planLabel.' aktif sampai '.$subscription->langganan_berakhir->locale('id')->translatedFormat('j F') : 'Pembayaran '.$planLabel.' berhasil' }}</h1>
            <p class="mt-1.5">Invoice juga dikirim ke <span class="break-all">{{ $payment->email_pembayar }}</span>.</p>
            <div class="mt-5 grid gap-2">
                <x-ui.button variant="primary" icon="download" id="btn-download-invoice" x-data x-on:click="window.print()">Unduh invoice</x-ui.button>
                <x-ui.button :href="route('owner.dashboard')" id="btn-back-dashboard">Kembali ke Beranda</x-ui.button>
                <a href="{{ route('owner.subscription') }}" id="btn-back-subscription" class="bq-link inline-flex min-h-11 items-center justify-center font-semibold">Lihat Paket & Tagihan</a>
            </div>
        </section>
    </div>
</div>

<style>
@media print {
    body:has(#invoice-card) *:not(:has(#invoice-card)):not(#invoice-card):not(#invoice-card *) { display: none !important; }
    body:has(#invoice-card), body:has(#invoice-card) *:has(#invoice-card) {
        display: block !important; position: static !important; width: auto !important; max-width: none !important; min-height: 0 !important;
        margin: 0 !important; padding: 0 !important; overflow: visible !important; transform: none !important; background: white !important;
    }
    #invoice-card { width: 100%; box-shadow: none !important; break-inside: avoid; }
    @page { margin: 12mm; }
}
</style>
@endsection
