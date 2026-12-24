{{--
    Service card: large picture, name, duration, first free day, price and an action. Three columns on desktop,
    two on tablet; on phone put it in a `sf-scroll-row` with a fixed width.
    Without `href`, pass `value` to render a submit button (`name="service_id"`) inside the selection form.
--}}
@props([
    'href' => null,
    'value' => null,
    'name',
    'price',
    'duration' => null,
    'category' => null,
    'description' => null,
    'image' => null,
    'favorite' => true,
    'showOpenDay' => false,
    'openDay' => null,
])

@if ($href)
<a href="{{ $href }}" {{ $attributes->class('sf-card group flex flex-col overflow-hidden') }}>
@else
<button type="submit" name="service_id" value="{{ $value }}" aria-label="Pilih {{ $name }}" {{ $attributes->class('sf-card group flex w-full cursor-pointer flex-col overflow-hidden text-left') }}>
@endif
    <span class="relative block w-full">
        <x-customer.service-picture :src="$image" :name="$name" class="h-[158px] w-full lg:h-44" />
        @if ($favorite)
            <span class="absolute left-3 top-3 rounded-sf-chip bg-sf-surface px-2.5 py-1 text-xs font-bold text-sf-text">Favorit</span>
        @endif
    </span>
    <span class="flex w-full grow flex-col px-4 pb-4 pt-3.5">
        <span class="line-clamp-2 [overflow-wrap:anywhere] text-[17px] font-bold leading-[23px]" title="{{ $name }}">{{ $name }}</span>
        @if ($duration || $category)
            <span class="mt-1 text-sm text-sf-muted">{{ $duration ?: $category }}</span>
        @endif
        @if (filled($description))
            <span class="mt-1.5 hidden text-[13px] leading-[19px] text-sf-muted md:line-clamp-2">{{ $description }}</span>
        @endif
        @if ($showOpenDay)
            <x-customer.next-open :day="$openDay" class="mt-2.5" />
        @endif
        <span class="mt-auto flex items-center justify-between gap-3 pt-3.5">
            <span class="sf-num text-lg font-bold">{{ $price }}</span>
            <span @class(['px-5', 'sf-btn-tint group-hover:bg-sf-primary group-hover:text-sf-on-primary' => ! $showOpenDay || $openDay, 'sf-btn-secondary' => $showOpenDay && ! $openDay]) aria-hidden="true">{{ $showOpenDay && ! $openDay ? 'Lihat' : 'Pilih' }}</span>
        </span>
    </span>
@if ($href)</a>@else</button>@endif
