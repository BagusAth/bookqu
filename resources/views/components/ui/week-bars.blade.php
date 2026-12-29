{{--
    Days of a longer period, seven at a time, for a narrow page: bars wide enough to press with their amount above, the
    chosen day in large type on top, and a small chart per week below to go to another one. Each week has its own scale,
    so a calm week still shows its days; the small charts share one, so the weeks can be compared.
    `items` is [['date', 'value', 'text', 'short', 'now'], …], `total` the amount of the whole period and
    `short` the page's own way to write a small amount.
--}}
@props(['items', 'label', 'total', 'short'])

@php
    $weeks = array_chunk($items, 7);
    $most = max([1, ...array_map(fn (array $item): float => abs((float) $item['value']), $items)]);
    $best = max(array_column($items, 'value'));
    $hasValue = fn (array $week): bool => array_any($week, fn (array $item): bool => (float) $item['value'] !== 0.0);
    // Opens on the last week with money in it, on its best day.
    $start = array_find_key(array_reverse($weeks, true), $hasValue) ?? array_key_last($weeks);
    $favourite = array_map(fn (array $week): string => collect($week)->sortByDesc('value')->first()['date'], $weeks);
    $day = fn (array $item): \Carbon\CarbonImmutable => \Carbon\CarbonImmutable::parse($item['date'])->locale('id');
    $color = fn (array $item): string => match (true) { $item['value'] < 0 => 'bg-bq-danger', $item['now'] => 'bg-bq-accent', $item['value'] > 0 && $item['value'] === $best => 'bg-bq-heat-4', default => 'bg-bq-heat-2' };
@endphp

<div {{ $attributes->class('min-w-0') }} role="group" aria-label="{{ $label }}" x-data="{ week: {{ $start }}, picked: @js($favourite[$start]), favourite: @js($favourite) }">
    <div aria-live="polite">
        @foreach ($items as $item)
            <p x-show="picked === '{{ $item['date'] }}'" @if ($item['date'] !== $favourite[$start]) x-cloak @endif>
                <span class="block text-bq-text-muted">{{ $day($item)->translatedFormat('l, j F') }}{{ $item['now'] ? ', hari ini' : '' }}</span>
                <b class="bq-num block font-bq-display text-4xl font-bold wrap-anywhere text-bq-ink">{{ $item['text'] }}</b>
                <span class="block min-h-4.5 text-bq-small font-semibold text-bq-data-text">{{ $item['value'] > 0 && $item['value'] === $best ? 'Hari tertinggi di periode ini' : '' }}</span>
            </p>
        @endforeach
    </div>
    @foreach ($weeks as $index => $week)
        @php $top = max([1, ...array_map(fn (array $item): float => abs((float) $item['value']), $week)]); @endphp
        <div class="mt-3 grid grid-cols-7 gap-1" x-show="week === {{ $index }}" @if ($index !== $start) x-cloak @endif>
            @foreach ($week as $item)
                <button type="button" class="grid h-54 min-w-0 cursor-pointer grid-rows-[minmax(0,1fr)_auto] justify-items-center rounded-bq-control px-0.5 pt-2 pb-1.5" aria-label="{{ $day($item)->translatedFormat('l, j F') }}, {{ $item['text'] }}"
                    x-bind:aria-pressed="picked === '{{ $item['date'] }}'" x-bind:class="picked === '{{ $item['date'] }}' ? 'bg-bq-primary-light' : ''" x-on:click="picked = '{{ $item['date'] }}'">
                    <span class="flex h-full w-full min-w-0 flex-col items-center justify-end gap-1">
                        <span class="bq-num font-bq-display text-bq-small leading-3.75 font-semibold tracking-tight whitespace-nowrap text-bq-ink">{{ $item['short'] }}</span>
                        <span class="block w-[88%] shrink-0 rounded-bq-small {{ $color($item) }}" style="height: {{ round(max(2, abs((float) $item['value']) / $top * 74), 1) }}%"></span>
                    </span>
                    <span class="mt-1.5 text-bq-small leading-4.5 text-bq-text-muted">{{ mb_substr($day($item)->translatedFormat('l'), 0, 3) }}<b class="block text-bq-ink">{{ $day($item)->day }}</b></span>
                </button>
            @endforeach
        </div>
    @endforeach
    <div class="mt-4 border-t border-bq-border pt-4">
        <p class="flex flex-wrap justify-between gap-x-3 text-bq-ink"><b>Pilih minggu</b><span>Total <b class="bq-num">{{ $total }}</b></span></p>
        <div class="mt-2.5 grid grid-cols-4 gap-1.5">
            @foreach ($weeks as $index => $week)
                @php
                    [$from, $to] = [$day($week[0]), $day($week[array_key_last($week)])];
                    $span = $from->isSameDay($to) ? $from->translatedFormat('j M') : ($from->isSameMonth($to) ? $from->day.'–'.$to->translatedFormat('j M') : $from->translatedFormat('j M').'–'.$to->translatedFormat('j M'));
                @endphp
                <button type="button" class="grid min-w-0 cursor-pointer content-between gap-1.5 rounded-bq-control bg-bq-background px-1.5 py-2 text-left text-bq-small" aria-label="{{ $span }}, {{ $short(array_sum(array_column($week, 'value'))) }}" x-bind:aria-pressed="week === {{ $index }}"
                    x-bind:class="week === {{ $index }} && 'bg-bq-primary-light! ring-2 ring-bq-primary ring-inset'" x-on:click="week = {{ $index }}; picked = favourite[{{ $index }}]">
                    <span class="leading-4 tracking-tight text-bq-ink">{{ $span }}</span>
                    <span class="flex h-7 items-end gap-px" aria-hidden="true">@foreach ($week as $item)<span class="block min-w-0 flex-1 rounded-[2px] bg-bq-heat-3" style="height: {{ round(max(6, abs((float) $item['value']) / $most * 100)) }}%"></span>@endforeach @for ($gap = count($week); $gap < 7; $gap++)<span class="min-w-0 flex-1"></span>@endfor</span>
                    <b class="bq-num text-bq-ink">{{ $short(array_sum(array_column($week, 'value'))) }}</b>
                </button>
            @endforeach
        </div>
    </div>
</div>
