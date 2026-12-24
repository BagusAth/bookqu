{{-- Opening. Signature: Arena a court with a large object, Etalase a shop front, Teduh a sunrise, Bingkai a wall of pictures. --}}
@php
    $today = $landing['hours']['today'];
    $kind = $landing['kind'];
    $pictures = $section['pictures'];
@endphp
@if ($section['layout'] === 'split')
    <div class="wrap split">
        @include('customer.landing.hero-text')
        <div class="split-pics">
            <x-customer.landing.picture :picture="$pictures[0]" eager />
            <x-customer.landing.picture :picture="$pictures[1]" eager />
        </div>
    </div>
@elseif ($section['layout'] === 'center')
    <div class="wrap center">@include('customer.landing.hero-text')</div>
    <div class="center-pics" data-clip>
        @foreach ($pictures as $picture)<x-customer.landing.picture :picture="$picture" eager />@endforeach
    </div>
@elseif ($template === 'arena')
    <div class="backdrop" data-clip aria-hidden="true">{{ \App\Support\LandingArtwork::svg($kind === 'hair' ? 'arena-backdrop-stripes' : 'arena-backdrop-court') }}</div>
    <div class="wrap">
        <div class="object" data-field="images">
            @if ($pictures[0]['url'] && $section['images'] !== [])
                <img class="object-photo" src="{{ $pictures[0]['url'] }}" alt="{{ $pictures[0]['alt'] }}" fetchpriority="high">
            @else
                {{ \App\Support\LandingArtwork::svg('arena-object-'.$kind) }}
            @endif
        </div>
        @include('customer.landing.hero-text')
    </div>
    @if ($today || $landing['servicesCount'] > 0)
        <dl class="board wrap">
            @if ($today)<div><dt>Hari ini</dt><dd>{{ $today['label'] }}</dd></div>@endif
            @if ($landing['servicesCount'] > 0)
                <div><dt>Pilihan</dt><dd>{{ $landing['servicesCount'] }} layanan</dd></div>
                <div><dt>Mulai dari</dt><dd>{{ $landing['startingPrice'] }}</dd></div>
            @endif
        </dl>
    @endif
@elseif ($template === 'etalase')
    <div class="sky" data-clip aria-hidden="true"><i class="cloud a"></i><i class="cloud b"></i></div>
    <div class="shop">
        <div class="shop-name"><span>{{ $tenant->namabisnis }}</span></div>
        <div class="awning" aria-hidden="true"></div>
        <div class="front">
            <div class="window">
                @include('customer.landing.hero-text')
                @if ($section['images'] !== [])
                    <div class="display display-photos">
                        @foreach (array_slice($pictures, 0, 3) as $picture)<x-customer.landing.picture :picture="$picture" eager />@endforeach
                    </div>
                @else
                    <div class="display" data-field="images">{{ \App\Support\LandingArtwork::svg('etalase-window-'.$kind) }}</div>
                @endif
            </div>
            <div class="door" aria-hidden="true">
                <div class="glass">
                    @if ($today)<div class="sign"><b>{{ $today['open'] ? 'Buka' : 'Tutup' }}</b><span>{{ $today['open'] ? $today['from'].'–'.$today['until'] : 'hari ini' }}</span></div>@endif
                </div>
                <i></i>
            </div>
        </div>
    </div>
    <div class="pavement" aria-hidden="true"></div>
@elseif ($template === 'teduh')
    <div class="sun" aria-hidden="true"><i></i><i></i><i></i></div>
    <div class="wrap center">@include('customer.landing.hero-text')</div>
    @if ($section['images'] !== [])
        <div class="arch-photos">
            @foreach (array_slice($pictures, 0, 3) as $picture)<x-customer.landing.picture :picture="$picture" eager />@endforeach
        </div>
    @endif
    <div class="hills" data-field="images" aria-hidden="true">{{ \App\Support\LandingArtwork::svg('teduh-hills-'.$kind) }}</div>
@else
    <div class="wrap wall">
        @include('customer.landing.hero-text')
        @foreach ($pictures as $picture)
            <figure class="fr f{{ $loop->index }}"><x-customer.landing.picture :picture="$picture" eager /></figure>
        @endforeach
        <div class="focus" aria-hidden="true"></div>
    </div>
@endif
