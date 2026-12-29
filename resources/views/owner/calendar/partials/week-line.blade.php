{{-- The strip of one service on a phone: the hours of the day as lines under the same scale, and the present time. --}}
<span class="bq-week-strip bq-week-line" aria-hidden="true">
    @foreach (array_slice($weekGrid['ticks'], 1) as $tick)<span class="absolute inset-y-0 w-px bg-bq-border" style="left: {{ $tick['left'] }}%"></span>@endforeach
    @foreach ($cell['bars'] as $bar)<span class="bq-week-mark bq-week-{{ $bar['state'] }} grid content-center overflow-hidden pl-1 font-bq-display text-bq-small leading-none font-bold text-bq-ink" style="left: {{ $bar['left'] }}%; width: calc({{ $bar['width'] }}% - 2px)">{{ $bar['hour'] }}</span>@endforeach
    @if ($isToday && $weekGrid['now'] !== null)<span class="absolute inset-y-0 z-1 w-0.5 bg-bq-ink" style="left: {{ $weekGrid['now'] }}%"></span>@endif
</span>
