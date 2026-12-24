{{-- Newest reviews from finished bookings; the owner cannot pick them. --}}
@php
    $items = $section['layout'] === 'single' ? array_slice($section['items'], 0, 1) : $section['items'];
@endphp
<div @class(['wrap', 'u-'.$template => $own, 'narrow quote-one' => $section['layout'] === 'single'])>
    <div class="head">
        <h2 data-field="title">{{ $section['title'] }}</h2>
        <p class="average"><b>{{ $section['average'] }}</b><span>dari {{ $section['count'] }} ulasan</span></p>
    </div>
    <div @class(['quotes' => $own, 'quote-cards' => $section['layout'] === 'cards']) data-count="{{ count($items) }}">
        @foreach ($items as $review)
            <blockquote>
                <p>{{ $review['comment'] }}</p>
                <footer><x-customer.landing.stars :rating="$review['rating']" /><cite>{{ $review['name'] }}</cite></footer>
            </blockquote>
        @endforeach
    </div>
</div>
