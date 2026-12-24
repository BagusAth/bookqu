{{--
    Upgrade prompt (owner-portal.md §3 rule 6 and §6): the one way a feature above the viewer's plan is shown.
    The page decides through EntitlementRules whether to render it; this component never decides access.
    `stage` fills the page: the offer on a card above a soft picture of the page, drawn in the `art` slot from
    invented shapes (never a figure of the business).
--}}
@props(['feature', 'plan', 'title' => null, 'description' => null, 'points' => [], 'stage' => false])

@php $line = $feature.' tersedia di paket '.$plan; @endphp

@if ($stage)
    <div role="note" {{ $attributes->class('relative isolate grid min-h-112 place-items-center overflow-clip rounded-bq-panel p-4 sm:p-8') }}>
        @isset($art)
            <div class="absolute inset-0 -z-10 grid content-start gap-4 p-2 opacity-70 blur-[2px] sm:grid-cols-2 sm:p-4" aria-hidden="true" inert>{{ $art }}</div>
        @else
            <div class="bq-locked-art" aria-hidden="true"><span></span><span></span><span class="bg-bq-primary-light!"></span><span></span><span></span><span></span></div>
        @endisset
        <section class="grid w-full max-w-lg justify-items-start gap-3 rounded-bq-panel bg-bq-surface p-6 shadow-bq sm:p-8">
            <span class="grid size-12 place-items-center rounded-bq-control bg-bq-primary-light text-bq-primary" aria-hidden="true"><x-owner.icon name="lock" class="size-6" /></span>
            <h2 class="font-bq-heading text-xl font-bold text-bq-ink text-balance">{{ $title ?? $line }}</h2>
            <p class="text-bq-form text-bq-text-muted">{{ $title ? $line.'. ' : '' }}{{ $description }}</p>
            @if ($points !== [])
                <ul class="grid gap-2">@foreach ($points as $point)<li class="flex items-center gap-2.5"><x-owner.icon name="check" class="size-4.5 shrink-0 text-bq-success" />{{ $point }}</li>@endforeach</ul>
            @endif
            <a href="{{ route('owner.subscription') }}" class="bq-btn bq-btn-primary mt-2">Lihat paket</a>
        </section>
    </div>
@else
    <div role="note" {{ $attributes->class('flex flex-wrap items-center gap-x-4 gap-y-3 rounded-bq-panel bg-bq-primary-light p-4 sm:px-5') }}>
        <span class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-surface text-bq-primary" aria-hidden="true"><x-owner.icon name="lock" /></span>
        <div class="min-w-0 flex-1 basis-60">
            <p class="font-bold text-bq-ink">{{ $title ?? $line }}</p>
            <p class="text-bq-text-muted">{{ $description ?? 'Naikkan paket untuk memakai fitur ini. Data dan pengaturan Anda yang lain tidak berubah.' }}</p>
        </div>
        <a href="{{ route('owner.subscription') }}" class="bq-btn bq-btn-primary">Lihat paket</a>
    </div>
@endif
