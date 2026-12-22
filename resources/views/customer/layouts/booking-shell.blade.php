<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Reservasi') — {{ $tenant->namabisnis ?? 'BookQu' }}</title>
    @unless (View::hasSection('minimal'))
        <link rel="icon" href="{{ asset('logo_icon.png') }}">
    @endunless
    @vite('resources/css/app.css')
    @yield('head')
    @isset ($branding)
        <meta name="theme-color" content="{{ $branding['color'] }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family={{ str_replace(' ', '+', $branding['font']) }}:wght@400;500;600;700&display=swap" rel="stylesheet">
        {{-- Every value comes from StorefrontBranding, which normalises what the owner saved (design A §2–§3). --}}
        <style>
            .customer-shell {
                --sf-primary: {{ $branding['color'] }};
                --sf-primary-hover: {{ $branding['hover'] }};
                --sf-on-primary: {{ $branding['onPrimary'] }};
                --sf-on-primary-soft: {{ $branding['onPrimarySoft'] }};
                --sf-on-primary-faint: {{ $branding['onPrimaryFaint'] }};
                --sf-on-primary-line: {{ $branding['onPrimaryLine'] }};
                --sf-primary-text: {{ $branding['primaryText'] }};
                --sf-tint: {{ $branding['tint'] }};
                --sf-tint-strong: {{ $branding['tintStrong'] }};
                --sf-radius-control: {{ $branding['shape']['control'] }};
                --sf-radius-tile: {{ $branding['shape']['tile'] }};
                --sf-radius-area: {{ $branding['shape']['area'] }};
                --sf-radius-chip: {{ $branding['shape']['chip'] }};
                --sf-radius-card: {{ $branding['shape']['card'] }};
                --sf-radius-card-small: {{ $branding['shape']['cardSmall'] }};
                --sf-shadow-card: {{ $branding['surface']['card'] }};
                --sf-shadow-raised: {{ $branding['surface']['raised'] }};
                --sf-font: '{{ $branding['font'] }}';
                {{-- The Pro landing section (BQ-154, out of BQ-165 scope) still uses bq-* classes in the business colour. --}}
                --bq-primary: {{ $branding['color'] }};
                --bq-primary-hover: {{ $branding['hover'] }};
                --bq-primary-light: {{ $branding['light'] }};
                --bq-primary-border: {{ $branding['border'] }};
                --bq-on-primary: {{ $branding['onPrimary'] }};
            }
        </style>
    @endisset
</head>
<body class="customer-shell booking-page flex min-h-screen flex-col bg-sf-page text-sf-text antialiased" @isset($branding) data-branded data-button-style="{{ $branding['buttonStyle'] }}" data-card-style="{{ $branding['cardStyle'] }}" @endisset @yield('body_attributes')>
    @php
        // Design A pages (BQ-165) draw their own hero or step header and use the full width.
        $immersive = View::hasSection('immersive');
    @endphp

    @unless ($immersive)
    <header class="no-print sticky top-0 z-40 border-b border-sf-divider bg-sf-surface">
        <div class="booking-shell mx-auto flex w-full max-w-7xl items-center justify-between gap-2 px-4 py-3 sm:gap-4 sm:px-6">
            <a href="{{ $storefrontUrl ?? url('/') }}" class="flex min-w-0 items-center gap-3 rounded-sf-card-small">
                @if ($businessLogo ?? null)
                    <img src="{{ $businessLogo }}" alt="" class="size-10 shrink-0 rounded-sf-card-small object-cover">
                @else
                    <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-sf-card-small bg-sf-primary font-semibold text-sf-on-primary">{{ $businessInitials ?? 'BQ' }}</span>
                @endif
                <span class="truncate font-semibold" title="{{ $tenant->namabisnis ?? 'BookQu' }}">{{ $tenant->namabisnis ?? 'BookQu' }}</span>
            </a>
            <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                @hasSection('back_url')
                    <a href="{{ trim($__env->yieldContent('back_url')) }}" class="sf-btn-secondary sf-btn-sm min-w-11" aria-label="@yield('back_label', 'Kembali')">
                        <x-customer.icon name="chevron-left" :size="18" :stroke="2" />
                        <span class="hidden sm:inline">@yield('back_label', 'Kembali')</span>
                    </a>
                @endif
                <x-customer.help-link :href="$merchantWaUrl ?? null" />
                @yield('header_actions')
            </div>
        </div>
    </header>

    @endunless

    <main @class([
        'grow' => $immersive,
        'booking-shell mx-auto w-full max-w-7xl grow space-y-4 px-4 py-6 sm:px-6 sm:py-8' => ! $immersive,
        'pb-28 sm:pb-24' => ! $immersive && ! View::hasSection('minimal'),
    ])>
        @unless (View::hasSection('minimal'))
            @if (session('info') || session('success') || session('error'))
                <div @class(['space-y-2', 'mx-auto max-w-[1240px] px-4 pt-4 md:px-8 lg:px-14' => $immersive]) role="status">
                    @if (session('info'))
                        <x-customer.status-note>{{ session('info') }}</x-customer.status-note>
                    @endif
                    @if (session('success'))
                        <x-customer.status-note tone="success">{{ session('success') }}</x-customer.status-note>
                    @endif
                    @if (session('error'))
                        <x-customer.status-note tone="danger">{{ session('error') }}</x-customer.status-note>
                    @endif
                </div>
            @endif
        @endunless
        @yield('content')
    </main>

    <footer @class(['no-print mt-auto border-t border-sf-divider text-[13px] text-sf-muted', 'px-4 py-5 text-center' => ! $immersive, 'mx-auto mt-9 w-full max-w-[1240px] px-4 pb-7 pt-5 md:px-8 lg:px-14' => $immersive, 'sf-footer-bar' => $immersive && View::hasSection('bottom_bar'), 'sf-footer-bar-always' => $immersive && trim(View::yieldContent('bottom_bar')) === 'always'])>
        @if ($immersive)
            <div class="flex flex-wrap justify-between gap-x-6 gap-y-2">
                <span><a href="{{ $storefrontUrl ?? url('/') }}" class="font-semibold text-sf-text hover:underline">{{ $tenant->namabisnis ?? 'BookQu' }}</a>@if (filled($tenant->alamat ?? null)) · {{ $tenant->alamat }}@endif</span>
                @if ($showBadge)
                    <a href="{{ config('app.url') }}" target="_blank" rel="noopener" class="font-medium hover:underline" data-bookqu-badge>Dibuat dengan BookQu</a>
                @endif
            </div>
        @else
            © {{ date('Y') }} {{ $tenant->namabisnis ?? 'BookQu' }}@if ($showBadge) · <a href="{{ config('app.url') }}" target="_blank" rel="noopener" class="font-medium hover:underline" data-bookqu-badge>Dibuat dengan BookQu</a>@endif
        @endif
    </footer>

    @unless (View::hasSection('minimal'))
        <script>
            window.addEventListener('pageshow', event => {
                if (event.persisted) {
                    window.location.reload();
                    return;
                }
                window.dispatchEvent(new CustomEvent('booking-reset-submitting'));
            });
        </script>
    @endunless
    {{-- Page entries register their Alpine components, so they must come before customer.js starts Alpine --}}
    @yield('scripts')
    @unless (View::hasSection('minimal'))
        @vite('resources/js/customer.js')
    @endunless
</body>
</html>
