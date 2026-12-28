{{--
    One day by the hour: a row per service or unit, time from left to right. The names stay in view while the hours
    scroll sideways, a grey band is the break and the marked line is now. Each row's slots come from the slot view.
--}}
@props(['rows', 'hours', 'breaks' => [], 'nowOffset' => null, 'nowLabel' => null, 'minutes', 'hourWidth' => 58, 'blockTone' => null])

@php $at = fn (int|float $offset): string => round($offset / $minutes * 100, 3).'%'; @endphp
<div {{ $attributes->class('relative') }} x-data="ownerDayGrid({{ $nowOffset === null ? 'null' : round($nowOffset / $minutes, 3) }})">
<div x-show="earlier" x-cloak class="bq-day-grid-edge bq-day-grid-earlier"><button type="button" x-on:click="step(-1)" class="bq-day-grid-step" aria-label="Lihat jam sebelumnya" title="Jam sebelumnya"><x-owner.icon name="chevron-left" class="size-4.5" /></button></div>
<div x-show="later" x-cloak class="bq-day-grid-edge bq-day-grid-later"><button type="button" x-on:click="step(1)" class="bq-day-grid-step" aria-label="Lihat jam berikutnya" title="Jam berikutnya"><x-owner.icon name="chevron-right" class="size-4.5" /></button></div>
<div class="bq-day-grid-frame" x-ref="frame" x-on:scroll.passive="look()" role="region" aria-label="Jadwal menurut jam" tabindex="0">
    <div class="bq-day-grid" style="--bq-calendar-hours: {{ $minutes / 60 }}; --bq-calendar-hour: {{ $hourWidth }}px">
        <span aria-hidden="true" class="bq-day-grid-name"></span>
        <div class="relative h-9" aria-hidden="true">
            @foreach ($hours as $hour)
                {{-- A label starts at its line; the one the time now would cover is left out. --}}
                @php $beside = fn (int $width): bool => $nowOffset === null || ($hour['offset'] - $nowOffset) * $width / 60 > 28 || ($hour['offset'] - $nowOffset) * $width / 60 <= -58; @endphp
                @if ($beside($hourWidth))
                    <span @class(['bq-num absolute top-2 text-bq-small text-bq-text-muted', 'bq-day-grid-tight' => ! $beside(42)]) style="left: {{ $at($hour['offset']) }}">{{ $hour['label'] }}</span>
                @endif
            @endforeach
            @if ($nowOffset !== null)
                <span class="bq-num absolute top-1.5 z-10 -translate-x-1/2 rounded-bq-small bg-bq-accent px-1.5 py-0.5 text-bq-small font-bold text-bq-ink" style="left: {{ $at($nowOffset) }}">{{ $nowLabel }}</span>
            @endif
        </div>
        @foreach ($rows as $row)
            <div class="bq-day-grid-name">
                @isset($row['picture'])<x-ui.service-image :src="$row['picture']" class="size-9 rounded-bq-small" />@endisset
                <span class="min-w-0"><span class="line-clamp-3 leading-4.25 font-bold break-words text-bq-ink" title="{{ $row['name'] }}">{{ $row['name'] }}</span>@if ($row['note'] ?? null)<span class="block truncate text-bq-small text-bq-text-muted" title="{{ $row['note'] }}">{{ $row['note'] }}</span>@endif</span>
            </div>
            <section aria-label="{{ $row['name'] }}" class="bq-day-grid-track" style="--bq-slot-lanes: {{ $row['lanes'] }}">
                @foreach ($breaks as $break)
                    <div class="absolute inset-y-0 bg-bq-surface-2" title="Istirahat" style="left: {{ $at($break['offset']) }}; width: {{ $at($break['length']) }}"><span class="sr-only">Istirahat</span></div>
                @endforeach
                @if ($nowOffset !== null)<span aria-hidden="true" class="bq-day-grid-now" style="left: {{ $at($nowOffset) }}"></span>@endif
                @foreach ($row['slots'] as $slot)
                    <div class="bq-day-grid-slot" style="--bq-slot-left: {{ $at($slot['offset']) }}; --bq-slot-width: {{ $at($slot['length']) }}; --bq-slot-lane: {{ $slot['lane'] }}">
                        @include('owner.calendar.partials.grid-slot')
                    </div>
                @endforeach
            </section>
        @endforeach
    </div>
</div>
</div>
