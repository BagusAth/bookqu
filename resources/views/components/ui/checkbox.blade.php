@props(['label', 'hideLabel' => false])

<label class="inline-flex min-h-8 cursor-pointer items-center gap-2 text-bq-small max-md:min-h-11 max-md:min-w-11">
    <input type="checkbox" {{ $attributes->class('size-5 shrink-0 accent-bq-primary') }}>
    <span @class(['sr-only' => $hideLabel])>{{ $label }}</span>
</label>
