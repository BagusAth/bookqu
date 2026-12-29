{{--
    A row with an icon, a bold line and a small line. With `href` it leads on; without it, it opens in place and shows
    the slot. Several rows share one card with `sf-card sf-rows overflow-hidden`.
--}}
@props(['icon', 'title', 'detail' => null, 'href' => null, 'open' => false, 'external' => false])

@php($body = 'min-w-0 grow [overflow-wrap:anywhere]')
@if ($href)
    <a href="{{ $href }}" @if ($external) target="_blank" rel="noopener noreferrer" @endif {{ $attributes->class('sf-row') }}>
        <span class="sf-row-icon"><x-customer.icon :name="$icon" /></span>
        <span class="{{ $body }}"><span class="sf-num block text-[15px] font-bold leading-5">{{ $title }}</span>@if ($detail)<span class="mt-0.5 block text-[13px] leading-[18px] text-sf-muted">{{ $detail }}</span>@endif</span>
        <x-customer.icon name="chevron-right" :stroke="2" class="text-sf-muted" />
    </a>
@else
    <details @if ($open) open @endif {{ $attributes }}>
        <summary class="sf-row">
            <span class="sf-row-icon"><x-customer.icon :name="$icon" /></span>
            <span class="{{ $body }}"><span class="sf-num block text-[15px] font-bold leading-5">{{ $title }}</span>@if ($detail)<span class="mt-0.5 block text-[13px] leading-[18px] text-sf-muted">{{ $detail }}</span>@endif</span>
            <x-customer.icon name="chevron-down" :stroke="2" class="sf-row-chevron" />
        </summary>
        <div class="px-[18px] pb-[18px] pt-1">{{ $slot }}</div>
    </details>
@endif
