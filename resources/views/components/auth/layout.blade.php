{{--
    Shell of the account pages (sign in, sign up, reset, verification, invitation, two-step). On phone the
    card overlaps a light band; from lg up the band becomes the left half: the example board, or `picture`
    (one of public/images/akun) on pages about the account itself. `aside` is the sentence on that half.
    `scripts` false loads no JavaScript bundle.
--}}
@props([
    'title',
    'heading',
    'intro' => null,
    'aside' => 'Satu link untuk pelanggan, satu kalender untuk Anda.',
    'picture' => null,
    'noindex' => false,
    'scripts' => true,
])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if ($noindex)
        <meta name="robots" content="noindex, nofollow">
    @endif
    <title>{{ $title }} - BookQu</title>
    <meta name="theme-color" content="#EEECFD">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Semi+Condensed:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite($scripts ? ['resources/css/auth/app.css', 'resources/js/auth/app.js'] : ['resources/css/auth/app.css'])
</head>
<body class="min-h-screen bg-bq-background font-owner text-bq-ink antialiased lg:grid lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
    <div class="relative overflow-hidden bg-linear-to-b from-bq-primary-light to-bq-background px-4 pb-24 pt-5 lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col lg:p-12">
        <x-public.landing.orbit class="-right-32 -top-48 size-[380px] lg:-bottom-64 lg:-right-64 lg:top-auto lg:size-[760px]" />
        <x-public.landing.brand class="relative self-start" />
        <div class="relative my-auto hidden lg:block" aria-hidden="true">
            <p class="max-w-[460px] text-[30px] font-bold leading-tight tracking-[-.02em] text-balance xl:text-[36px]">{{ $aside }}</p>
            @if ($picture)
                <img src="{{ asset('images/akun/'.$picture.'.svg') }}" alt="" class="mt-9 size-64 rounded-[32px] border-[6px] border-bq-surface object-cover shadow-bq-card xl:size-72">
            @else
                <x-public.landing.board :figures="false" class="mt-9 max-w-[540px] shadow-[0_20px_50px_rgb(87_70_217/0.12)]" />
            @endif
        </div>
    </div>

    <main class="relative mx-auto -mt-16 w-full max-w-[520px] px-4 pb-12 lg:my-auto lg:py-12">
        <div class="rounded-[22px] bg-bq-surface p-5 shadow-bq-card sm:p-8 lg:shadow-bq-card">
            <h1 class="text-bq-title-phone tracking-[-.02em] md:text-bq-title">{{ $heading }}</h1>
            @if ($intro)
                <p class="mt-1.5 text-bq-form text-bq-text-muted">{{ $intro }}</p>
            @endif
            <div class="mt-6">{{ $slot }}</div>
        </div>
        @isset($footer)
            <div class="mt-5 text-center text-bq-form text-bq-text-muted">{{ $footer }}</div>
        @endisset
    </main>
</body>
</html>
