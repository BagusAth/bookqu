{{-- The chosen service on phone: a card that sits half on the step header, with the service picture and a change link. --}}
@props(['name', 'meta' => null, 'image' => null, 'changeUrl' => null, 'changeLabel' => 'Ganti'])

<div {{ $attributes->class('sf-card flex items-center gap-3.5 p-3') }}>
    <x-customer.service-picture :src="$image" :name="$name" class="size-16 rounded-sf-card-small" />
    <span class="min-w-0 grow">
        <span class="line-clamp-2 text-base font-bold leading-[21px]" title="{{ $name }}">{{ $name }}</span>
        @if ($meta)
            <span class="mt-0.5 block text-sm text-sf-muted">{{ $meta }}</span>
        @endif
    </span>
    @if ($changeUrl)
        <a href="{{ $changeUrl }}" class="grid min-h-11 place-items-center px-2 text-sm font-bold text-sf-primary-text">{{ $changeLabel }}</a>
    @endif
</div>
