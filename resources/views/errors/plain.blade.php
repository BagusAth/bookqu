<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Terjadi gangguan') — BookQu</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Semi+Condensed:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite('resources/css/public/app.css')
</head>
<body class="bq-owner flex min-h-dvh flex-col bg-bq-background font-owner text-bq-text antialiased">
    <header class="border-b border-bq-border bg-bq-surface">
        <a href="{{ url('/') }}" class="mx-auto flex h-16 max-w-[1200px] items-center gap-2.5 px-4 font-bold text-bq-ink md:px-6"><img src="{{ asset('images/logo-icon.png') }}" alt="" class="size-9 object-contain">BookQu</a>
    </header>
    <main class="grid grow items-center px-3 py-6 md:px-6 md:pb-24">@yield('content')</main>
</body>
</html>
