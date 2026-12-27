{{-- Small drawings of the layouts, used by the layout choices in the sections tab. --}}
@php
    $box = fn (float $x, float $y, float $w, float $h, string $class = 'fill-bq-primary-bright') => new \Illuminate\Support\HtmlString("<rect x=\"$x\" y=\"$y\" width=\"$w\" height=\"$h\" rx=\"3\" class=\"$class\"/>");
    [$ink, $main, $white] = ['fill-bq-ink', 'fill-bq-primary', 'fill-bq-surface'];
@endphp
<svg class="hidden" aria-hidden="true">
    <symbol id="sketch-signature" viewBox="0 0 120 72">@foreach ([0, 1, 2] as $i)<path d="M16 {{ 7 + $i * 21 }}h22l-6 16H10z" class="fill-bq-primary-bright"/>{{ $box(46, 9 + $i * 21, 36, 5, $ink) }}{{ $box(46, 17 + $i * 21, 24, 3) }}{{ $box(92, 10 + $i * 21, 18, 5, $main) }}@endforeach</symbol>
    <symbol id="sketch-split" viewBox="0 0 120 72">{{ $box(10, 17, 42, 7, $ink) }}{{ $box(10, 28, 30, 7, $ink) }}{{ $box(10, 45, 22, 8, $main) }}{{ $box(62, 9, 28, 54) }}{{ $box(94, 20, 18, 43) }}</symbol>
    <symbol id="sketch-center" viewBox="0 0 120 72">{{ $box(28, 8, 64, 7, $ink) }}{{ $box(48, 21, 24, 7, $main) }}@foreach ([0, 1, 2, 3] as $i){{ $box(6 + $i * 28, 38, 24, 28) }}@endforeach</symbol>
    <symbol id="sketch-cards" viewBox="0 0 120 72">@foreach ([0, 1, 2] as $i){{ $box(9 + $i * 35, 9, 31, 54, $white) }}{{ $box(9 + $i * 35, 9, 31, 26) }}{{ $box(13 + $i * 35, 42, 20, 4, $ink) }}{{ $box(13 + $i * 35, 51, 13, 4, $main) }}@endforeach</symbol>
    <symbol id="sketch-list" viewBox="0 0 120 72">@foreach ([0, 1, 2, 3] as $i){{ $box(18, 6 + $i * 16, 11, 11) }}{{ $box(35, 9 + $i * 16, 34, 4, $ink) }}{{ $box(88, 9 + $i * 16, 16, 4, $main) }}@endforeach</symbol>
    <symbol id="sketch-left" viewBox="0 0 120 72">{{ $box(10, 10, 46, 52) }}{{ $box(66, 18, 40, 7, $ink) }}{{ $box(66, 33, 44, 3) }}{{ $box(66, 41, 44, 3) }}{{ $box(66, 49, 30, 3) }}</symbol>
    <symbol id="sketch-right" viewBox="0 0 120 72">{{ $box(64, 10, 46, 52) }}{{ $box(10, 18, 40, 7, $ink) }}{{ $box(10, 33, 44, 3) }}{{ $box(10, 41, 44, 3) }}{{ $box(10, 49, 30, 3) }}</symbol>
    <symbol id="sketch-statement" viewBox="0 0 120 72">{{ $box(14, 14, 92, 9, $ink) }}{{ $box(14, 31, 80, 9, $ink) }}{{ $box(14, 48, 52, 9, $ink) }}</symbol>
    <symbol id="sketch-row" viewBox="0 0 120 72">@foreach ([0, 1, 2] as $i)<circle cx="{{ 25 + $i * 35 }}" cy="25" r="11" class="fill-bq-primary-bright"/>{{ $box(14 + $i * 35, 44, 22, 4, $ink) }}{{ $box(16 + $i * 35, 53, 18, 3) }}@endforeach</symbol>
    <symbol id="sketch-grid" viewBox="0 0 120 72">{{ $box(10, 9, 48, 54) }}{{ $box(62, 9, 22, 25) }}{{ $box(88, 9, 22, 25) }}{{ $box(62, 38, 22, 25) }}{{ $box(88, 38, 22, 25) }}</symbol>
    <symbol id="sketch-slide" viewBox="0 0 120 72">{{ $box(10, 14, 44, 44) }}{{ $box(60, 14, 44, 44) }}{{ $box(110, 14, 30, 44) }}</symbol>
    <symbol id="sketch-table" viewBox="0 0 120 72">@foreach ([0, 1, 2, 3] as $i){{ $box(16, 11 + $i * 15, 28, 4, $ink) }}{{ $box(76, 11 + $i * 15, 28, 4, $main) }}{{ $box(16, 19 + $i * 15, 88, 1) }}@endforeach</symbol>
    <symbol id="sketch-wide" viewBox="0 0 120 72">{{ $box(0, 0, 120, 72) }}{{ $box(68, 12, 42, 48, $white) }}{{ $box(74, 20, 26, 5, $ink) }}{{ $box(74, 32, 30, 3) }}{{ $box(74, 46, 18, 6, $main) }}</symbol>
</svg>
