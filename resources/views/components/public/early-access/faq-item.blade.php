{{--
    One question of the early access FAQ (BQ-175). The answer is always visible; the same texts feed the
    FAQPage structured data of the page.
--}}
@props(['question'])

<article {{ $attributes->class('rounded-bq-panel bg-bq-surface px-5 py-4 shadow-bq-card') }}>
    <h3 class="text-base font-bold text-bq-ink">{{ $question }}</h3>
    <p class="mt-1 text-bq-form text-bq-text-muted">{{ $slot }}</p>
</article>
