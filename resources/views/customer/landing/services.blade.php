{{-- Services with live prices. Signature: Arena lanes, Etalase shelves, Teduh arches, Bingkai a roll of film. --}}
@php
    $layout = $own ? $template : $section['layout'];
@endphp
@if ($landing['canPick'])
    <form id="pilih-layanan" method="post" action="{{ $landing['pickUrl'] }}" hidden>@csrf</form>
@endif
<div @class(['wrap', 'narrow' => $layout === 'list'])>
    <div class="head">
        <h2 data-field="title">{{ $section['title'] }}</h2>
        <a class="more" href="{{ $storefrontUrl }}">Lihat semua di halaman booking</a>
    </div>
    @if ($layout === 'cards')
        <ul class="cards">
            @foreach ($section['items'] as $service)
                <li class="card">
                    <x-customer.landing.picture :picture="$service['picture']" />
                    <div><x-customer.landing.service-name :$service :$landing :$storefrontUrl /><p>{{ $service['text'] }}</p><x-customer.landing.price :service="$service" /></div>
                </li>
            @endforeach
        </ul>
    @elseif ($layout === 'list')
        <ul class="list">
            @foreach ($section['items'] as $service)
                <li>
                    <x-customer.landing.picture :picture="$service['picture']" />
                    <div><x-customer.landing.service-name :$service :$landing :$storefrontUrl /><p>{{ $service['text'] }}</p></div>
                    <x-customer.landing.price :service="$service" />
                </li>
            @endforeach
        </ul>
    @elseif ($layout === 'arena')
        <ul class="lanes">
            @foreach ($section['items'] as $service)
                <li class="lane">
                    <x-customer.landing.picture :picture="$service['picture']" />
                    <div class="lane-text"><x-customer.landing.service-name :$service :$landing :$storefrontUrl /><p>{{ $service['text'] }}</p></div>
                    <x-customer.landing.price :service="$service" />
                </li>
            @endforeach
        </ul>
    @elseif ($layout === 'etalase')
        <ul class="shelf">
            @foreach ($section['items'] as $service)
                <li>
                    <x-customer.landing.picture :picture="$service['picture']" />
                    <div class="price-tag"><b>@if ($service['priceVaries'])<small>mulai</small> @endif{{ $service['price'] }}</b><span>{{ $service['duration'] }}</span></div>
                    <div class="shelf-text"><x-customer.landing.service-name :$service :$landing :$storefrontUrl /><p>{{ $service['text'] }}</p></div>
                </li>
            @endforeach
        </ul>
    @elseif ($layout === 'teduh')
        <ul class="arches">
            @foreach ($section['items'] as $service)
                <li>
                    <x-customer.landing.picture :picture="$service['picture']" />
                    <x-customer.landing.service-name :$service :$landing :$storefrontUrl /><p>{{ $service['text'] }}</p><x-customer.landing.price :service="$service" />
                </li>
            @endforeach
        </ul>
    @endif
</div>
@if ($layout === 'bingkai')
    <div class="reel" data-scroll tabindex="0" role="region" aria-label="{{ $section['title'] }}">
        <ul class="film">
            @foreach ($section['items'] as $service)
                <li>
                    <div class="frame"><x-customer.landing.picture :picture="$service['picture']" /></div>
                    <x-customer.landing.service-name :$service :$landing :$storefrontUrl /><p>{{ $service['text'] }}</p><x-customer.landing.price :service="$service" />
                </li>
            @endforeach
        </ul>
    </div>
@endif
