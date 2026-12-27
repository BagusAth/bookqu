{{-- One picture of the landing page (D-036): a photo of the business, or a drawing in its colours. `picture` comes from GetLandingPage. --}}
@props(['picture', 'tag' => 'div', 'eager' => false])

<{{ $tag }} {{ $attributes->class('pic') }} data-field="images">
    @if ($picture['url'])
        <img src="{{ $picture['url'] }}" alt="{{ $picture['alt'] }}" @if ($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async">
    @else
        {{ \App\Support\LandingArtwork::svg($picture['art']) }}
    @endif
</{{ $tag }}>
