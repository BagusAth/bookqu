{{-- Date tile: month, day and weekday on the brand tint. `struck` crosses the day out (cancelled). --}}
@props(['month', 'day', 'weekday' => null, 'struck' => false])

<div {{ $attributes->class('w-[72px] shrink-0 rounded-sf-card-small bg-sf-tint-strong py-2 text-center') }}>
    <p class="text-[13px] font-semibold leading-4">{{ $month }}</p>
    <p @class(['sf-num text-[30px] font-bold leading-9 text-sf-primary-text', 'line-through' => $struck])>{{ $day }}</p>
    @if ($weekday)
        <p class="text-[13px] leading-4">{{ $weekday }}</p>
    @endif
</div>
