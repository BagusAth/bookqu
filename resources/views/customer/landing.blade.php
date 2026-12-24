<!doctype html>
<html lang="id">
{{--
    Landing page of a business on its own domain (D-035, D-036, FR-PUBLIC-007), separate from the booking page. It has its own
    stylesheet and does not use the booking shell. `$landing` comes from App\Actions\Tenant\GetLandingPage: colours, texts and
    pictures are ready to draw, `style` and `classes` only hold values made by LandingPalette and LandingDesign.
    `$storefrontUrl` is the booking page. The owner preview shows this same view with `$editing` or `$note`.
--}}
@php
    $title = $landing['title'].' — '.$tenant->namabisnis;
    $description = \Illuminate\Support\Str::limit($landing['description'], 155);
    $icon = $businessLogo ?? 'data:image/svg+xml,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="'.$landing['colors']['primary'].'"/><text x="32" y="42" font-family="sans-serif" font-size="28" font-weight="700" text-anchor="middle" fill="#fff" stroke="#0003" stroke-width=".6">'.e($businessInitials).'</text></svg>');
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta name="theme-color" content="{{ $landing['colors']['primary'] }}">
    <link rel="icon" href="{{ $icon }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="{{ $landing['fontsUrl'] }}" data-landing-fonts>
    @vite('resources/css/customer/landing.css')
</head>
<body class="{{ $landing['classes'] }}{{ ($editing ?? false) ? ' editing' : '' }}" style="{{ $landing['style'] }}" data-landing-template="{{ $landing['template'] }}">
    <a class="skip" href="#isi">Langsung ke isi</a>
    @if ($note ?? null)
        <p class="note" role="status">{{ $note }}</p>
    @endif

    <header class="top">
        <div class="wrap">
            <a class="logo" href="#isi" title="{{ $tenant->namabisnis }}">
                @if ($businessLogo)<img src="{{ $businessLogo }}" alt="">@else<i aria-hidden="true">{{ $businessInitials }}</i>@endif
                <span>{{ $tenant->namabisnis }}</span>
            </a>
            <nav aria-label="Bagian halaman">
                @foreach ($landing['menu'] as $type => $label)<a href="#{{ $type }}">{{ $label }}</a>@endforeach
            </nav>
            <a class="btn" href="{{ $storefrontUrl }}">{{ $landing['button'] }}</a>
        </div>
    </header>

    <main id="isi">
        @foreach ($landing['sections'] as $section)
            <section id="{{ $section['id'] }}" class="s s-{{ $section['type'] }} x-{{ $section['layout'] }} n-{{ $section['tone'] }}" data-section="{{ $section['id'] }}">
                @include('customer.landing.'.$section['type'], ['section' => $section, 'template' => $landing['template'], 'own' => $section['layout'] === 'signature'])
            </section>
        @endforeach
    </main>

    <footer class="foot">
        <div class="wrap">
            <div class="logo">
                @if ($businessLogo)<img src="{{ $businessLogo }}" alt="">@else<i aria-hidden="true">{{ $businessInitials }}</i>@endif
                <span>{{ $tenant->namabisnis }}</span>
            </div>
            @if ($landing['address'] !== '')<p>{{ $landing['address'] }}</p>@endif
            <p>© {{ now()->year }} {{ $tenant->namabisnis }} · Didukung oleh <a href="{{ config('app.url') }}" target="_blank" rel="noopener">BookQu</a></p>
        </div>
    </footer>
    <div class="bar"><a class="btn" href="{{ $storefrontUrl }}">{{ $landing['button'] }}</a></div>

    @if ($tracking ?? null)
        @include('customer.booking.partials.tracking')
    @endif
</body>
</html>
