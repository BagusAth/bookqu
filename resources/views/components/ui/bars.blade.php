{{--
    A bar chart for one series (Variation 4): soft bars, the highest in full colour, the running one with a dashed edge.
    `items` is [['label', 'value', 'text', 'now'], …]. With `labels` every bar shows its amount and name; without, every
    seventh name is shown and a line below names the highest bar and the running one. More than seven bars drop the amounts and the year on a phone. Touching a bar, or sliding over them, names its value below: a phone has no title to hover.
    Screen readers get the values as a list.
--}}
@props(['items', 'label', 'labels' => true, 'tall' => false])

@php
    $top = max([1, ...array_map(fn (array $item): float => abs((float) $item['value']), $items)]);
    $dense = count($items) > 7;
    $touchable = array_filter(array_column($items, 'text')) !== [] && (! $labels || $dense);
    $best = array_search(max(array_column($items, 'value') ?: [0]), array_column($items, 'value'), true);
@endphp

<figure {{ $attributes->class('m-0 min-w-0') }} aria-label="{{ $label }}"
    @if ($touchable) x-data="{
        bars: {{ \Illuminate\Support\Js::from(array_map(fn (array $item): array => [$item['label'], $item['text']], $items)) }},
        picked: null,
        pick(event) {
            if (event.type === 'pointermove' && ! event.buttons) return;
            const box = event.currentTarget.getBoundingClientRect();
            this.picked = Math.min(this.bars.length - 1, Math.max(0, Math.floor((event.clientX - box.left) / box.width * this.bars.length)));
        },
    }" @endif>
    <div @class(['flex items-end', 'gap-1.5 sm:gap-2.5' => $labels, 'gap-px sm:gap-1' => ! $labels, 'h-52' => $tall, 'h-40' => ! $tall, 'cursor-pointer touch-pan-y' => $touchable]) aria-hidden="true" @if ($touchable) x-on:pointerdown="pick($event)" x-on:pointermove="pick($event)" @endif>
        @foreach ($items as $item)
            @php $height = max(1.5, abs((float) $item['value']) / $top * 100); @endphp
            <div class="group relative flex h-full min-w-0 flex-1 flex-col justify-end" title="{{ $item['label'] }}: {{ $item['text'] }}" @if ($touchable) x-bind:class="picked !== null && picked !== {{ $loop->index }} && 'opacity-50'" @endif>
                @if ($labels)<span @class(['bq-num mb-1.5 truncate text-center text-bq-small font-semibold text-bq-ink', 'max-sm:hidden' => $dense])>{{ $item['short'] ?? $item['text'] }}</span>@endif
                <span style="height: {{ round($height * ($labels ? .84 : 1), 1) }}%" @class([
                    'block shrink-0 group-hover:opacity-80', 'rounded-bq-small' => $labels, 'rounded-t-[3px] sm:rounded-bq-tiny' => ! $labels,
                    'bg-bq-danger' => $item['value'] < 0,
                    'bg-bq-accent' => $item['value'] >= 0 && $item['now'] && ! $labels,
                    'border-2 border-dashed border-bq-data' => $item['value'] >= 0 && $item['now'] && $labels,
                    'bg-bq-heat-1' => $item['value'] >= 0 && $item['now'] && $labels && $loop->index !== $best,
                    'bg-bq-data' => $item['value'] > 0 && (! $item['now'] || $labels) && $loop->index === $best,
                    'bg-bq-heat-2' => $item['value'] >= 0 && ! $item['now'] && $loop->index !== $best,
                ])></span>
            </div>
        @endforeach
    </div>
    <div class="mt-2 flex justify-between gap-1.5 text-bq-small text-bq-text-muted sm:gap-2.5" aria-hidden="true">
        @if ($labels)
            @foreach ($items as $item)<span class="min-w-0 flex-1 text-center max-sm:text-xs">@if ($dense)<span class="sm:hidden">{{ strtok($item['label'], ' ') }}</span><span class="max-sm:hidden">{{ $item['label'] }}</span>@else{{ $item['label'] }}@endif @if ($item['now'])<span @class(['block text-xs sm:inline', 'max-sm:hidden' => $dense])>berjalan</span>@endif</span>@endforeach
        @else
            @foreach ($items as $item)<span class="relative h-5 min-w-0 flex-1">@if ($loop->index % 7 === 0)<span class="absolute left-0 whitespace-nowrap">{{ $item['label'] }}</span>@endif</span>@endforeach
        @endif
    </div>
    @if ($touchable)
        <p class="mt-2 text-bq-small text-bq-text-muted" aria-hidden="true"><span x-show="picked === null">Sentuh batang untuk melihat nilainya.</span><span x-show="picked !== null" x-cloak><span x-text="bars[picked]?.[0]"></span>, <b class="bq-num text-bq-ink" x-text="bars[picked]?.[1]"></b></span></p>
    @endif
    @if (! $labels && $best !== false && $items[$best]['value'] > 0)
        @php $running = array_search(true, array_column($items, 'now'), true); @endphp
        <p class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-bq-small text-bq-text-muted" aria-hidden="true">
            <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-bq-data"></span>Tertinggi {{ $items[$best]['label'] }}, <b class="bq-num text-bq-ink">{{ $items[$best]['text'] }}</b></span>
            @if ($running !== false)<span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-bq-accent"></span>Hari ini, <b class="bq-num text-bq-ink">{{ $items[$running]['text'] }}</b></span>@endif
        </p>
    @endif
    <ul class="sr-only">@foreach ($items as $item)<li>{{ $item['label'] }}: {{ $item['text'] }}</li>@endforeach</ul>
</figure>
