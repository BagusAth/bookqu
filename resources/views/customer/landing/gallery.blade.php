{{-- Photos of the business. Signature: Arena slices, Etalase a washing line, Teduh a garden, Bingkai an exhibition wall. --}}
@php
    $wall = ['arena' => 'slices', 'etalase' => 'washing', 'teduh' => 'garden', 'bingkai' => 'exhibit'][$template];
    $pictures = $own ? array_slice($section['pictures'], 0, $template === 'bingkai' ? 7 : 5) : $section['pictures'];
@endphp
<div class="wrap">
    <h2 data-field="title">{{ $section['title'] }}</h2>
    @if ($section['layout'] === 'grid')
        <div class="grid" data-count="{{ count($pictures) }}">
            @foreach ($pictures as $picture)<x-customer.landing.picture :picture="$picture" />@endforeach
        </div>
    @endif
</div>
@if ($section['layout'] === 'slide')
    <div class="slide" data-scroll tabindex="0" role="region" aria-label="{{ $section['title'] }}">
        @foreach ($pictures as $picture)<x-customer.landing.picture :picture="$picture" />@endforeach
    </div>
@elseif ($own)
    <div class="{{ $wall }}" data-clip data-count="{{ count($pictures) }}">
        @foreach ($pictures as $picture)<x-customer.landing.picture :picture="$picture" />@endforeach
    </div>
@endif
