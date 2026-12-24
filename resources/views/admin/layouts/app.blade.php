{{--
    Platform admin shell: one header with the admin navigation, flash messages and the page content.
    Built from the shared bq-* tokens and x-ui primitives; access is decided by the `role:admin` route middleware.
--}}
@php
    $adminNavigation = [
        ['label' => 'Ringkasan', 'href' => route('admin.dashboard'), 'icon' => 'dashboard', 'active' => request()->routeIs('admin.dashboard')],
        ['label' => 'Pencairan', 'href' => route('admin.payouts'), 'icon' => 'wallet', 'active' => request()->routeIs('admin.payouts*')],
        ['label' => 'Refund', 'href' => route('admin.refunds'), 'icon' => 'card', 'active' => request()->routeIs('admin.refunds*')],
        ['label' => 'Early access', 'href' => route('admin.early-access'), 'icon' => 'user', 'active' => request()->routeIs('admin.early-access')],
        ['label' => 'Kode uji coba', 'href' => route('admin.trial-codes'), 'icon' => 'tag', 'active' => request()->routeIs('admin.trial-codes*')],
        ['label' => 'Keamanan', 'href' => route('admin.security'), 'icon' => 'lock', 'active' => request()->routeIs('admin.security')],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('title', 'Admin') — BookQu</title>

    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Semi+Condensed:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    {{-- The shared confirm dialog registers its behaviour before Alpine starts --}}
    @vite(['resources/js/shared/ui.js', 'resources/css/admin/app.css', 'resources/js/admin/app.js'])
</head>
<body class="bq-owner bg-bq-background font-owner text-bq-text antialiased">
    <header class="border-b border-bq-border bg-bq-surface">
        <div class="mx-auto flex max-w-[1200px] items-center gap-x-6 px-4 pt-3 md:px-6 xl:h-[76px] xl:pt-0">
            <a href="{{ route('admin.dashboard') }}" class="flex min-h-11 shrink-0 items-center gap-2.5 rounded-bq-control font-bold text-bq-ink">
                <img src="{{ asset('images/logo-icon.png') }}" alt="" class="size-9 object-contain">
                <span>BookQu <span class="block text-bq-small font-medium text-bq-text-muted">Admin platform</span></span>
            </a>
            <div class="hidden min-w-0 flex-1 xl:block">@include('admin.layouts.partials.admin-navigation')</div>
            <form method="POST" action="{{ route('logout') }}" class="ml-auto">
                @csrf
                <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-bq-control px-3 text-bq-body font-semibold text-bq-text-muted hover:bg-bq-background hover:text-bq-ink"><x-owner.icon name="logout" class="size-5" />Keluar</button>
            </form>
        </div>
        <div class="px-4 pb-3 pt-2 md:px-6 xl:hidden">@include('admin.layouts.partials.admin-navigation')</div>
    </header>

    <main class="mx-auto max-w-[1200px] grid grid-cols-[minmax(0,1fr)] gap-5 px-3 pt-4 pb-10 max-md:[&>.bq-page-header]:pt-4 md:px-6 md:py-8">
        @if (session('sukses'))
            <x-ui.banner tone="success" class="max-md:mb-4" :title="session('sukses')" />
        @endif
        @if ($errors->any())
            <x-ui.banner tone="danger" class="max-md:mb-4" title="Permintaan belum diproses" :description="$errors->first()" />
        @endif

        @yield('content')
    </main>

    @include('components.owner.confirm-modal')
</body>
</html>
