{{--
    Service row on phone: picture, name, duration, first free day and price.
    Without `href`, pass `value` to render a submit button (`name="service_id"`) inside the selection form.
--}}
@props([
    'href' => null,
    'value' => null,
    'name',
    'price',
    'duration' => null,
    'image' => null,
    'showOpenDay' => false,
    'openDay' => null,
])

@if ($href)
<a href="{{ $href }}" {{ $attributes->class('sf-card flex items-center gap-3.5 p-2.5 pr-3.5') }}>
@else
<button type="submit" name="service_id" value="{{ $value }}" aria-label="Pilih {{ $name }}" {{ $attributes->class('sf-card flex w-full cursor-pointer items-center gap-3.5 p-2.5 pr-3.5 text-left') }}>
@endif
    <x-customer.service-picture :src="$image" :name="$name" class="size-[84px] rounded-sf-card-small" />
    <span class="flex min-w-0 grow flex-col">
        <span class="line-clamp-2 [overflow-wrap:anywhere] text-[15px] font-bold leading-5" title="{{ $name }}">{{ $name }}</span>
        <span class="mt-0.5 flex flex-wrap items-baseline justify-between gap-x-3">
            <span class="text-[13px] text-sf-muted">{{ $duration }}</span>
            <span class="sf-num text-[15px] font-bold">{{ $price }}</span>
        </span>
        @if ($showOpenDay)
            <x-customer.next-open :day="$openDay" class="mt-1" />
        @endif
    </span>
@if ($href)</a>@else</button>@endif
