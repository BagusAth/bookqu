{{-- About. Signature: Arena title against text, Etalase an oval picture, Teduh quiet text, Bingkai one sentence with a picture in it. --}}
@if ($section['layout'] === 'picture' || ($own && $template === 'etalase'))
    <div @class(['wrap duo', 'oval' => $own])>
        <x-customer.landing.picture :picture="$section['picture']" />
        <div><h2 data-field="title">{{ $section['title'] }}</h2><p class="copy" data-field="text">{{ $section['text'] }}</p></div>
    </div>
@elseif ($section['layout'] === 'statement')
    <div class="wrap narrow statement">
        <h2 class="sr">{{ $section['title'] }}</h2>
        <p data-field="text">{{ $section['text'] }}</p>
    </div>
@elseif ($template === 'arena')
    <div class="wrap versus">
        <h2 data-field="title">{{ $section['title'] }}</h2>
        <div><p class="copy" data-field="text">{{ $section['text'] }}</p></div>
    </div>
@elseif ($template === 'teduh')
    <div class="wrap narrow quiet">
        <h2 data-field="title">{{ $section['title'] }}</h2>
        <p class="copy" data-field="text">{{ $section['text'] }}</p>
    </div>
@else
    @php
        $words = preg_split('/\s+/u', $section['text']) ?: [];
        $break = max(3, intdiv(min(count($words), 20), 3));
    @endphp
    <div class="wrap">
        <h2 class="sr">{{ $section['title'] }}</h2>
        <p @class(['sentence', 'long' => count($words) > 40]) data-field="text">{{ implode(' ', array_slice($words, 0, $break)) }} <x-customer.landing.picture tag="span" class="inset" :picture="$section['picture']" /> {{ implode(' ', array_slice($words, $break)) }}</p>
    </div>
@endif
