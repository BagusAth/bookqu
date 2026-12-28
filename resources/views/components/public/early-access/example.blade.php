{{--
    One booking seen from both sides: the customer's phone and the owner's schedule. It is complete from the start; the
    name, the picture and the price follow the form. Below 1024 px only a strip on top of the form is left of it.
--}}
@props(['strip' => false])

@php
    $picture = "x-bind:src=\"".e(Js::from(asset('images/layanan')))." + '/' + \$store.business.picture + '.svg'\"";
    $hours = ['16.00' => 'free', '17.00' => 'free', '18.00' => 'taken', '19.00' => 'chosen', '20.00' => 'free', '21.00' => 'taken'];
@endphp

@if ($strip)
    <div aria-hidden="true" x-data class="lp-early-strip">
        <img src="{{ asset('images/layanan/lapangan.svg') }}" {!! $picture !!} alt="" class="size-19 rounded-[14px] object-cover">
        <div class="min-w-0">
            <p class="flex items-baseline justify-between gap-3"><b class="truncate text-bq-section" x-text="$store.business.name">Lapangan Juara</b><span class="text-bq-small">Contoh</span></p>
            <p class="lp-early-hours mt-1.5">@foreach (array_slice($hours, 2, 3) as $hour => $state)<span data-state="{{ $state }}">{{ $hour }}</span>@endforeach</p>
        </div>
    </div>
@else
    <div aria-hidden="true" x-data class="lp-early-scene max-lg:hidden">
        <x-public.landing.phone class="lp-early-phone">
            <img src="{{ asset('images/layanan/lapangan.svg') }}" {!! $picture !!} alt="" class="h-28 w-full object-cover object-[50%_38%]">
            <div class="grid gap-2.5 px-4 py-3.5">
                <b class="truncate text-xl tracking-[-.02em]" x-text="$store.business.name">Lapangan Juara</b>
                <p class="lp-early-hours">@foreach ($hours as $hour => $state)<span data-state="{{ $state }}">{{ $hour }}</span>@endforeach</p>
                <p class="bq-num grid h-11.5 place-items-center rounded-bq-control bg-bq-primary text-bq-form font-bold text-white" x-text="`Bayar ${$store.business.rupiah($store.business.price)}`">Bayar Rp120.000</p>
            </div>
        </x-public.landing.phone>
        <div class="lp-early-schedule">
            <p class="flex items-baseline justify-between gap-3"><b class="text-base">Jadwal Anda</b><span class="text-bq-body font-semibold text-bq-text-muted">Hari ini</span></p>
            @foreach (['18.00' => 'Dimas', '19.00' => 'Rini', '20.00' => null, '21.00' => 'Oki'] as $hour => $customer)
                <div class="lp-early-row">
                    <span class="bq-num font-bq-display text-bq-section font-semibold text-bq-text-muted">{{ $hour }}</span>
                    @if ($customer === null)
                        <p class="lp-early-booking" data-empty>Kosong</p>
                    @else
                        <p @class(['lp-early-booking', 'lp-early-new' => $customer === 'Rini'])>
                            <span class="min-w-0"><span class="flex items-center gap-2"><b>{{ $customer }}</b>@if ($customer === 'Rini')<b class="rounded-lg bg-bq-accent px-2 py-0.5 text-bq-small text-bq-ink">Baru</b>@endif</span>
                                @if ($customer === 'Rini')<span class="block truncate text-bq-small" x-text="$store.business.service">Sewa lapangan</span>@endif</span>
                            <span class="font-semibold text-bq-data-text">Lunas</span>
                        </p>
                    @endif
                </div>
            @endforeach
        </div>
        <p class="lp-early-caption">Contoh tampilan</p>
    </div>
@endif
