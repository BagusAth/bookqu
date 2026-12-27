{{-- Top bar of the public pages. On phone the links open below the bar, inside the page. `dark`: it starts on the violet opening of the home. --}}
@props(['dark' => false])

@php
    $visitor = auth()->user();
    $links = array_values(array_filter([
        ['url' => url('/#demo'), 'label' => 'Demo'],
        ['url' => url('/#features'), 'label' => 'Fitur'],
        ['url' => url('/#pricing'), 'label' => 'Harga'],
        $isOpen && ! $visitor ? ['url' => route('early-access'), 'label' => 'Premium gratis', 'wide' => true] : null,
        ['url' => url('/#tanya-jawab'), 'label' => 'Tanya jawab', 'wide' => true],
    ]));
@endphp

<header x-data="{ open: false, scrolled: false }" x-init="scrolled = window.scrollY > 8" x-on:scroll.window.passive="scrolled = window.scrollY > 8" x-on:keydown.escape="open = false" x-bind:data-scrolled="scrolled || open"
    @class(['sticky top-0 z-50 border-b border-transparent text-bq-ink transition-colors data-scrolled:border-bq-border data-scrolled:bg-bq-surface', 'bg-bq-primary-light' => ! $dark, 'lp-bar-dark' => $dark])>
    <div class="mx-auto flex h-16 max-w-[1296px] items-center justify-between gap-4 px-4 md:h-[76px] md:px-8 xl:px-12">
        <x-public.landing.brand />

        <nav aria-label="Menu utama" class="hidden items-center gap-1 md:flex">
            @foreach ($links as $link)
                <a href="{{ $link['url'] }}" @class(['min-h-11 items-center rounded-bq-control px-4 text-bq-form font-semibold transition-colors hover:text-bq-primary', 'inline-flex' => ! isset($link['wide']), 'hidden lg:inline-flex' => isset($link['wide'])])>{{ $link['label'] }}</a>
            @endforeach
        </nav>

        <div class="hidden items-center gap-2 md:flex">
            @if ($visitor)
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center rounded-bq-control px-4 text-bq-form font-semibold transition-colors hover:text-bq-primary">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-bq-control px-4 text-bq-form font-semibold transition-colors hover:text-bq-primary">Masuk</a>
            @endif
            <x-public.landing.account-action class="bq-btn-primary" />
        </div>

        <div class="flex items-center gap-1 md:hidden">
            @unless ($visitor)
                <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-bq-control px-3 text-bq-form font-semibold">Masuk</a>
            @endunless
            <button type="button" x-on:click="open = ! open" aria-expanded="false" x-bind:aria-expanded="open.toString()" aria-controls="menu-publik"
                aria-label="Menu utama" class="grid min-h-[44px] min-w-[44px] cursor-pointer place-items-center rounded-bq-control hover:bg-bq-primary-light">
                <x-owner.icon name="menu" class="size-6" x-show="! open" />
                <x-owner.icon name="x" class="size-6" x-show="open" x-cloak />
            </button>
        </div>
    </div>

    <div id="menu-publik" x-show="open" x-cloak class="border-t border-bq-border px-4 pb-5 pt-2 md:hidden">
        <nav aria-label="Menu utama" class="grid">
            @foreach ($links as $link)
                <a href="{{ $link['url'] }}" x-on:click="open = false" class="flex min-h-12 items-center rounded-bq-control px-3 text-base font-semibold hover:bg-bq-primary-light">{{ $link['label'] }}</a>
            @endforeach
        </nav>
        <x-public.landing.account-action class="bq-btn-soft mt-3 w-full" />
        @if ($visitor)
            <form method="POST" action="{{ route('logout') }}" class="mt-1">
                @csrf
                <button type="submit" class="flex min-h-12 w-full cursor-pointer items-center justify-center rounded-bq-control text-base font-semibold hover:bg-bq-primary-light">Keluar</button>
            </form>
        @endif
    </div>
</header>
