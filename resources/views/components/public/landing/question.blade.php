{{-- One question with its answer folded below it. --}}
@props(['question', 'open' => false])

<details class="lp-question group border-t border-bq-border-strong" @if ($open) open @endif>
    <summary class="flex min-h-16 cursor-pointer list-none items-center gap-4 py-4 text-base font-bold transition-colors hover:text-bq-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-bq-primary md:text-lg [&::-webkit-details-marker]:hidden">
        <span class="min-w-0 grow">{{ $question }}</span>
        <x-owner.icon name="chevron-down" class="size-5 shrink-0 text-bq-primary group-open:rotate-180 motion-safe:transition-transform" />
    </summary>
    <p class="max-w-[68ch] pb-6 text-base text-bq-text-muted">{{ $slot }}</p>
</details>
