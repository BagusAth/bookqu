{{-- A rating as five stars. `value` may have a decimal; the last star is filled as far as the decimal says. --}}
@props(['value', 'max' => 5])

<span role="img" aria-label="{{ rtrim(rtrim(number_format((float) $value, 1, ',', '.'), '0'), ',') }} dari {{ $max }} bintang" {{ $attributes->class('flex shrink-0 gap-0.5') }}>
    @for ($i = 1; $i <= $max; $i++)
        @php $part = max(0, min(1, (float) $value - $i + 1)); @endphp
        <span class="relative">
        @if ($part > 0 && $part < 1)<svg class="absolute inset-0 size-4.5 fill-bq-accent text-bq-warning" style="clip-path: inset(0 {{ round((1 - $part) * 100) }}% 0 0)" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z"/></svg>@endif
        <svg @class(['size-4.5', 'fill-bq-accent text-bq-warning' => $part === 1 || $part === 1.0, 'fill-transparent text-bq-border-strong' => $part < 1]) viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z"/></svg>
        </span>
    @endfor
</span>
