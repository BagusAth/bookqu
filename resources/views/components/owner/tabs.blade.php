{{--
    Tabs with the active tab in the URL (BQ-129, owner-portal.md §9). Each tab is a link to the
    same page with `?{param}={key}`, keeping the other query values; an unknown or missing value
    selects the first tab. The page reads the same parameter to render the active panel.
    From 768 px the open tab is underlined; `chips` keeps the pills there too (the Booking list).
--}}
@props([
    'tabs' => [],
    'param' => 'tab',
    'active' => null,
    'label' => 'Bagian halaman',
    'baseUrl' => null,
    'counts' => [],
    'attentionTabs' => ['action'],
    'chips' => false,
])

@php
    $keys = array_map('strval', array_keys($tabs));
    $requested = $active ?? request()->query($param);
    $current = in_array((string) $requested, $keys, true) ? (string) $requested : ($keys[0] ?? null);
@endphp

{{-- BQ-161: on phones the row fades at its right edge to show it scrolls, until its end is reached, and the active tab scrolls into view. --}}
<nav role="tablist" aria-label="{{ $label }}" x-data="{ end: false, show() { const tab = this.$root.querySelector('[aria-current]'); if (tab) this.$root.scrollLeft += tab.getBoundingClientRect().left - this.$root.getBoundingClientRect().left - (this.$root.clientWidth - tab.offsetWidth) / 2; this.check() }, check() { this.end = this.$root.scrollLeft + this.$root.clientWidth >= this.$root.scrollWidth - 4 } }" x-init="show(); document.fonts?.ready.then(() => show()); new ResizeObserver(() => show()).observe($root)" x-on:scroll.passive="check()" x-bind:class="end && 'max-md:mask-none'" {{ $attributes->merge(['class' => ($chips ? 'gap-1.5 ' : 'bq-tabs-line gap-1.5 md:gap-7 ').'flex overflow-x-auto no-scrollbar max-md:-mx-3 max-md:px-3 max-md:[mask-image:linear-gradient(to_right,black_calc(100%-2rem),transparent)]']) }}>
    @foreach ($tabs as $key => $tabLabel)
        @php $isActive = (string) $key === $current; @endphp
        <a
            role="tab"
            href="{{ $baseUrl ? url()->query($baseUrl, [$param => $key]) : request()->fullUrlWithQuery([$param => $key, 'page' => null]) }}"
            aria-selected="{{ $isActive ? 'true' : 'false' }}"
            @if ($isActive) aria-current="page" @endif
            @class(['bq-chip', 'bq-chip-on' => $isActive && $chips, 'max-md:bq-selected' => $isActive && ! $chips, 'bq-tab' => ! $chips, 'bq-tab-on' => $isActive && ! $chips])
        >
            {{ $tabLabel }}
            @isset($counts[$key])
                {{-- BQ-162 (prototype .tabs): plain muted counts; marigold only for what needs the owner. --}}
                @if (in_array($key, $attentionTabs, true) && $counts[$key] > 0)
                    <span class="bq-count">{{ $counts[$key] }}</span>
                @else
                    <span @class(['text-bq-small font-bold tabular-nums', 'md:rounded-bq-tiny md:bg-bq-surface-2 md:px-1.5' => ! $chips])>{{ $counts[$key] }}</span>
                @endif
            @endisset
        </a>
    @endforeach
</nav>
