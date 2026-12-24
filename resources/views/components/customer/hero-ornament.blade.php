{{--
    The drawing at the right of a header (design A §5): one of `App\Support\HeaderPattern::PATTERNS`. `rings` sets the
    size and place of the rings, which hang over the edge; every other pattern fills the right side and fades towards
    the text. Colours follow the header (`sf-hero` or `sf-head`). Hidden when a banner is shown.
--}}
@props(['pattern' => 'rings', 'rings' => ''])

@if ($pattern === 'rings' || ! array_key_exists($pattern, \App\Support\HeaderPattern::PATTERNS))
<svg data-pattern="rings" aria-hidden="true" focusable="false" viewBox="0 0 260 260" fill="none" {{ $attributes->class(['sf-hero-ornament', $rings]) }}>
    <circle cx="130" cy="130" r="128" stroke="currentColor" stroke-width="1.5" vector-effect="non-scaling-stroke" />
    <circle cx="130" cy="130" r="96" stroke="currentColor" stroke-width="1.5" vector-effect="non-scaling-stroke" />
    <circle cx="130" cy="130" r="64" stroke="currentColor" stroke-width="1.5" vector-effect="non-scaling-stroke" />
    <circle class="sf-hero-disc" cx="130" cy="130" r="36" />
</svg>
@else
<svg data-pattern="{{ $pattern }}" aria-hidden="true" focusable="false" viewBox="0 0 620 300" preserveAspectRatio="xMaxYMid slice" fill="none" {{ $attributes->class('sf-hero-ornament sf-hero-pattern') }}>
    @switch($pattern)
        @case('waves')
            <path class="sf-hero-disc" d="M200 300C290 215 350 262 440 190S560 110 640 118V300Z" />
            <path class="sf-hero-disc" d="M360 300C430 240 480 268 540 222S610 190 640 192V300Z" />
            <path class="sf-hero-line" d="M150 300C250 185 330 238 425 160S550 78 640 86M100 300C210 155 310 214 410 130S540 46 640 54M50 300C170 125 290 190 395 100S530 14 640 22" />
            @break
        @case('court')
            <g transform="rotate(-14 420 150)">
                <rect class="sf-hero-disc" x="210" y="20" width="560" height="280" />
                <path class="sf-hero-line" d="M210 20H770V300H210ZM210 52H770V268H210ZM430 20V300M300 52V268M560 52V268M210 160H300M560 160H770" />
                <circle class="sf-hero-disc" cx="430" cy="160" r="52" />
                <circle class="sf-hero-line" cx="430" cy="160" r="52" />
            </g>
            @break
        @case('viewfinder')
            <path class="sf-hero-disc" d="M560 -20L190 330H470Z" />
            <path class="sf-hero-disc" d="M590 -20L330 330H640V-20Z" />
            <path class="sf-hero-line" d="M300 92V56H336M560 92V56H524M300 212V248H336M560 212V248H524" />
            <circle class="sf-hero-line" cx="430" cy="152" r="58" />
            <circle class="sf-hero-line" cx="430" cy="152" r="40" />
            <circle class="sf-hero-disc" cx="430" cy="152" r="22" />
            @break
        @case('sound')
            @foreach ([60, 110, 84, 150, 196, 132, 226, 170, 248, 188, 120, 210, 150, 96, 140, 72] as $index => $height)
                <rect class="sf-hero-disc" x="{{ 170 + $index * 28 }}" y="{{ 150 - $height / 2 }}" width="14" height="{{ $height }}" rx="7" />
            @endforeach
            <path class="sf-hero-line" d="M150 150H620" />
            @break
        @case('stripes')
            @foreach (range(0, 6) as $index)
                <path class="{{ $index % 2 ? 'sf-hero-line' : 'sf-hero-disc' }}" d="M{{ 230 + $index * 62 }} -20h30L{{ 150 + $index * 62 }} 320h-30Z" />
            @endforeach
            @break
        @case('plus')
            @foreach ([[250, 70, 16], [330, 150, 22], [250, 230, 14], [420, 64, 26], [430, 232, 30], [520, 146, 40], [610, 60, 30], [620, 240, 34]] as $index => [$x, $y, $size])
                @php($arm = round($size / 1.5, 2))
                <path class="{{ $index % 2 ? 'sf-hero-disc' : 'sf-hero-line' }}" d="M{{ round($x - $size / 3, 2) }} {{ $y - $size }}h{{ $arm }}v{{ $arm }}h{{ $arm }}v{{ $arm }}h-{{ $arm }}v{{ $arm }}h-{{ $arm }}v-{{ $arm }}h-{{ $arm }}v-{{ $arm }}h{{ $arm }}z" />
            @endforeach
            @break
        @case('road')
            <path class="sf-hero-disc" d="M150 320C300 300 330 180 440 150S600 90 660 -20V120C600 190 520 220 450 250S360 300 330 330Z" />
            <path class="sf-hero-line" d="M150 320C300 300 330 180 440 150S600 90 660 -20M330 330C360 300 380 280 450 250S600 190 660 120" />
            <path class="sf-hero-line" stroke-dasharray="26 18" d="M240 325C330 290 350 230 445 200S600 140 660 50" />
            @break
    @endswitch
</svg>
@endif
