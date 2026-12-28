<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="BookQu - Kelola bisnis booking Anda">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#EEECFD">

    <title>@yield('title', 'Beranda') — BookQu</title>

    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">

    {{-- Plus Jakarta Sans, only the weights the owner UI uses (BQ-090, BQ-161) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Semi+Condensed:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    {{-- Shared owner blocks register their Alpine behaviour before Alpine starts (BQ-129) --}}
    @vite(['resources/js/shared/ui.js', 'resources/js/owner/ui.js'])

    {{-- Page-specific assets, e.g. Chart.js on the pages that draw charts (BQ-090) --}}
    @stack('head')

    {{-- One stylesheet per page: Halaman Booking takes the portal and customer styles together, in one order. --}}
    @vite([trim($__env->yieldContent('stylesheet', 'resources/css/owner/app.css')), 'resources/js/owner/app.js'])
</head>
<body class="bq-owner bg-bq-background font-owner text-bq-text antialiased">
    @php $shell ??= ['ready' => false]; @endphp
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-60 focus:rounded-bq-control focus:bg-bq-surface focus:px-4 focus:py-3 focus:font-semibold focus:text-bq-primary focus:shadow-bq">Langsung ke isi</a>

    <div class="flex min-h-screen">
        @if ($shell['ready'])
            @include('components.owner.sidebar')
        @endif

        <main class="flex min-w-0 flex-1 flex-col {{ $shell['ready'] ? 'md:ml-bq-rail owner-wide:ml-bq-sidebar' : '' }}">
            @if ($shell['ready'])
                @include('components.owner.topbar')
            @else
                <header class="flex h-16 items-center justify-between border-b border-bq-border bg-bq-surface px-4">
                    <span class="text-sm font-semibold">BookQu</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-sm text-bq-text-muted hover:text-bq-text">Keluar</button>
                    </form>
                </header>
            @endif

            <div class="bq-shell-body">
                {{-- Bottom padding keeps content above the phone navigation bar (owner-portal.md §4.3) --}}
                <div class="bq-page-area" id="isi" tabindex="-1">
                    {{-- Flash messages, including `pesan`, show once in the toast (BQ-129) --}}
                    @yield('content')
                </div>
                {{-- The dock: booking and customer details open beside the page, never on top of it. One of
                     each serves every page (owner-portal.md rule 3, AC-PNL-06). --}}
                <aside class="bq-dock-column" aria-label="Detail">
                    <x-owner.booking-panel />
                    <x-owner.modal-reschedule-booking />
                    @stack('dock')
                    <x-owner.customer-panel :can-walk-in="(bool) ($shell['ready'] && $shell['canWalkIn'])" />
                </aside>
            </div>
        </main>
    </div>

    @if ($shell['ready'])
        @include('components.owner.bottom-nav')
        <x-owner.shortcuts />

        {{-- The shared upgrade prompt a locked menu opens (owner-portal.md §3 rule 6) --}}
        <x-owner.dialog id="owner-upgrade-dialog" title="Fitur paket lebih tinggi" description="Data dan pengaturan Anda yang lain tidak berubah." icon="lock" size="sm">
            <div x-data="{ feature: '' }" x-on:open-upgrade.window="feature = $event.detail.feature">
                <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-2.5" aria-hidden="true">
                    <div class="grid gap-2 rounded-bq-control border border-dashed border-bq-border-strong p-3.5"><i class="block h-2 w-2/3 rounded-full bg-bq-surface-2"></i><i class="block h-2 w-full rounded-full bg-bq-surface-2"></i><i class="block h-6 w-full rounded-bq-tiny bg-bq-surface-2"></i></div>
                    <x-owner.icon name="chevron-right" class="size-5 text-bq-primary" />
                    <div class="bq-selected grid gap-2 rounded-bq-control p-3.5"><i class="block h-2 w-2/3 rounded-full bg-bq-selected-border"></i><i class="block h-2 w-full rounded-full bg-bq-primary-border"></i><i class="block h-6 w-full rounded-bq-tiny bg-bq-heat-2"></i></div>
                </div>
                <p class="mt-4 text-bq-form text-bq-ink"><b x-text="feature"></b> belum termasuk paket Anda.</p>
                <p class="mt-0.5 text-bq-text-muted">Naikkan paket untuk membukanya. Bandingkan dulu isinya, tidak ada yang langsung ditagih.</p>
                <div class="mt-5 grid grid-cols-2 gap-2">
                    <button type="button" x-on:click="$dispatch('close-dialog', { id: 'owner-upgrade-dialog' })" class="bq-btn bq-btn-secondary">Nanti saja</button>
                    <a href="{{ route('owner.subscription') }}" class="bq-btn bq-btn-primary">Bandingkan paket</a>
                </div>
            </div>
        </x-owner.dialog>
    @endif

    @include('components.owner.toast')
    @include('components.owner.confirm-modal')
    <x-owner.walkin-success />
    @include('components.owner.session-expired')
</body>
</html>
