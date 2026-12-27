{{-- After the sign-up: one next step, creating the account. It stays until the account exists. --}}
@props(['signup', 'trialDays'])

<x-public.early-access.next-step />
<div class="mt-5 overflow-hidden rounded-bq-overlay bg-bq-primary-light" x-data x-init="$store.business.rename(@js($signup['business_name'])); $store.business.describe(@js($signup['business_type']))">
    <img src="{{ asset('images/layanan/lapangan.svg') }}" x-bind:src="@js(asset('images/layanan')) + '/' + $store.business.picture + '.svg'" alt="" class="h-28 w-full object-cover object-[50%_40%] md:h-32">
    <div class="flex items-center justify-between gap-3 px-4.5 py-3.5">
        <p class="min-w-0"><b class="block truncate text-xl tracking-[-.02em]" title="{{ $signup['business_name'] }}">{{ $signup['business_name'] }}</b><span class="text-bq-body text-bq-text-muted">Halaman booking Anda</span></p>
        <p class="shrink-0 rounded-bq-control bg-bq-accent px-3 py-1.5 text-center text-bq-body font-bold">Premium<br>{{ $trialDays }} hari</p>
    </div>
</div>
<h2 class="mt-6 text-[27px] leading-[1.1] font-bold tracking-[-.03em] text-balance md:text-[32px]">Satu langkah lagi: buat akun</h2>
<p class="mt-2 text-base text-bq-text-muted">Data Anda ikut terisi. Pakai email <b class="break-words text-bq-ink">{{ $signup['email'] }}</b> supaya Premium aktif {{ $trialDays }} hari. Langkah ini juga kami kirim ke email itu.</p>
<a href="{{ route('register') }}" class="bq-btn bq-btn-primary mt-5 min-h-14 w-full text-base">Buat akun sekarang</a>
<div class="mt-2 flex flex-wrap justify-between gap-x-6 text-bq-form font-semibold text-bq-primary">
    <x-public.landing.whatsapp-link message="Halo BookQu, saya sudah mendaftar early access dan ingin dibantu membuat halaman booking." class="inline-flex min-h-11 items-center gap-2 underline-offset-4 hover:underline">Bantu saya lewat WhatsApp</x-public.landing.whatsapp-link>
    <a href="{{ route('early-access', ['baru' => 1]) }}#daftar" class="inline-flex min-h-11 items-center underline-offset-4 hover:underline">Daftar dengan email lain</a>
</div>
