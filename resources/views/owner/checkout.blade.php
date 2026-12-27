@extends('owner.layouts.app')

@section('title', 'Periksa pesanan')

@section('content')
<div class="bq-page" x-data="{ isSubmitting: false }">
    <x-owner.page-header title="Periksa pesanan" :back="route('owner.subscription')" back-label="Paket & Tagihan" />
    @include('owner.checkout.partials.checkout-steps', ['step' => 1])

    @if (! empty($existingPayment))
        <x-ui.banner tone="warning" title="Tagihan sebelumnya belum dibayar" :description="'Nomor '.$existingPayment->order_id.($existingPayment->expired_at ? ', berlaku sampai '.$existingPayment->expired_at->timezone('Asia/Jakarta')->format('H.i') : '').'. Lanjutkan yang tadi, atau buat pesanan baru di bawah.'">
            <x-slot:action><x-ui.button variant="primary" :href="route('owner.checkout.payment', $existingPayment)">Lanjutkan yang tadi</x-ui.button></x-slot:action>
        </x-ui.banner>
    @endif

    <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div data-checkout-form class="order-2 grid grid-cols-[minmax(0,1fr)] gap-4 @4xl/page:order-1">
            <form action="{{ route('owner.checkout.process') }}" method="POST" id="checkout-form" x-on:submit="isSubmitting = true" class="bq-rows p-4 sm:p-5">
                @csrf
                <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                <h2 class="text-bq-section text-bq-ink">Kirim invoice ke</h2>
                <p class="text-bq-text-muted">Sudah diisi dari akun Anda.</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-ui.field label="Nama lengkap" for="nama_pembayar" name="nama_pembayar" class="sm:col-span-2"><x-ui.input name="nama_pembayar" id="nama_pembayar" :value="old('nama_pembayar', $user->namalengkap ?? '')" autocomplete="name" required /></x-ui.field>
                    <x-ui.field label="Email" for="email_pembayar" name="email_pembayar"><x-ui.input type="email" name="email_pembayar" id="email_pembayar" :value="old('email_pembayar', $user->email ?? '')" autocomplete="email" required /></x-ui.field>
                    <x-ui.field label="WhatsApp" for="hp_pembayar" name="hp_pembayar"><x-ui.input type="tel" name="hp_pembayar" id="hp_pembayar" :value="old('hp_pembayar', $user->nomorhp ?? $tenant->nomorhp ?? '')" autocomplete="tel" required /></x-ui.field>
                </div>
                <div class="mt-5 border-t border-bq-border pt-4">
                    <p class="font-bold break-words text-bq-ink">Untuk bisnis {{ $tenant->namabisnis }}</p>
                    <p class="text-bq-text-muted">{{ $tenant->jenisbisnis ? $tenant->jenisbisnis.', ' : '' }}<a href="{{ $storefrontUrl }}" target="_blank" rel="noopener" class="bq-link break-all">{{ preg_replace('#^https?://#', '', $storefrontUrl) }}</a></p>
                </div>
            </form>
            <x-ui.button type="submit" form="checkout-form" variant="primary" id="btn-checkout-submit-mobile" class="w-full @4xl/page:hidden" x-bind:disabled="isSubmitting"><span x-text="isSubmitting ? 'Menyiapkan pembayaran…' : 'Lanjut ke pembayaran'">Lanjut ke pembayaran</span></x-ui.button>
        </div>

        <aside data-checkout-summary class="order-1 grid gap-4 @4xl/page:order-2">
            <section class="rounded-bq-panel bg-bq-primary-light p-4 sm:p-5" aria-label="Ringkasan pesanan">
                @include('owner.checkout.partials.checkout-summary', [
                    'periodLabel' => $periodStart->locale('id')->translatedFormat('j M Y').' sampai '.$periodEnd->locale('id')->translatedFormat('j M Y'),
                    'lines' => ['Harga 1 bulan' => $price, 'Biaya pembayaran' => $biayaPlatform ?? 0],
                    'total' => $price + ($biayaPlatform ?? 0),
                ])
                <x-ui.button type="submit" form="checkout-form" variant="primary" id="btn-checkout-submit" class="mt-4 hidden w-full @4xl/page:flex" x-bind:disabled="isSubmitting"><span x-text="isSubmitting ? 'Menyiapkan pembayaran…' : 'Lanjut ke pembayaran'">Lanjut ke pembayaran</span></x-ui.button>
                <p class="mt-3 text-bq-text-muted">{{ $extendsCurrentPeriod ? 'Masa aktif disambung dari tanggal berakhir paket Anda sekarang. Tidak ada hari yang hilang.' : 'Mulai berlaku saat pembayaran berhasil.' }}</p>
            </section>
            <details class="bq-rows group px-4 py-1 sm:px-5" @if (! $extendsCurrentPeriod) open @endif>
                <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between font-semibold text-bq-ink">Yang Anda dapat<x-owner.icon name="chevron-down" class="size-4.5 text-bq-text-muted group-open:rotate-180" /></summary>
                @if ($includes = config('plans.'.$plan->namapaket.'.includes'))<p class="text-bq-text-muted">Semua di {{ $includes }}, ditambah:</p>@endif
                <x-plan-features :plan="$plan" class="mt-2 mb-4 text-bq-text" />
            </details>
        </aside>
    </div>
</div>
@endsection
