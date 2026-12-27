{{--
    Frame of a legal page: band with title and date, contents list, then the sections in the slot
    (x-public.landing.legal-section, numbered in the order of `sections`).
--}}
@props(['title', 'updated', 'sections', 'picture'])

<x-public.landing.navbar />

<main id="konten">
    <div class="relative overflow-hidden bg-linear-to-b from-bq-primary-light to-bq-background">
        <x-public.landing.orbit class="-right-40 -top-56 size-[480px] md:-right-20 md:size-[620px]" />
        <div class="relative mx-auto grid max-w-[1120px] items-end gap-8 px-4 pt-10 md:grid-cols-[minmax(0,1fr)_200px] md:px-8 md:pt-16">
            <div class="pb-10 md:pb-16">
                <h1 class="text-[32px] font-bold leading-tight tracking-[-.02em] md:text-[48px]">{{ $title }}</h1>
                <p class="mt-2 text-bq-form text-bq-text-muted">Terakhir diperbarui: {{ $updated }}</p>
            </div>
            <img src="{{ asset('images/akun/'.$picture.'.svg') }}" alt="" class="hidden size-48 self-center md:mb-12 rounded-[28px] object-cover md:block">
        </div>
    </div>

    <div class="mx-auto grid max-w-[1120px] gap-6 px-4 pb-20 pt-2 md:px-8 md:pt-4 lg:grid-cols-[260px_minmax(0,1fr)] lg:gap-10">
        <details class="group self-start rounded-bq-panel bg-bq-surface shadow-bq-card lg:hidden">
            <summary class="flex min-h-13 cursor-pointer list-none items-center justify-between px-5 font-bold [&::-webkit-details-marker]:hidden">Daftar isi <x-owner.icon name="chevron-down" class="size-5 group-open:rotate-180" /></summary>
            <x-public.landing.legal-contents :sections="$sections" class="px-3 pb-3" />
        </details>
        <aside class="sticky top-24 hidden self-start rounded-[22px] bg-bq-surface p-3 shadow-bq-card lg:block">
            <h2 class="px-3 pt-2 font-bold">Daftar isi</h2>
            <x-public.landing.legal-contents :sections="$sections" class="mt-2" />
        </aside>

        <div class="min-w-0 rounded-[22px] bg-bq-surface p-5 shadow-bq-card md:p-10">
            <div class="max-w-[65ch] space-y-3 text-base leading-relaxed">{{ $intro }}</div>
            {{ $slot }}
        </div>
    </div>
</main>

<x-public.landing.footer />
