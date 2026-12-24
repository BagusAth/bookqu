@extends('customer.layouts.booking-shell')

@section('minimal', '1')
@section('immersive', '1')

@section('head')
    <meta name="robots" content="noindex,nofollow">
    @unless ($branding ?? null)
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @endunless
@endsection

{{--
    Error page: an illustration with the code, what happened, and what to do next. A storefront error keeps
    the business colour; every other error uses BookQu's marigold tag. Never shows internal details.
--}}
@php
    $errorCode = (int) ($code ?? 0);
    $canRetry = in_array($errorCode, [419, 429, 500, 503], true);
    $retryAfter = $errorCode === 429 && isset($exception) && method_exists($exception, 'getHeaders')
        ? max(0, (int) ($exception->getHeaders()['Retry-After'] ?? 0)) : 0;
    $isBranded = ($branding ?? null) !== null;
    $artwork = asset('images/layanan/'.($picture ?? 'foto').'.svg');
@endphp

@section('content')
    <div class="mx-auto flex w-full max-w-[1240px] flex-col px-4 py-5 md:px-8 lg:px-14">
        <a href="{{ $storefrontUrl ?? url('/') }}" class="inline-flex min-h-11 max-w-full items-center gap-3 self-start rounded-sf-card-small font-bold">
            @if ($isBranded)
                <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-sf-tile bg-sf-primary text-sm text-sf-on-primary">{{ mb_strtoupper(mb_substr($businessName, 0, 2)) }}</span>
            @else
                <img src="{{ asset('images/logo-icon.png') }}" alt="" class="size-9 shrink-0 object-contain">
            @endif
            <span class="truncate" title="{{ $businessName ?? 'BookQu' }}">{{ $businessName ?? 'BookQu' }}</span>
        </a>

        <div class="mx-auto grid w-full max-w-[880px] items-center gap-8 pb-6 pt-8 md:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] md:gap-14 md:pt-20">
            <div class="relative mx-auto w-full max-w-[250px] md:max-w-[360px]" aria-hidden="true">
                <img src="{{ $artwork }}" alt="" class="aspect-[4/3] w-full -rotate-3 rounded-[28px] bg-sf-tint-strong object-cover">
                @if ($errorCode)
                    <span @class(['sf-num absolute -bottom-4 -right-2 rounded-[18px] px-5 py-2 text-3xl font-bold md:text-[44px] md:leading-tight', 'bg-sf-primary text-sf-on-primary' => $isBranded, 'bg-bq-accent text-bq-ink' => ! $isBranded])>{{ $errorCode }}</span>
                @endif
            </div>
            <div class="text-center md:text-left">
                <h1 class="text-[26px] font-bold leading-tight tracking-[-.02em] md:text-[34px]">{{ $title }}</h1>
                <p class="mt-3 text-base text-sf-muted">{{ $description }}</p>
                @if ($retryAfter > 0)
                    <p class="mt-3 text-sm font-semibold" data-retry-after="{{ $retryAfter }}">Bisa dicoba lagi dalam <span class="sf-num">{{ $retryAfter }}</span> detik.</p>
                @endif
                <div class="mt-6 flex flex-wrap justify-center gap-3 md:justify-start">
                    @if ($canRetry)
                        <button type="button" class="sf-btn" onclick="window.location.reload()">{{ $errorCode === 429 || $errorCode === 500 ? 'Coba lagi' : 'Muat ulang' }}</button>
                        <a href="{{ $recoveryUrl ?? url('/') }}" class="sf-btn-secondary">{{ $recoveryLabel ?? 'Kembali' }}</a>
                    @else
                        <a href="{{ $recoveryUrl ?? url('/') }}" class="sf-btn">{{ $recoveryLabel ?? 'Kembali' }}</a>
                        <button type="button" class="sf-btn-secondary" onclick="history.length > 1 ? history.back() : window.location.assign(@js($recoveryUrl ?? url('/')))">Halaman sebelumnya</button>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@if ($retryAfter > 0)
    @section('scripts')
        <script>
            (() => {
                const note = document.querySelector('[data-retry-after]');
                const endsAt = Date.now() + Number(note.dataset.retryAfter) * 1000;
                const timer = setInterval(() => {
                    const left = Math.max(0, Math.ceil((endsAt - Date.now()) / 1000));
                    if (left > 0) {
                        note.querySelector('span').textContent = left;
                        return;
                    }
                    clearInterval(timer);
                    note.textContent = 'Sekarang sudah bisa dicoba lagi.';
                }, 1000);
            })();
        </script>
    @endsection
@endif
