{{--
    Shell of the account pages (sign in, sign up, reset, verification, invitation, two-step). On phone the
    card overlaps a light band; from lg up the band becomes the left half, violet like the opening of the public home,
    with everything on it centred. `aside` is the sentence there; below it stands what the form leads to: the `scene`
    slot, `picture` (one of public/images/akun) on pages about the account itself, or else the example board.
    `scripts` false loads no JavaScript bundle.
--}}
@props([
    'title',
    'heading',
    'intro' => null,
    'aside' => 'Jadwal hari ini sudah menunggu Anda.',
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
    <div class="relative overflow-hidden bg-linear-to-b from-bq-primary-light to-bq-background px-4 pb-24 pt-5 lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col lg:bg-bq-primary lg:bg-none lg:p-12 lg:text-white lg:short:py-7">
        <x-public.landing.orbit class="-right-32 -top-48 size-[380px] lg:hidden" />
        <span aria-hidden="true" class="absolute left-1/2 top-[58%] hidden aspect-square w-[130%] -translate-x-1/2 rounded-full border border-white/15 lg:block">
            <span class="absolute inset-[18%] rounded-full bg-bq-primary-hover/40"></span>
        </span>
        <x-public.landing.brand class="relative self-start lg:text-white lg:[&>img]:brightness-0 lg:[&>img]:invert" />
        <div class="relative m-auto hidden w-full max-w-[540px] lg:block wide:max-w-[700px]" aria-hidden="true">
            <p class="text-center text-[30px] font-bold leading-tight tracking-[-.02em] text-balance xl:text-[36px] wide:text-[44px] short:text-[26px]">{{ $aside }}</p>
            <div class="mt-9 short:mt-5">
                @isset($scene)
                    {{ $scene }}
                @elseif ($picture)
                    <img src="{{ asset('images/akun/'.$picture.'.svg') }}" alt="" class="mx-auto size-64 rounded-[32px] border-[6px] border-bq-surface object-cover shadow-bq xl:size-72 wide:size-96 short:size-56">
                @else
                    <x-public.landing.board class="shadow-bq" />
                @endisset
            </div>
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
