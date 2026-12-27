{{-- Closing: Arena the centre circle, Etalase the awning again, Teduh dusk, Bingkai a viewfinder. --}}
@if ($template === 'arena')
    <div class="circle" aria-hidden="true"></div>
    @include('customer.landing.closing-text')
@elseif ($template === 'etalase')
    <div class="awning" aria-hidden="true"></div>
    @include('customer.landing.closing-text')
@elseif ($template === 'teduh')
    <div class="sun dusk" aria-hidden="true"><i></i><i></i></div>
    @include('customer.landing.closing-text')
    <div class="hills" aria-hidden="true">{{ \App\Support\LandingArtwork::svg('teduh-dusk') }}</div>
@else
    <div class="wrap">
        <div class="focus-close">
            <x-customer.landing.picture class="left" :picture="$section['pictures'][0]" />
            @include('customer.landing.closing-text')
            <x-customer.landing.picture class="right" :picture="$section['pictures'][1]" />
        </div>
    </div>
@endif
