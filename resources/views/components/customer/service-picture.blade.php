{{--
    Service picture on customer pages: the owner's photo, or the illustration that fits the service name
    (App\Support\ServiceArtwork), so the customer sees the same picture as the owner. Decorative.
--}}
@props(['src' => null, 'name' => null])

<img src="{{ $src ?: \App\Support\ServiceArtwork::urlFor($name) }}" alt="" loading="lazy" decoding="async"
    {{ $attributes->class(['shrink-0 bg-sf-tint-strong object-cover', 'size-16 rounded-sf-card-small' => ! $attributes->has('class')]) }}>
