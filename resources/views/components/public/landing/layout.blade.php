@props([
    'title' => 'BookQu - Kelola Booking Bisnis Anda',
    // Optional SEO metadata; pages that pass nothing render exactly as before.
    'description' => null,
    'canonical' => null,
    'ogImage' => null,
    // Event name of App\Domain page counting (resources/js/public/landing/count.js); null counts nothing.
    'visit' => null,
])
<!DOCTYPE html>
<html lang="id" class="motion-safe:scroll-smooth scroll-pt-16 md:scroll-pt-[76px]" @if ($visit) data-visit="{{ $visit }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#EEECFD">
    <title>{{ $title }}</title>
    @if ($description)
        <meta name="description" content="{{ $description }}">
    @endif
    @if ($canonical)
        <link rel="canonical" href="{{ $canonical }}">
        <meta name="robots" content="index, follow">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="BookQu">
        <meta property="og:locale" content="id_ID">
        <meta property="og:url" content="{{ $canonical }}">
        <meta property="og:title" content="{{ $title }}">
        @if ($description)
            <meta property="og:description" content="{{ $description }}">
        @endif
        <meta name="twitter:card" content="{{ $ogImage ? 'summary_large_image' : 'summary' }}">
        <meta name="twitter:title" content="{{ $title }}">
        @if ($description)
            <meta name="twitter:description" content="{{ $description }}">
        @endif
        @if ($ogImage)
            <meta property="og:image" content="{{ $ogImage }}">
            <meta name="twitter:image" content="{{ $ogImage }}">
        @endif
    @endif

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Semi+Condensed:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    {{-- Parts that appear on scroll may hide only when JavaScript runs; resources/css/public/landing/landing.css --}}
    <script>document.documentElement.classList.add('js');</script>
    @vite(['resources/css/public/app.css', 'resources/js/public/landing/index.js', 'resources/js/public/app.js'])

    {{ $head ?? '' }}
</head>
<body class="overflow-x-clip bg-bq-background font-owner text-bq-ink antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-bq-control focus:bg-bq-surface focus:px-4 focus:py-3 focus:font-bold">Langsung ke isi</a>
    {{ $slot }}
</body>
</html>
