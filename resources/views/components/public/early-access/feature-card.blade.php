{{-- Feature card of the early access hero (BQ-175): a small example, an eyebrow and a short promise. The `illustration` slot is decorative. --}}
@props(['eyebrow'])

<li {{ $attributes->class('flex flex-col gap-5 rounded-[22px] bg-bq-surface p-5 text-left shadow-bq md:p-6') }}>
    <div class="min-h-36 rounded-bq-panel bg-bq-primary-light p-4" aria-hidden="true">
        {{ $illustration }}
    </div>
    <div>
        <p class="text-bq-body text-bq-text-muted">{{ $eyebrow }}</p>
        <h3 class="mt-1 text-lg leading-snug text-bq-ink [&_strong]:font-bold">{{ $slot }}</h3>
    </div>
</li>
