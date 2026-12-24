{{-- Numbered step of "Mulai dalam tiga langkah" (BQ-175). Render inside an <ol>; `accent` marks the final step. --}}
@props([
    'number',
    'title',
    'accent' => false,
])

<li {{ $attributes->class('flex items-center gap-4 rounded-bq-panel bg-bq-surface p-5 shadow-bq-card') }}>
    <span @class([
        'bq-num grid size-12 shrink-0 place-items-center rounded-full text-xl font-bold',
        'bg-bq-data-bg text-bq-data-text' => $accent,
        'bg-bq-primary-light text-bq-primary' => ! $accent,
    ]) aria-hidden="true">{{ $number }}</span>
    <div>
        <h3 class="text-lg font-bold"><span class="sr-only">Langkah {{ $number }}: </span>{{ $title }}</h3>
        <p class="mt-0.5 text-bq-form text-bq-text-muted">{{ $slot }}</p>
    </div>
</li>
