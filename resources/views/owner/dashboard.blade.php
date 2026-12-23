@extends('layouts.owner-layout')

@section('title', 'Beranda')

{{--
    Beranda (BQ-136, owner-portal.md §8.1), Variation 4: the heading says how the day stands, "Perlu Anda",
    the board of today (one row per service), then money, tomorrow and the booking link. A phone gets the
    running session and a list in place of the board. The new owner guide replaces the day until it is done.
    Data from App\Actions\Dashboard\GetBeranda; the live parts refresh while the page is visible and render
    as text only. No charts (AC-BRD-07).
--}}

@php
    $todayLabel = now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y');
@endphp

@section('content')
<div class="mx-auto grid max-w-7xl grid-cols-[minmax(0,1fr)] gap-5"
    @unless ($guide) x-data="ownerBeranda(@js($live), @js(route('owner.dashboard.polling')), @js(route('owner.calendar')), @js($link['url'] ?? ''))" @endunless>
    @if ($guide)
        @php $left = 4 - $guide['done']; @endphp
        <x-owner.page-header lift :title="['Semua langkah selesai', 'Satu langkah lagi, lalu pelanggan bisa memesan', 'Dua langkah lagi, lalu pelanggan bisa memesan', 'Tiga langkah lagi, lalu pelanggan bisa memesan', 'Empat langkah, lalu pelanggan bisa memesan'][$left]" :purpose="'Selesai '.$guide['done'].' dari 4.'" />
    @else
        {{-- On phone only a card may overlap the band; "Perlu Anda" starts with a heading. --}}
        <x-owner.page-header :lift="$profileIncomplete || (bool) $banner" :purpose="$counter ? null : $todayLabel"
            x-bind:class="{ 'bq-page-header-lift': {{ $profileIncomplete || $banner ? 'true' : 'false' }} || current || live.actions.length === 0 }">
            @if ($counter)
                <x-slot:title>{{ $counter['greeting'] }}, {{ $counter['name'] }}<span class="mt-1 block font-owner text-bq-body font-normal tracking-normal opacity-80" x-text="headline + '.' + (upcoming.length ? ' Berikutnya ' + upcoming[0].customer + ', ' + dotted(upcoming[0].start) + '.' : '')"></span></x-slot:title>
            @else
                <x-slot:title><span x-text="headline">{{ $live['today'] === [] ? 'Belum ada booking hari ini' : 'Beranda' }}</span></x-slot:title>
            @endif
        </x-owner.page-header>
    @endif

    @if ($profileIncomplete)
        <x-owner.profile-form />
    @endif

    @if (($banner['kind'] ?? null) === 'booking-quota-full')
        <section role="alert" data-beranda-banner="{{ $banner['kind'] }}" class="bq-ringed bq-ringed-warning flex flex-wrap items-center gap-x-8 gap-y-3 rounded-bq-panel bg-bq-accent-bg p-5 sm:px-6">
            <p class="bq-num font-bq-display font-bold text-bq-ink"><span class="text-[56px] leading-14">{{ $banner['used'] }}</span> <span class="text-bq-figure text-bq-warning-copy">dari {{ $banner['max'] }}</span></p>
            <div class="min-w-0 flex-1 basis-64">
                <h2 class="text-bq-section text-bq-ink">Booking online bulan ini habis</h2>
                <p class="text-bq-warning-copy">{{ $banner['message'] }}</p>
                @if ($banner['note'])<p class="text-bq-warning-copy">{{ $banner['note'] }}</p>@endif
            </div>
            @if ($banner['action'])<x-ui.button variant="primary" :href="$banner['action']['url']">{{ $banner['action']['label'] }}</x-ui.button>@endif
        </section>
    @elseif ($banner)
        <x-ui.banner :title="$banner['message']" :description="$banner['note']" :tone="$banner['tone']"
            :data-beranda-banner="$banner['kind']">
            @if ($banner['action'])
                <x-slot:action>
                    <x-ui.button variant="primary" :href="$banner['action']['url']">{{ $banner['action']['label'] }}</x-ui.button>
                </x-slot:action>
            @endif
        </x-ui.banner>
    @endif

    @if ($guide)
        {{-- New owner guide (AC-BRD-05), shown instead of the day --}}
        @php $nextStep = collect($guide['steps'])->search(fn ($step) => ! $step['done']); @endphp
        <section data-owner-guide aria-label="Panduan memulai" class="bq-ringed grid gap-6 rounded-bq-panel bg-bq-primary-light p-3 sm:p-6 lg:grid-cols-[minmax(0,1fr)_18rem] lg:items-center">
            <ol class="grid gap-2.5">
                @foreach ($guide['steps'] as $index => $step)
                    <li @class([
                        'flex flex-wrap items-center gap-x-3.5 gap-y-3 rounded-bq-panel p-3.5 sm:p-4',
                        'bg-bq-surface shadow-bq-card' => $index === $nextStep,
                        'bg-bq-surface/55' => ! $step['done'] && $index !== $nextStep,
                    ])>
                        <span @class([
                            'grid size-11 shrink-0 place-items-center rounded-bq-control font-bq-display text-bq-section font-bold',
                            'bg-bq-success-bg text-bq-success' => $step['done'],
                            'bg-bq-accent text-bq-ink' => $index === $nextStep,
                            'bg-bq-primary-border text-bq-ink' => ! $step['done'] && $index !== $nextStep,
                        ]) aria-hidden="true">@if ($step['done'])<x-owner.icon name="check" />@else{{ $index + 1 }}@endif</span>
                        <div class="min-w-0 flex-1 basis-48">
                            <p class="font-bold text-bq-ink">{{ $step['label'] }}<span @class(['sr-only' => ! $step['done']])>{{ $step['done'] ? ', selesai' : ' (belum)' }}</span></p>
                            <p class="text-bq-text-muted">{{ $step['hint'] }}</p>
                        </div>
                        @unless ($step['done'])
                            @if ($step['event'])
                                <x-ui.button :variant="$index === $nextStep ? 'primary' : 'secondary'" x-data x-on:click="$dispatch({{ \Illuminate\Support\Js::from($step['event']) }})">Mulai</x-ui.button>
                            @elseif ($step['url'])
                                <x-ui.button :href="$step['url']" :variant="$index === $nextStep ? 'primary' : 'secondary'">Mulai</x-ui.button>
                            @endif
                        @endunless
                    </li>
                @endforeach
            </ol>
            <figure class="hidden overflow-hidden rounded-bq-panel bg-bq-surface shadow-bq-card lg:block">
                <x-ui.service-image :src="$guidePicture" class="h-42 w-full" />
                <figcaption class="p-4">
                    <p class="font-bold text-bq-ink">Gambar layanan sudah disiapkan</p>
                    <p class="text-bq-text-muted">Pelanggan langsung melihat gambar. Ganti dengan foto Anda kapan saja.</p>
                </figcaption>
            </figure>
        </section>
        <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
    @else
        {{-- Phone: the running session, or the next one --}}
        <template x-if="current">
            <button type="button" x-on:click="open(current, $el)" class="bq-panel grid gap-3 p-3.5 text-left md:hidden">
                <span class="flex items-center gap-3">
                    <img x-bind:src="current.picture" alt="" class="size-12 rounded-bq-control bg-bq-primary-light object-cover">
                    <span class="min-w-0 flex-1">
                        <span class="block font-bold break-words text-bq-ink" x-text="current.customer"></span>
                        <span class="block text-bq-small text-bq-text-muted" x-text="current.service + ', sampai ' + dotted(current.end)"></span>
                    </span>
                    <span class="shrink-0 rounded-[9px] bg-bq-accent px-2.5 py-1 text-bq-small font-bold text-bq-ink">Sekarang</span>
                </span>
                <span class="block h-1.5 overflow-hidden rounded-full bg-bq-accent-bg" aria-hidden="true"><span class="block h-full rounded-full bg-bq-accent" x-bind:style="'width:' + progress(current) + '%'"></span></span>
                <span class="flex justify-between gap-3 text-bq-small text-bq-text-muted">
                    <span x-text="upcoming.length ? 'Berikutnya ' + upcoming[0].customer + ', ' + dotted(upcoming[0].start) : 'Sesi terakhir hari ini'"></span>
                    <span class="shrink-0" x-text="minutesLeft(current) + ' menit lagi'"></span>
                </span>
            </button>
        </template>

        @if ($counter)
            {{-- The counter: who is inside now, or who comes next --}}
            <template x-if="current || upcoming[0]">
                <section x-data="{ get row() { return current || upcoming[0]; } }" aria-label="Sesi sekarang" class="grid overflow-hidden rounded-bq-panel bg-bq-primary-light max-md:hidden md:grid-cols-[minmax(0,1fr)_minmax(0,21rem)]">
                    <div class="grid content-center justify-items-start gap-2 p-6 lg:p-8">
                        <span class="bq-num rounded-[9px] px-2.5 py-1 text-bq-small font-bold" x-bind:class="row.in_progress ? 'bg-bq-accent text-bq-ink' : 'bg-bq-surface text-bq-primary'" x-text="row.in_progress ? 'Berlangsung sampai ' + dotted(row.end) : 'Berikutnya pukul ' + dotted(row.start)"></span>
                        <h2 class="font-bq-heading text-2xl font-bold break-words text-bq-ink" x-text="row.customer"></h2>
                        <p class="text-bq-text-muted" x-text="[row.service, row.staff ? 'dengan ' + row.staff : ''].filter(Boolean).join(', ')"></p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <template x-if="row.complete_url">
                                <form id="counter-complete" method="POST" x-bind:action="row.complete_url">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="completed">
                                    <x-ui.button variant="primary" icon="check" x-on:click="$dispatch('open-confirm', { title: 'Tandai sesi ini selesai?', message: row.customer + ', ' + row.service + '. Pakai ini bila pelanggan sudah selesai dilayani.', formId: 'counter-complete', tone: 'primary', confirmText: 'Tandai selesai', trigger: $el })">Tandai selesai</x-ui.button>
                                </form>
                            </template>
                            <x-ui.button x-on:click="open(row, $el)">Buka booking</x-ui.button>
                            @if ($canWalkIn = collect($quickActions)->firstWhere('key', 'walkin'))<x-ui.button icon="plus" :href="$canWalkIn['url']">Catat booking</x-ui.button>@endif
                        </div>
                    </div>
                    <img x-bind:src="row.picture" alt="" class="h-full max-h-64 w-full object-cover">
                </section>
            </template>
        @endif

        {{-- Perlu Anda (AC-BRD-04) --}}
        <section aria-labelledby="actions-title" x-show="live.actions.length > 0" class="max-md:[&:first-of-type]:mt-0">
            <h2 id="actions-title" class="mb-2.5 flex items-center gap-2.5 text-bq-section text-bq-ink">Perlu Anda <span class="bq-count" x-text="live.actions.length"></span></h2>
            <ul class="grid gap-3 max-md:gap-0 max-md:overflow-hidden max-md:rounded-bq-panel max-md:bg-bq-surface max-md:shadow-bq-card md:grid-cols-[repeat(auto-fit,minmax(15rem,1fr))]">
                <template x-for="item in live.actions" x-bind:key="item.key">
                    <li class="flex gap-3 p-4 max-md:items-center max-md:border-b max-md:border-bq-border max-md:p-3 max-md:last:border-0 md:rounded-bq-panel md:bg-bq-surface md:shadow-bq-card"
                        x-bind:class="live.actions.length > 1 ? 'md:flex-col' : 'md:items-center'">
                        <span class="flex min-w-0 flex-1 gap-3 max-md:items-center">
                            <span class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-accent-bg text-bq-warning">
                                @foreach (['wallet', 'check', 'star', 'x'] as $icon)
                                    <template x-if="item.icon === '{{ $icon }}'"><x-owner.icon :name="$icon" /></template>
                                @endforeach
                            </span>
                            <span class="min-w-0">
                                <span class="block font-bold text-bq-ink" x-text="item.title"></span>
                                <span class="block text-bq-text-muted max-md:hidden" x-text="item.detail"></span>
                            </span>
                        </span>
                        <a x-bind:href="item.url" x-bind:aria-label="item.verb + ', ' + item.label" class="bq-btn bg-bq-primary-light text-bq-primary hover:bg-bq-selected-border" x-bind:class="{ 'md:w-full': live.actions.length > 1 }" x-text="item.verb"></a>
                    </li>
                </template>
            </ul>
        </section>
        <div x-show="live.actions.length === 0 && live.today.length > 0" x-cloak class="bq-ringed bq-ringed-success flex items-center gap-4 rounded-bq-panel bg-bq-success-bg p-4 sm:px-5">
            <span class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-success text-white"><x-owner.icon name="check" /></span>
            <div>
                <p class="font-bold text-bq-ink">Semua beres</p>
                <p class="text-bq-text-muted">Tidak ada yang perlu ditindak saat ini.</p>
            </div>
        </div>

        {{-- Empty day: what is still open today --}}
        <section x-show="live.today.length === 0" x-cloak aria-label="Hari ini" class="grid overflow-hidden rounded-bq-panel bg-bq-primary-light md:grid-cols-2">
            <div class="grid content-center justify-items-start gap-3 p-5 sm:p-8">
                <template x-if="freeSlots.length > 0">
                    <div>
                        <p class="bq-num font-bq-display text-[44px] leading-12 font-bold text-bq-ink" x-text="freeSlots.length + ' jam'"></p>
                        <p class="max-w-sm text-bq-form text-bq-ink">masih kosong hari ini, yang terdekat pukul <span class="bq-num font-bold" x-text="dotted(freeSlots[0].start)"></span>. Bagikan link booking ke pelanggan lama Anda.</p>
                    </div>
                </template>
                <template x-if="freeSlots.length === 0">
                    <div>
                        <p class="text-bq-title text-bq-ink">Hari ini tidak ada jam yang bisa dipesan</p>
                        <p class="max-w-sm text-bq-form text-bq-text-muted">Buka slot di Jam Buka &amp; Harga supaya pelanggan bisa memesan.</p>
                    </div>
                </template>
                <p x-show="live.next" class="text-bq-text-muted">Booking berikutnya: <span class="font-semibold text-bq-ink" x-text="live.next ? live.next.date + ', ' + live.next.time + ', ' + live.next.customer : ''"></span></p>
                <div class="mt-1 flex flex-wrap gap-2">
                    @if ($link)
                        <a x-show="freeSlots.length > 0" x-bind:href="shareFree(freeSlots)" target="_blank" rel="noopener" class="bq-btn bq-btn-primary"><x-owner.icon name="whatsapp" class="size-4.5" />Bagikan jam kosong</a>
                        <a x-show="freeSlots.length === 0" href="{{ 'https://wa.me/?text='.rawurlencode($link['share_text']) }}" target="_blank" rel="noopener" class="bq-btn bq-btn-primary"><x-owner.icon name="whatsapp" class="size-4.5" />Bagikan link booking</a>
                    @endif
                    @if ($promoAction = collect($quickActions)->firstWhere('key', 'promo'))
                        <x-ui.button x-show="freeSlots.length > 0" :href="$promoAction['url']">Buat promo hari ini</x-ui.button>
                    @endif
                    <x-ui.button :href="route('owner.calendar')">Buka kalender</x-ui.button>
                </div>
            </div>
            <x-ui.service-image :src="$guidePicture" class="h-44 w-full md:h-full md:max-h-72" />
        </section>

        {{-- Empty day: how the next days stand --}}
        <section x-show="live.today.length === 0 && live.ahead.length > 0" x-cloak aria-labelledby="ahead-title" class="bq-panel p-5">
            <div class="flex items-center justify-between gap-3">
                <h2 id="ahead-title" class="text-bq-section text-bq-ink">Yang akan datang</h2>
                <a href="{{ route('owner.calendar', ['view' => 'week']) }}" class="bq-link inline-flex min-h-11 items-center">Buka kalender</a>
            </div>
            <ul class="-mx-2">
                <template x-for="day in live.ahead" x-bind:key="day.url">
                    <li class="border-t border-bq-border first:border-0"><a x-bind:href="day.url" class="flex min-h-13 items-center gap-4 rounded-bq-control px-2 py-2.5 hover:bg-bq-background">
                        <span class="w-32 shrink-0"><span class="block font-bold text-bq-ink" x-text="day.label"></span><span class="block text-bq-small text-bq-text-muted" x-text="day.bookings + ' booking'"></span></span>
                        <span class="block h-1.5 min-w-0 flex-1 overflow-hidden rounded-full bg-bq-primary-light" aria-hidden="true"><span class="block h-full rounded-full bg-bq-primary" x-bind:style="'width:' + day.occupancy + '%'"></span></span>
                        <span class="bq-num shrink-0 text-right font-bold text-bq-ink" x-bind:class="{ 'font-normal text-bq-text-muted': day.note }" x-text="day.note || day.occupancy + '%'"></span>
                    </a></li>
                </template>
            </ul>
        </section>

        @if ($counter)
            <section x-show="later.length > 0" aria-labelledby="later-title" class="bq-rows max-md:hidden">
                <h2 id="later-title" class="px-5 pt-4 pb-3 text-bq-section text-bq-ink">Berikutnya hari ini</h2>
                <ul>
                    <template x-for="row in later" x-bind:key="row.id">
                        <li class="flex items-center gap-4 border-t border-bq-border px-5 py-3">
                            <span class="bq-num w-16 shrink-0 font-bq-display text-bq-figure-medium font-bold text-bq-ink" x-text="dotted(row.start)"></span>
                            <img x-bind:src="row.picture" alt="" class="size-12 shrink-0 rounded-bq-control bg-bq-primary-light object-cover">
                            <span class="min-w-0 flex-1"><b class="block truncate text-bq-ink" x-text="row.customer" x-bind:title="row.customer"></b><span class="block truncate text-bq-small text-bq-text-muted" x-text="[row.service, row.staff].filter(Boolean).join(', ')"></span></span>
                            <span class="inline-flex shrink-0 items-center gap-2 text-bq-small font-semibold"><span aria-hidden="true" class="size-2 rounded-full" x-bind:class="dotClass(row)"></span><span x-text="stateLabel(row)"></span></span>
                            <button type="button" class="bq-btn bq-btn-secondary" x-on:click="open(row, $el)" x-bind:aria-label="'Buka booking ' + row.customer">Buka</button>
                        </li>
                    </template>
                </ul>
            </section>
        @endif

        {{-- The board of today: one row per service, time from left to right --}}
        @unless ($counter)
        <section x-show="live.today.length > 0 && live.board.services.length > 0" aria-labelledby="board-title" class="bq-ringed rounded-bq-panel bg-bq-primary-light p-5 max-md:hidden">
            <div class="flex items-center justify-between gap-3">
                <h2 id="board-title" class="text-bq-section text-bq-ink">Papan hari ini</h2>
                <a href="{{ route('owner.calendar') }}" class="bq-link py-2">Buka kalender</a>
            </div>
            <div class="relative mt-1 grid grid-cols-[var(--bq-board-label)_minmax(0,1fr)] gap-x-3 [--bq-board-label:9.5rem] @4xl/page:[--bq-board-label:13rem]">
                <div></div>
                <div class="relative h-6 text-bq-small text-bq-text-muted" aria-hidden="true">
                    <template x-for="hour in hours" x-bind:key="hour"><span class="bq-num absolute" x-bind:class="{ '-translate-x-1/2': hour > live.board.from }" x-bind:style="'left:' + at(hour) + '%'" x-text="clock(hour)"></span></template>
                </div>
                <template x-for="service in boardRows" x-bind:key="service.id">
                    <div class="contents">
                        <div class="flex min-w-0 items-center gap-2.5 py-1">
                            <img x-bind:src="service.picture" alt="" class="size-9 shrink-0 rounded-[10px] object-cover">
                            <span class="line-clamp-2 min-w-0 text-bq-small font-semibold text-bq-ink" x-text="service.name" x-bind:title="service.name"></span>
                        </div>
                        <div class="relative my-1 rounded-bq-control bg-bq-surface" x-bind:style="'min-height:' + (service.lanes * 38 + 6) + 'px'">
                            <template x-if="service.bars.length === 0 && service.free.length > 0">
                                <div class="flex h-11 items-center justify-between gap-3 pr-1.5 pl-3 text-bq-small">
                                    <span class="truncate text-bq-text-muted" x-text="service.free.length + ' jam masih kosong'"></span>
                                    <span class="flex shrink-0 gap-1.5">
                                        <a x-bind:href="service.free[0].url" x-bind:aria-label="'Catat booking ' + service.name" class="bq-board-link">Catat</a>
                                        @if ($link)<a x-bind:href="shareFree(service.free, service.name)" x-bind:aria-label="'Bagikan jam kosong ' + service.name + ' lewat WhatsApp'" target="_blank" rel="noopener" class="bq-board-link bg-bq-primary-light">Bagikan jam kosong</a>@endif
                                    </span>
                                </div>
                            </template>
                            <template x-for="slot in (service.bars.length ? service.free : [])" x-bind:key="'slot-' + slot.id">
                                <a x-bind:href="slot.url" tabindex="-1" x-bind:title="'Catat booking pukul ' + dotted(slot.start)" x-bind:aria-label="'Catat booking ' + service.name + ' pukul ' + dotted(slot.start)"
                                    class="group absolute top-[3px] bottom-[3px] grid place-items-center rounded-[10px] text-bq-primary/45 hover:bg-bq-primary-light hover:text-bq-primary" x-bind:style="span(slot, 0, 1)"><x-owner.icon name="plus" class="size-4" /></a>
                            </template>
                            <template x-for="bar in service.bars" x-bind:key="bar.id">
                                <button type="button" x-on:click="open(bar, $el)" x-bind:style="span(bar, bar.lane, service.lanes)"
                                    x-bind:title="bar.names + ', ' + bar.time + ', ' + stateLabel(bar)" x-bind:aria-label="bar.names + ', ' + service.name + ', ' + bar.time + ', ' + stateLabel(bar)"
                                    class="absolute cursor-pointer truncate rounded-[10px] px-2 text-bq-small font-bold" x-bind:class="barClass(bar)" x-text="bar.short"></button>
                            </template>
                            <p x-show="service.bars.length === 0 && service.free.length === 0" class="grid h-full items-center px-3 text-bq-small text-bq-text-muted" style="min-height: 44px">Tidak ada booking</p>
                        </div>
                    </div>
                </template>
                <div x-show="nowMinutes >= live.board.from && nowMinutes <= live.board.to" class="pointer-events-none absolute inset-y-0 right-0 left-[calc(var(--bq-board-label)+0.75rem)]" aria-hidden="true">
                    <span class="absolute top-6 bottom-0 w-0.5 rounded-full bg-bq-accent" x-bind:style="'left:' + at(nowMinutes) + '%'"></span>
                </div>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-bq-small text-bq-ink">
                <span class="bq-num rounded-[9px] bg-bq-accent px-2.5 py-1 font-bold" x-text="clock(nowMinutes) + ' sekarang'"></span>
                @foreach (['Sedang berlangsung' => 'bg-bq-accent', 'Selesai' => 'bg-bq-success', 'Terkonfirmasi' => 'bg-bq-primary', 'Menunggu bayar' => 'bg-bq-warning-dot'] as $label => $dot)
                    <span class="inline-flex items-center gap-2"><span aria-hidden="true" class="size-2 rounded-full {{ $dot }}"></span>{{ $label }}</span>
                @endforeach
                <span x-show="live.empty_slots.length" class="inline-flex items-center gap-1.5 text-bq-text-muted"><x-owner.icon name="plus" class="size-3.5" />Jam kosong, klik untuk catat booking</span>
                <a x-show="live.board.hidden > 0" href="{{ route('owner.calendar') }}" class="bq-link ml-auto inline-flex min-h-11 items-center" x-text="live.board.hidden + ' layanan lain tanpa booking'"></a>
            </div>
        </section>

        @endunless

        {{-- Phone: the two figures of today side by side --}}
        <dl x-show="live.today.length > 0" class="grid grid-cols-2 gap-2.5 md:hidden">
            <template x-for="item in [figure('revenue') || figure('bookings'), figure('occupancy')].filter(Boolean)" x-bind:key="item.key">
                <div class="bq-panel grid content-start gap-0.5 p-3.5">
                    <dt class="text-bq-small text-bq-text-muted" x-text="{ revenue: 'Uang hari ini', bookings: 'Booking hari ini', occupancy: 'Jam terisi' }[item.key]"></dt>
                    <dd class="bq-num font-bq-display text-bq-figure-medium font-bold text-bq-ink" x-text="item.value"></dd>
                    <dd x-show="item.key === 'occupancy'" class="mt-1 h-1.5 overflow-hidden rounded-full bg-bq-primary-light" aria-hidden="true"><span class="block h-full rounded-full bg-bq-primary" x-bind:style="'width:' + parseInt(item.value) + '%'"></span></dd>
                </div>
            </template>
        </dl>

        {{-- Phone: the rest of the day as a list --}}
        <section x-show="live.today.length > 0" aria-labelledby="next-title" class="md:hidden">
            <div class="mb-2.5 flex items-center justify-between gap-3">
                <h2 id="next-title" class="text-bq-section text-bq-ink" x-text="upcoming.length ? 'Setelah ini' : 'Hari ini'"></h2>
                <a href="{{ route('owner.calendar') }}" class="bq-link inline-flex min-h-11 items-center">Kalender</a>
            </div>
            <ul class="grid grid-cols-[minmax(0,1fr)] gap-2.5">
                <template x-for="row in (upcoming.length ? upcoming : live.today)" x-bind:key="row.id">
                    <li><button type="button" x-on:click="open(row, $el)" class="bq-panel flex w-full items-center gap-3 p-3 text-left">
                        <img x-bind:src="row.picture" alt="" class="size-13 shrink-0 rounded-bq-control bg-bq-primary-light object-cover">
                        <span class="min-w-0 flex-1">
                            <span class="block font-bold break-words text-bq-ink" x-text="row.customer"></span>
                            <span class="block truncate text-bq-small text-bq-text-muted" x-text="row.service" x-bind:title="row.service"></span>
                            <span class="mt-0.5 flex items-center gap-2 text-bq-small font-semibold text-bq-ink"><span aria-hidden="true" class="size-2 rounded-full" x-bind:class="dotClass(row)"></span><span x-text="stateLabel(row)"></span></span>
                        </span>
                        <span class="bq-num self-start font-bq-display text-bq-figure-medium font-bold text-bq-ink" x-text="dotted(row.start)"></span>
                    </button></li>
                </template>
            </ul>
        </section>

        <div class="grid grid-cols-[minmax(0,1fr)] items-stretch gap-4 @2xl/page:grid-cols-2 @4xl/page:grid-cols-3">
            {{-- Today in figures; the role and the plan decide which --}}
            <section aria-labelledby="figures-title" x-bind:class="{ 'max-md:hidden': live.today.length > 0 }" class="bq-panel grid grid-cols-[minmax(0,1fr)] content-start gap-3 p-5">
                <h2 id="figures-title" class="text-bq-section text-bq-ink" x-text="figure('revenue') ? 'Uang hari ini' : 'Hari ini'"></h2>
                <p>
                    <span class="bq-num block font-bq-display text-bq-figure font-bold text-bq-ink" x-text="(figure('revenue') || figure('bookings')).value"></span>
                    <span class="text-bq-text-muted" x-text="figure('revenue') ? figure('revenue').hint : 'booking hari ini'"></span>
                </p>
                <dl class="grid gap-2">
                    <div x-show="figure('waiting')" class="flex justify-between gap-3"><dt class="text-bq-text-muted">Menunggu pembayaran</dt><dd class="bq-num font-bold text-bq-ink" x-text="figure('waiting') ? figure('waiting').value + ' booking' : ''"></dd></div>
                    <div x-show="figure('occupancy')" class="flex flex-wrap justify-between gap-x-3"><dt class="text-bq-text-muted">Jam terisi hari ini</dt><dd class="bq-num font-bold text-bq-ink" x-text="figure('occupancy')?.value" x-bind:title="figure('occupancy')?.hint"></dd><dd class="mt-1.5 basis-full" aria-hidden="true"><span class="block h-1.5 overflow-hidden rounded-full bg-bq-primary-light"><span class="block h-full rounded-full bg-bq-primary" x-bind:style="'width:' + (parseInt(figure('occupancy')?.value) || 0) + '%'"></span></span></dd></div>
                    <div x-show="!figure('waiting')" class="flex justify-between gap-3"><dt class="text-bq-text-muted">Besok</dt><dd class="bq-num font-bold text-bq-ink" x-text="live.tomorrow.count + ' booking'"></dd></div>
                </dl>
            </section>

            <section aria-labelledby="tomorrow-title" class="bq-panel grid grid-cols-[minmax(0,1fr)] content-start gap-3 p-5">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 id="tomorrow-title" class="text-bq-section text-bq-ink">Besok, <span x-text="live.tomorrow.date"></span></h2>
                    <span x-show="live.tomorrow.count" class="shrink-0 text-bq-small text-bq-text-muted" x-text="live.tomorrow.count + ' booking'"></span>
                </div>
                <div x-show="live.tomorrow.count === 0" class="flex items-center gap-3">
                    <span class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-primary-light text-bq-primary"><x-owner.icon name="calendar" /></span>
                    <p class="text-bq-text-muted">Belum ada booking untuk besok.</p>
                </div>
                <ul x-show="live.tomorrow.count > 0" class="-mx-2">
                    <template x-for="item in live.tomorrow.bookings" x-bind:key="item.url">
                        <li>
                            <button type="button" class="flex w-full items-center gap-3 rounded-bq-control px-2 py-1.5 text-left hover:bg-bq-background"
                                x-on:click="$dispatch('open-booking-panel', { url: item.url, trigger: $el })">
                                <img x-bind:src="item.picture" alt="" class="size-10 shrink-0 rounded-[10px] bg-bq-primary-light object-cover">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-bold text-bq-ink" x-text="item.customer" x-bind:title="item.customer"></span>
                                    <span class="block truncate text-bq-small text-bq-text-muted" x-text="item.service" x-bind:title="item.service"></span>
                                </span>
                                <span class="bq-num font-bq-display text-bq-section font-bold text-bq-ink" x-text="item.time"></span>
                            </button>
                        </li>
                    </template>
                </ul>
            </section>

    @endif
        {{-- Booking link --}}
        @if ($link)
            <section aria-labelledby="link-title" class="bq-panel @2xl/page:@max-4xl/page:col-span-2 grid grid-cols-[minmax(0,1fr)] content-start gap-3 p-5" x-data="ownerBookingLink(@js($link), @js(route('owner.dashboard.link-shared')))">
                <h2 id="link-title" class="text-bq-section text-bq-ink">Link booking Anda</h2>
                <p class="rounded-bq-control bg-bq-background px-3.5 py-3 break-all text-bq-ink">{{ preg_replace('#^https?://#', '', $link['url']) }}</p>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button variant="primary" :href="'https://wa.me/?text='.rawurlencode($link['share_text'])" target="_blank" rel="noopener" icon="whatsapp" x-on:click="mark()">Bagikan</x-ui.button>
                    <x-ui.button x-on:click="copy()" icon="copy"><span x-text="copied ? 'Tersalin' : 'Salin link'">Salin link</span></x-ui.button>
                    @if ($link['qr_url'])
                        <x-ui.button :href="$link['qr_url']" icon="qr">Kode QR</x-ui.button>
                    @endif
                </div>
                @unless ($guide)
                    <p x-show="freeSlots.length > 0" x-cloak class="text-bq-small text-bq-text-muted" x-text="freeSlots.length ? 'Jam kosong terdekat hari ini ' + dotted(freeSlots[0].start) + ', ' + serviceName(freeSlots[0]) + '.' : ''"></p>
                @endunless
            </section>
        @endif

    </div>

        @if ($guide)
            <ul class="col-span-full grid grid-cols-[minmax(0,1fr)] gap-4 @2xl/page:grid-cols-3" aria-label="Setelah itu">
                @foreach ([
                    ['wallet', 'Simpan rekening pencairan', 'Supaya uang booking online bisa dicairkan.', 'Simpan rekening', route('owner.payments', ['tab' => 'rekening', 'buka' => 'rekening-form'])],
                    ['user', 'Tambah staf', 'Bila pelanggan memilih siapa yang melayani.', 'Tambah staf', route('owner.services', ['tab' => 'staf'])],
                    ['help', 'Butuh bantuan?', 'Jawaban singkat untuk tiap langkah.', 'Buka bantuan', route('owner.help')],
                ] as [$icon, $heading, $text, $verb, $url])
                    <li class="bq-panel flex flex-col gap-3 p-4">
                        <span class="flex flex-1 gap-3"><span class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-primary-light text-bq-primary"><x-owner.icon :name="$icon" /></span><span><b class="block text-bq-ink">{{ $heading }}</b><span class="block text-bq-text-muted">{{ $text }}</span></span></span>
                        <x-ui.button :href="$url" class="w-full">{{ $verb }}</x-ui.button>
                    </li>
                @endforeach
            </ul>
        @endif

        {{-- Quick actions --}}
        @if (count($quickActions) > 0)
            <section aria-labelledby="quick-title" @class(['bq-panel grid grid-cols-[minmax(0,1fr)] content-start gap-3 p-5', 'md:hidden' => $counter])>
                <h2 id="quick-title" class="text-bq-section text-bq-ink">Tambah cepat</h2>
                <div class="grid grid-cols-2 gap-2 @2xl/page:grid-cols-4">
                    @foreach ($quickActions as $action)
                        <a href="{{ $action['url'] }}" data-quick-action="{{ $action['key'] }}" class="flex min-h-13 items-center gap-2.5 rounded-bq-control bg-bq-background px-3 py-2 font-semibold text-bq-ink hover:bg-bq-primary-light">
                            <x-owner.icon :name="['walkin' => 'bookings', 'service' => 'services', 'promo' => 'tag', 'team' => 'user'][$action['key']] ?? 'plus'" class="size-5 shrink-0 text-bq-primary" />{{ $action['label'] }}
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

</div>

@endsection
