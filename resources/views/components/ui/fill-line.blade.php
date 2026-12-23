{{-- Fill line: the thin line that always means "how full". `value` is 0–100; name the meaning in `label`. --}}
@props(['value', 'label' => null, 'now' => false, 'onDark' => false, 'soft' => false])

@php $width = max(0, min(100, (int) round((float) $value))); @endphp

<span role="img" aria-label="{{ $label ?? $width.' persen terisi' }}" {{ $attributes->class(['block h-1.5 w-full overflow-hidden rounded-full', $onDark ? 'bg-white/25' : 'bg-bq-primary-light']) }}>
    <span @class(['block h-full rounded-full', $now ? 'bg-bq-accent' : ($onDark ? 'bg-white' : ($soft ? 'bg-bq-selected-border' : 'bg-bq-primary'))]) style="width: {{ $width }}%"></span>
</span>
