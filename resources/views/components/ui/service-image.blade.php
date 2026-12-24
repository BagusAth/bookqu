{{--
    Service picture: the uploaded photo, or the illustration that fits the service name (App\Support\ServiceArtwork).
    The same picture appears wherever the service is named. Decorative: the name is always next to it.
    Pass `src` (service->picture_url or a prepared url) or only `name`. Size and shape come from classes.
--}}
@props(['src' => null, 'name' => null])

<img src="{{ $src ?: \App\Support\ServiceArtwork::urlFor($name) }}" alt="" loading="lazy" decoding="async"
    {{ $attributes->class(['shrink-0 bg-bq-primary-light object-cover object-[50%_32%]', 'size-11 rounded-bq-control' => ! $attributes->has('class')]) }}>
