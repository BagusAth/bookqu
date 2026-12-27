{{--
    Storefront hero: brand colour with the header pattern (`HeaderPattern`), or the business banner under a dark scrim. Logo, name,
    WhatsApp, one large title and the address. `overlap` leaves room for the search bar that sits half on it.
    The initials and the WhatsApp button are a layer of the cover itself, not white blocks, and the disc of the
    rings stays in the lower right corner, clear of both.
    Every value is prepared by the controller.
--}}
@props([
    'name',
    'title' => null,
    'description' => null,
    'logo' => null,
    'initials' => null,
    'banner' => null,
    'address' => null,
    'mapsUrl' => null,
    'waUrl' => null,
    'homeUrl' => null,
    'overlap' => false,
    'pattern' => 'rings',
])

@php
    $title ??= 'Reservasi di '.$name;
    $initials ??= mb_strtoupper(mb_substr($name, 0, 2));
@endphp

<header {{ $attributes->class('sf-hero no-print') }} @if ($banner) data-banner @endif>
    @if ($banner)
        <img src="{{ $banner }}" alt="" class="sf-hero-banner">
        <span class="sf-hero-scrim" aria-hidden="true"></span>
    @endif
    <x-customer.hero-ornament :pattern="$pattern" rings="-right-[140px] top-[10px] size-[328px] md:-right-[180px] md:top-0 md:size-[480px] lg:-right-[250px] lg:-top-[10px] lg:size-[620px]" />

    <div @class(['mx-auto max-w-[1240px] px-4 pt-3.5 md:px-8 md:pt-6 lg:px-14', $overlap ? 'pb-[46px] md:pb-[58px]' : 'pb-6 md:pb-9'])>
        <div class="flex items-center gap-3">
            <a href="{{ $homeUrl ?? '#' }}" class="flex min-w-0 grow items-center gap-3 rounded-sf-card-small" aria-label="Beranda {{ $name }}">
                @if ($logo)
                    <img src="{{ $logo }}" alt="" class="size-11 shrink-0 rounded-sf-card-small bg-sf-surface object-cover">
                @else
                    <span aria-hidden="true" class="grid size-11 shrink-0 place-items-center rounded-sf-card-small bg-sf-hero-faint text-base font-bold">{{ $initials }}</span>
                @endif
                <span class="hidden truncate text-base font-bold md:block" title="{{ $name }}">{{ $name }}</span>
                <span class="text-[13px] font-semibold text-sf-hero-soft md:hidden">Reservasi online</span>
            </a>
            @if ($waUrl)
                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Tanya lewat WhatsApp" class="sf-btn-on-primary sf-btn-icon shrink-0 md:w-auto md:px-4 md:text-sm">
                    <x-customer.icon name="whatsapp" :size="20" />
                    <span class="hidden md:inline">Tanya lewat WhatsApp</span>
                </a>
            @endif
        </div>

        <h1 class="mt-4 text-[26px] font-bold leading-8 tracking-[-0.4px] md:mt-7 md:max-w-[820px] md:text-[38px] md:leading-[46px] md:tracking-[-0.8px]">
            <span class="md:hidden">{{ $name }}</span><span class="hidden md:inline">{{ $title }}</span>
        </h1>
        @if (filled($description))
            <p class="mt-1.5 line-clamp-2 max-w-[640px] text-sm leading-[21px] text-sf-hero-soft md:text-base md:leading-6">{{ $description }}</p>
        @endif
        @if (filled($address))
            <p class="mt-2.5 flex flex-wrap items-center gap-x-3 text-sm">
                <span class="flex min-w-0 items-start gap-2"><x-customer.icon name="map-pin" :size="18" :stroke="2" class="mt-px" /><span class="min-w-0">{{ $address }}</span></span>
                @if ($mapsUrl)
                    <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center font-bold underline">Petunjuk arah</a>
                @endif
            </p>
        @endif
        {{ $slot }}
    </div>
</header>
