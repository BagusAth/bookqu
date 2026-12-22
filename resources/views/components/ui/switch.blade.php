@props(['label', 'description' => null, 'end' => false, 'hideLabel' => false])

<label @class(['flex min-h-11 cursor-pointer items-center gap-3 py-1.5 text-bq-body', 'flex-row-reverse justify-between' => $end])>
    <input type="checkbox" role="switch" {{ $attributes->class('peer sr-only') }}>
    <span aria-hidden="true" class="relative h-7 w-12 shrink-0 rounded-full bg-bq-disabled transition-colors duration-150 after:absolute after:top-[3px] after:left-[3px] after:size-5.5 after:rounded-full after:bg-bq-surface after:transition-transform after:duration-150 peer-checked:bg-bq-primary peer-checked:after:translate-x-5 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-bq-primary peer-disabled:opacity-60"></span>
    <span @class(['min-w-0', 'sr-only' => $hideLabel])>
        <span class="block font-semibold">{{ $label }}</span>
        @if ($description)<span class="block text-bq-small text-bq-text-muted">{{ $description }}</span>@endif
    </span>
</label>
