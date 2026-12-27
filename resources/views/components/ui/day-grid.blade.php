{{--
    The day by the hour: one column per service or unit (Variation 4). A line per hour and per column keeps the eye
    on its row and column, the names stay in view while scrolling, a grey band is the break, marigold is now.
--}}
@props(['columns', 'hours', 'breaks' => [], 'nowOffset' => null, 'nowLabel' => null, 'minutes', 'blockTone' => null])

<div {{ $attributes->class('bq-panel bq-day-grid-frame') }} role="region" aria-label="Jadwal menurut jam" tabindex="0">
    <div class="bq-day-grid" style="--bq-calendar-columns: {{ count($columns) }}; --bq-calendar-minutes: {{ $minutes }}">
        <span aria-hidden="true" class="bq-day-grid-head left-0 z-30 rounded-tl-bq-panel"></span>
        @foreach ($columns as $column)
            <div @class(['bq-day-grid-head z-20 min-w-0 border-l px-2 pt-3 pb-2.5', 'rounded-tr-bq-panel' => $loop->last])>
                @isset($column['picture'])<x-ui.service-image :src="$column['picture']" class="mb-2 h-13 w-full rounded-bq-control" />@endisset
                <p class="line-clamp-2 leading-[18px] font-bold text-bq-ink" title="{{ $column['name'] }}">{{ $column['name'] }}</p>
                @if ($column['note'] ?? null)<p class="truncate text-bq-small text-bq-text-muted" title="{{ $column['note'] }}">{{ $column['note'] }}</p>@endif
            </div>
        @endforeach
        <div class="bq-day-grid-track sticky left-0 z-10 bg-bq-surface" aria-hidden="true">
            @foreach ($hours as $hour)
                <span class="bq-num absolute left-3 -translate-y-1/2 text-bq-small text-bq-text-muted" style="top: calc({{ $hour['offset'] }} * var(--bq-calendar-minute))">{{ str_replace(':', '.', $hour['label']) }}</span>
            @endforeach
            @if ($nowOffset !== null)
                <span class="bq-num absolute left-1.5 z-10 -translate-y-1/2 rounded-bq-small bg-bq-accent px-1.5 py-0.5 text-bq-small font-bold text-bq-ink" style="top: calc({{ $nowOffset }} * var(--bq-calendar-minute))">{{ $nowLabel }}</span>
            @endif
        </div>
        @foreach ($columns as $column)
            <section aria-label="{{ $column['name'] }}" class="bq-day-grid-track bq-day-grid-lines relative border-l border-bq-border">
                @foreach ($breaks as $break)
                    <div class="absolute inset-x-0 grid place-content-center bg-bq-surface-2 text-bq-small text-bq-text-muted" style="top: calc({{ $break['offset'] }} * var(--bq-calendar-minute)); height: calc({{ $break['length'] }} * var(--bq-calendar-minute))"><span @class(['sr-only' => $loop->parent->index !== intdiv(count($columns) - 1, 2)])>Istirahat</span></div>
                @endforeach
                @if ($nowOffset !== null)
                    <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 z-[5] border-t-2 border-bq-accent" style="top: calc({{ $nowOffset }} * var(--bq-calendar-minute))"></div>
                @endif
                @foreach ($column['slots'] as $slot)
                    <div class="bq-day-grid-slot" style="--bq-slot-top: {{ $slot['offset'] }}; --bq-slot-length: {{ $slot['length'] }}; --bq-slot-lane: {{ $slot['lane'] }}; --bq-slot-lanes: {{ $column['lanes'] }}">
                        @include('owner.calendar.partials.grid-slot')
                    </div>
                @endforeach
            </section>
        @endforeach
    </div>
</div>
