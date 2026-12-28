{{--
    Error page of the owner portal and the admin pages. A signed-in owner keeps the portal around the message;
    otherwise, and for errors where the portal itself may be the problem, a plain page in the same type and colours.
    Never shows internal details.
--}}
@php
    $canRetry = in_array($code, [419, 429, 500, 503], true);
    $isAdminPage = request()->is('admin', 'admin/*');
    // The portal only for a member who may enter it: signed in, confirmed, and not an admin account.
    $inPortal = in_array($code, [403, 404], true) && ! $isAdminPage && auth()->check() && ! auth()->user()->isAdmin() && auth()->user()->hasVerifiedEmail();
    $home = $isAdminPage ? route('admin.dashboard') : route('owner.dashboard');
@endphp
@extends($inPortal ? 'owner.layouts.app' : 'errors.plain')

@section('content')
    <section class="mx-auto grid w-full max-w-3xl items-center gap-6 rounded-bq-panel bg-bq-surface px-5 py-8 shadow-bq-card sm:px-8 sm:py-12 md:grid-cols-[15rem_minmax(0,1fr)] md:gap-10" aria-labelledby="error-title">
        <div class="mx-auto w-40 md:w-full">@include('errors.partials.picture', ['sign' => match ($code) { 403 => 'lock', 404 => 'search', default => 'clock' }])</div>
        <div class="text-center md:text-left">
            <h1 id="error-title" class="text-bq-title-phone tracking-tight text-balance md:text-bq-title">{{ $title }}</h1>
            <p class="mt-2 text-bq-form text-pretty text-bq-text-muted">{{ $description }}</p>
            <div class="mt-6 flex flex-wrap justify-center gap-2 md:justify-start">
                @if ($canRetry)
                    <button type="button" class="bq-btn bq-btn-primary" onclick="window.location.reload()">{{ in_array($code, [429, 500], true) ? 'Coba lagi' : 'Muat ulang' }}</button>
                    <x-ui.button :href="$home">Kembali ke {{ $isAdminPage ? 'Ringkasan' : 'Beranda' }}</x-ui.button>
                @elseif ($next ?? null)
                    <x-ui.button variant="primary" :href="$next['url']">{{ $next['label'] }}</x-ui.button>
                    <x-ui.button :href="$home">Kembali ke Beranda</x-ui.button>
                @else
                    <x-ui.button variant="primary" :href="$home">Kembali ke {{ $isAdminPage ? 'Ringkasan' : 'Beranda' }}</x-ui.button>
                    <button type="button" class="bq-btn bq-btn-secondary" onclick="history.length > 1 ? history.back() : window.location.assign(@js($home))">Halaman sebelumnya</button>
                @endif
            </div>
            <p class="mt-6 text-bq-small text-bq-text-muted">Kode {{ $code }}</p>
        </div>
    </section>
@endsection
