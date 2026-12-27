{{-- Address and contact. The map is a drawing, not the real streets; the directions button opens the real map. --}}
<div class="wrap place">
    @if ($section['picture'])
        <x-customer.landing.picture class="map" :picture="$section['picture']" />
    @else
        <div class="map" data-clip data-field="images" aria-hidden="true">{{ \App\Support\LandingArtwork::svg('map') }}</div>
    @endif
    <div class="place-text">
        <h2 data-field="title">{{ $section['title'] }}</h2>
        @if ($landing['address'] !== '')<p class="copy">{{ $landing['address'] }}</p>@endif
        @if ($landing['phone'] !== '')<p class="copy">WhatsApp {{ $landing['phone'] }}</p>@endif
        <p class="place-actions">
            @if ($landing['whatsappUrl'])<a class="btn" href="{{ $landing['whatsappUrl'] }}" target="_blank" rel="noopener">Kirim WhatsApp</a>@endif
            @if ($landing['mapsUrl'])<a class="btn btn-outline" href="{{ $landing['mapsUrl'] }}" target="_blank" rel="noopener">Petunjuk arah</a>@endif
        </p>
    </div>
</div>
