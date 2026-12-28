{{--
    The seats of a class, one mark per seat: a taken one in colour, darker as the class fills, and the free ones open.
    More than sixteen seats would become dots, so a larger class is one line. The words beside it say the numbers.
--}}
@props(['taken', 'capacity', 'past' => false, 'small' => false])

@php
    $share = $capacity > 0 ? min(1, $taken / $capacity) : 0;
    $tone = match (true) { $past => 'bg-bq-border-strong', $share >= .75 => 'bg-bq-heat-4', $share >= .4 => 'bg-bq-heat-3', default => 'bg-bq-heat-2' };
    $height = $small ? 'h-2.75' : 'h-5.5';
@endphp

<span aria-hidden="true" {{ $attributes->class(['flex w-full', $small ? 'gap-0.5' : 'gap-0.75', $height]) }}>
    @if ($capacity <= 16)
        @for ($seat = 1; $seat <= $capacity; $seat++)<span @class(['min-w-0 flex-1', $small ? 'rounded-[3px]' : 'rounded-bq-tiny', $seat <= $taken ? $tone : ($small ? 'bg-bq-surface' : 'bg-bq-surface-2')])></span>@endfor
    @else
        <span @class(['block w-full overflow-hidden rounded-bq-tiny', $small ? 'bg-bq-surface' : 'bg-bq-surface-2'])><span class="block h-full rounded-bq-tiny {{ $tone }}" style="width: {{ round($share * 100) }}%"></span></span>
    @endif
</span>
