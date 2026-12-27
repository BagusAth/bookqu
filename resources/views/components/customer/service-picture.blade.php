{{--
    Service picture on customer pages: the owner's photo, or the illustration that fits the service name
    (App\Support\ServiceArtwork), so the customer sees the same picture as the owner. A drawing takes on the
    hue of the business colour (`sf-picture`); a photo keeps its own colours. Decorative.
--}}
@props(['src' => null, 'name' => null])

@php($isDrawing = ! $src || str_contains((string) $src, '/images/layanan/'))
<span @if ($isDrawing) data-drawing @endif {{ $attributes->class(['sf-picture shrink-0', 'size-16 rounded-sf-card-small' => ! $attributes->has('class')]) }}>
    <img src="{{ $src ?: \App\Support\ServiceArtwork::urlFor($name) }}" alt="" loading="lazy" decoding="async">
</span>
