{{-- The day by the hour: one column per service or unit, the marigold line is now (Variation 4). --}}
@props(['columns', 'hours', 'nowOffset' => null, 'nowLabel' => null, 'minutes', 'blockTone' => null])

<div {{ $attributes->class('bq-panel overflow-x-auto') }} role="region" aria-label="Jadwal menurut jam" tabindex="0">
    <div class="bq-day-grid" style="--bq-calendar-columns: {{ count($columns) }}; --bq-calendar-minutes: {{ $minutes }}">
        <span aria-hidden="true" class="sticky left-0 z-20 border-b border-bq-border bg-bq-surface"></span>
        @foreach ($columns as $column)
            <div class="min-w-0 border-b border-bq-border px-1 pt-3 pb-2.5">
                @isset($column['picture'])<x-ui.service-image :src="$column['picture']" class="mb-2 h-13 w-full rounded-bq-control" />@endisset
                <p class="line-clamp-2 px-1 leading-[18px] font-bold text-bq-ink" title="{{ $column['name'] }}">{{ $column['name'] }}</p>
                @if ($column['note'] ?? null)<p class="truncate px-1 text-bq-small text-bq-text-muted" title="{{ $column['note'] }}">{{ $column['note'] }}</p>@endif
            </div>
        @endforeach
        <div class="bq-day-grid-track sticky left-0 z-20 bg-bq-surface" aria-hidden="true">
            @foreach ($hours as $hour)
                <span class="bq-num absolute left-3 text-bq-small text-bq-text-muted" style="top: calc({{ $hour['offset'] }} * var(--bq-calendar-minute))">{{ str_replace(':', '.', $hour['label']) }}</span>
            @endforeach
            @if ($nowOffset !== null)
                <span class="bq-num absolute left-1.5 z-10 -translate-y-1/2 rounded-[8px] bg-bq-accent px-1.5 py-0.5 text-bq-small font-bold text-bq-ink" style="top: calc({{ $nowOffset }} * var(--bq-calendar-minute))">{{ $nowLabel }}</span>
            @endif
        </div>
        @foreach ($columns as $column)
            <section aria-label="{{ $column['name'] }}" class="bq-day-grid-track relative">
                @if ($nowOffset !== null)
                    <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 z-10 border-t-2 border-bq-accent" style="top: calc({{ $nowOffset }} * var(--bq-calendar-minute))"></div>
                @endif
                @foreach ($column['slots'] as $slot)
                    <div class="bq-day-grid-slot" style="--bq-slot-top: {{ $slot['offset'] }}; --bq-slot-length: {{ $slot['length'] }}; --bq-slot-lane: {{ $slot['lane'] }}; --bq-slot-lanes: {{ $column['lanes'] }}">
                        @include('owner.partials.calendar.grid-slot')
                    </div>
                @endforeach
            </section>
        @endforeach
    </div>
</div>
