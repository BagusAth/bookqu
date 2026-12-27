{{-- Heading of a section on the public home and the early access page. Pass its `id` to the section's `aria-labelledby`. --}}
@props(['id'])

<div>
    <h2 id="{{ $id }}" {{ $attributes->class('max-w-[22ch] text-[32px] font-bold leading-[1.1] tracking-[-.03em] text-balance md:text-[48px]') }}>{{ $slot }}</h2>
    @isset($lead)
        <p class="mt-4 max-w-[560px] text-base text-bq-text-muted md:text-lg">{{ $lead }}</p>
    @endisset
</div>
