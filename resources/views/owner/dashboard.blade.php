@extends('owner.layouts.app')

@section('title', 'Beranda')

{{--
    Beranda (BQ-136, owner-portal.md §8.1): the heading says how the day stands, then the next session beside
    "Perlu Anda", the board of today (one row per service), money, tomorrow and the booking link. A phone gets
    the day in time order in place of the board. The new owner guide replaces the day until it is done.
    Data from App\Actions\Dashboard\GetDashboard; the live parts refresh while the page is visible and render
    as text only. No charts (AC-BRD-07).
--}}

@php
    $todayLabel = now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y');
    // "Catat booking" is the main action of a running day; the guide and an empty day have their own.
    $topbarPrimary = ! $guide && $live['today'] !== [];
@endphp

@section('content')
<div class="mx-auto grid max-w-7xl grid-cols-[minmax(0,1fr)] gap-5"
    @unless ($guide) x-data="ownerDashboard(@js($live), @js(route('owner.dashboard.polling')), @js(route('owner.calendar')), @js($link['url'] ?? ''))" data-refresh-after-move @endunless>
    @if ($guide)
        @php $left = 4 - $guide['done']; @endphp
        <x-owner.page-header lift :title="['Semua langkah selesai', 'Satu langkah lagi, lalu pelanggan bisa memesan', 'Dua langkah lagi, lalu pelanggan bisa memesan', 'Tiga langkah lagi, lalu pelanggan bisa memesan', 'Empat langkah, lalu pelanggan bisa memesan'][$left]" :purpose="'Selesai '.$guide['done'].' dari 4.'" />
    @else
        <x-owner.page-header lift :purpose="$counter ? null : $todayLabel">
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
                    <x-ui.button :href="$banner['action']['url']">{{ $banner['action']['label'] }}</x-ui.button>
                </x-slot:action>
            @endif
        </x-ui.banner>
    @endif

    @if ($guide)
        {{-- New owner guide (AC-BRD-05), shown instead of the day --}}
        @php $nextStep = collect($guide['steps'])->search(fn ($step) => ! $step['done']); @endphp
        <section data-owner-guide aria-label="Panduan memulai" class="grid gap-6 rounded-bq-panel bg-bq-primary-light p-3 sm:p-6 lg:grid-cols-[minmax(0,1fr)_18rem] lg:items-center">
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
        <p x-show="failures > 1" x-cloak role="status" class="flex flex-wrap items-center gap-x-3 rounded-bq-control bg-bq-warning-bg px-4 py-1 text-bq-ink"><span>Beranda belum bisa diperbarui. Data di layar mungkin sudah lama.</span><button type="button" x-on:click="refresh()" class="bq-link inline-flex min-h-11 cursor-pointer items-center">Coba lagi</button></p>
        <div class="grid grid-cols-[minmax(0,1fr)] gap-4" x-bind:class="{ '@3xl/page:grid-cols-[minmax(0,5fr)_minmax(0,4fr)]': hero || live.today.length === 0 }">
            {{-- The running session, or the next one --}}
            <template x-if="live.today.length > 0 && hero">
                <section aria-label="Sesi berikutnya" class="grid grid-cols-[minmax(0,1fr)_28%] overflow-clip rounded-bq-panel bg-bq-surface shadow-bq-card md:grid-cols-[minmax(0,1fr)_40%] md:bg-bq-primary-light md:shadow-none">
                    <div class="grid content-center justify-items-start gap-1 p-4 sm:p-6">
                        <p class="text-bq-text" x-text="hero.label"></p>
                        <p class="bq-num font-bq-display text-[32px] leading-10 font-bold text-bq-ink sm:text-[44px] sm:leading-13" x-text="hero.when"></p>
                        <h2 class="mt-1 max-w-full text-bq-section break-words text-bq-ink" x-text="hero.customer"></h2>
                        <p class="max-w-full break-words text-bq-text" x-text="[hero.service, hero.staff ? 'dengan ' + hero.staff : ''].filter(Boolean).join(', ')"></p>
                        <template x-if="hero.running">
                            <div class="mt-2 w-full max-w-72">
                                <span class="block h-2 overflow-hidden rounded-full bg-bq-accent-bg" aria-hidden="true"><span class="block h-full rounded-full bg-bq-accent" x-bind:style="'width:' + progress(hero) + '%'"></span></span>
                                <p class="mt-1 text-bq-small text-bq-text-muted" x-text="minutesLeft(hero) + ' menit lagi' + (upcoming.length ? ', lalu ' + upcoming[0].customer + ' pukul ' + dotted(upcoming[0].start) : ', sesi terakhir hari ini')"></p>
                            </div>
                        </template>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @if ($counter)
                                <template x-if="hero.complete_url">
                                    <form id="counter-complete" method="POST" x-bind:action="hero.complete_url">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="completed">
                                        <x-ui.button variant="soft" icon="check" class="md:bg-bq-surface" x-on:click="$dispatch('open-confirm', { title: 'Tandai sesi ini selesai?', message: hero.customer + ', ' + hero.service + '. Pakai ini bila pelanggan sudah selesai dilayani. Jam berurutan yang sudah dimulai di booking yang sama ikut ditandai.', formId: 'counter-complete', icon: 'check', tone: 'primary', confirmText: 'Tandai selesai', trigger: $el })">Tandai selesai</x-ui.button>
                                    </form>
                                </template>
                            @endif
                            <x-ui.button x-on:click="open(hero, $el)">Buka booking</x-ui.button>
                            <a x-show="hero.chat" x-bind:href="hero.chat" target="_blank" rel="noopener" x-bind:aria-label="'Chat ' + hero.customer + ' lewat WhatsApp'" class="bq-btn bq-btn-secondary"><x-owner.icon name="whatsapp" class="size-4.5" />Chat</a>
                        </div>
                    </div>
                    <div class="relative min-h-52 md:min-h-64"><img x-bind:src="hero.picture" alt="" class="absolute inset-0 size-full object-cover"></div>
                </section>
            </template>

            {{-- Empty day: what is still open today --}}
            <section x-show="live.today.length === 0" x-cloak aria-label="Hari ini" class="grid overflow-clip rounded-bq-panel bg-bq-surface shadow-bq-card sm:grid-cols-[minmax(0,1fr)_minmax(0,36%)] md:bg-bq-primary-light md:shadow-none">
                <div class="grid content-center justify-items-start gap-3 p-5 sm:p-6">
                    <template x-if="freeSlots.length > 0">
                        <div>
                            <p class="bq-num font-bq-display text-[44px] leading-12 font-bold text-bq-ink" x-text="freeSlots.length + ' slot'"></p>
                            <p class="max-w-sm text-bq-form text-bq-ink">masih kosong hari ini, yang terdekat pukul <span class="bq-num font-bold" x-text="dotted(freeSlots[0].start)"></span>. Bagikan link booking ke pelanggan lama Anda.</p>
                        </div>
                    </template>
                    <template x-if="freeSlots.length === 0">
                        <div>
                            <p class="text-bq-title text-bq-ink">Hari ini tidak ada jam yang bisa dipesan</p>
                            <p x-show="live.next_open" class="max-w-sm text-bq-form text-bq-text-muted">Pelanggan bisa memesan mulai <span class="font-semibold text-bq-ink" x-text="live.next_open"></span>.</p>
                            <p x-show="!live.next_open" class="max-w-sm text-bq-form text-bq-text-muted">Buka slot di Jam Buka &amp; Harga supaya pelanggan bisa memesan.</p>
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
                <x-ui.service-image :src="$guidePicture" class="h-40 w-full sm:h-full" />
            </section>

            {{-- Perlu Anda (AC-BRD-04) --}}
            <section aria-labelledby="actions-title" x-show="live.actions.length > 0" class="bq-panel flex flex-col overflow-clip">
                <h2 id="actions-title" class="flex items-center gap-2.5 border-b border-bq-border px-4 py-3.5 text-bq-section text-bq-ink sm:px-5">Perlu Anda <span class="bq-count" x-text="live.actions.length"></span></h2>
                <ul>
                    <template x-for="item in live.actions" x-bind:key="item.key">
                        <li class="flex items-center gap-3 px-4 py-3.5 not-first-of-type:border-t not-first-of-type:border-bq-border sm:px-5">
                            <span class="bq-num grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-accent-bg font-bold text-bq-ink">
                                <span x-show="!item.icon" x-text="item.count"></span>
                                @foreach (['wallet', 'clock'] as $icon)
                                    <template x-if="item.icon === '{{ $icon }}'"><x-owner.icon :name="$icon" class="size-5" /></template>
                                @endforeach
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="line-clamp-2 font-bold text-bq-ink" x-text="item.title" x-bind:title="item.title"></span>
                                <span class="block text-bq-small text-bq-text-muted" x-text="item.detail"></span>
                            </span>
                            <a x-bind:href="item.url" x-bind:aria-label="item.verb + ', ' + item.label" class="bq-btn bq-btn-secondary shrink-0" x-text="item.verb"></a>
                        </li>
                    </template>
                </ul>
            </section>
            <div x-show="live.actions.length === 0" x-cloak class="bq-ringed bq-ringed-success flex items-center gap-4 rounded-bq-panel bg-bq-success-bg p-4 sm:p-6">
                <span class="grid size-12 shrink-0 place-items-center rounded-bq-control bg-bq-surface text-bq-success"><x-owner.icon name="check" class="size-6" /></span>
                <div>
                    <p class="text-bq-section text-bq-ink">Semua beres</p>
                    <p class="text-bq-text">Tidak ada yang perlu ditindak saat ini.</p>
                </div>
            </div>
        </div>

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
                        <span class="block h-1.5 min-w-0 flex-1 overflow-hidden rounded-full bg-bq-surface-2" aria-hidden="true"><span class="block h-full rounded-full bg-bq-data" x-bind:style="'width:' + day.occupancy + '%'"></span></span>
                        <span class="bq-num shrink-0 text-right font-bold text-bq-ink" x-bind:class="{ 'font-normal text-bq-text-muted': day.note }" x-text="day.note || day.occupancy + '%'"></span>
                    </a></li>
                </template>
            </ul>
        </section>

        @if ($counter)
            @foreach (['alsoRunning' => ['running-title', 'Juga berlangsung'], 'later' => ['later-title', 'Berikutnya hari ini']] as $list => [$listId, $listTitle])
                <section x-show="{{ $list }}.length > 0" aria-labelledby="{{ $listId }}" class="bq-rows max-md:hidden">
                    <h2 id="{{ $listId }}" class="px-5 pt-4 pb-3 text-bq-section text-bq-ink">{{ $listTitle }}</h2>
                    <ul>
                        <template x-for="row in {{ $list }}" x-bind:key="row.id">
                            <li class="flex items-center gap-4 border-t border-bq-border px-5 py-3">
                                <span class="bq-num w-16 shrink-0 font-bq-display text-bq-figure-medium font-bold text-bq-ink" x-text="dotted(row.start)"></span>
                                <img x-bind:src="row.picture" alt="" class="size-12 shrink-0 rounded-bq-control bg-bq-primary-light object-cover">
                                <span class="min-w-0 flex-1"><b class="block truncate text-bq-ink" x-text="row.customer" x-bind:title="row.customer"></b><span class="block truncate text-bq-small text-bq-text-muted" x-text="[row.service, row.staff].filter(Boolean).join(', ')"></span></span>
                                <span class="inline-flex shrink-0 items-center gap-2 text-bq-small font-semibold"><span aria-hidden="true" class="size-2 rounded-full" x-bind:class="dotClass(row)"></span><span x-text="stateLabel(row){{ $list === 'alsoRunning' ? " + ', sampai ' + dotted(row.end)" : '' }}"></span></span>
                                <button type="button" class="bq-btn bq-btn-secondary" x-on:click="open(row, $el)" x-bind:aria-label="'Buka booking ' + row.customer">Buka</button>
                            </li>
                        </template>
                    </ul>
                </section>
            @endforeach
        @endif

        {{-- The board of today, from now on: one row per service, time from left to right. What is over is folded into two lines. --}}
        @unless ($counter)
        <section x-show="live.today.length > 0 && live.board.services.length > 0" aria-labelledby="board-title" class="bq-panel overflow-clip max-md:hidden">
            <div class="flex items-center justify-between gap-4 border-b border-bq-border px-5 py-3">
                <h2 id="board-title" class="text-bq-section text-bq-ink">Papan hari ini <span class="text-bq-body font-normal text-bq-text-muted">mulai dari sekarang</span></h2>
                <span class="flex flex-wrap items-center justify-end gap-x-5">
                    <span x-show="live.board.hidden > 0" class="text-bq-small text-bq-text-muted" x-text="live.board.hidden + ' layanan lain buka hari ini'"></span>
                    @if ($link)<a x-show="freeSlots.length > 0" x-bind:href="shareFree(freeSlots)" target="_blank" rel="noopener" class="bq-link py-2">Bagikan jam kosong</a>@endif
                    <a href="{{ route('owner.calendar') }}" class="bq-link py-2">Buka kalender</a>
                </span>
            </div>
            <div x-show="due.length > 0" class="bq-board-due mx-5 mt-4">
                <b class="bq-num font-bq-display text-bq-figure-small text-bq-ink" x-text="due.length"></b>
                <span class="min-w-0 flex-1"><b class="block text-bq-ink">Sesi belum ditutup hari ini</b><span class="block break-words text-bq-ink" x-text="dueText"></span></span>
                <a href="{{ route('owner.bookings', ['tab' => 'action']) }}" class="bq-btn bq-btn-secondary shrink-0" aria-label="Tandai sesi yang sudah lewat">Tandai</a>
            </div>
            <div x-show="boardRows.length > 0" class="bq-today-board relative isolate mx-5 mt-4 grid grid-cols-[var(--bq-board-label)_minmax(0,1fr)] gap-x-3 [--bq-board-label:9.5rem] @4xl/page:[--bq-board-label:13rem]">
                <div></div>
                <div class="relative h-8 text-bq-small text-bq-text-muted" aria-hidden="true">
                    <template x-for="hour in hours" x-bind:key="hour"><span class="bq-num absolute top-0.5" x-show="!nowOnBoard || Math.abs(at(hour) - at(nowMinutes)) > 6" x-bind:class="{ '-translate-x-1/2': hour > view.from }" x-bind:style="'left:' + at(hour) + '%'" x-text="clock(hour)"></span></template>
                </div>
                <template x-for="service in boardRows" x-bind:key="service.id">
                    <div class="contents">
                        <div class="flex min-w-0 items-center gap-2.5 py-1">
                            <img x-bind:src="service.picture" alt="" class="size-10 shrink-0 rounded-bq-small object-cover">
                            <span class="min-w-0"><span class="line-clamp-3 leading-4.25 font-bold break-words text-bq-ink" x-text="service.name" x-bind:title="service.name"></span><span class="block text-bq-small text-bq-text-muted" x-text="service.duration"></span></span>
                        </div>
                        <div class="relative my-1 rounded-bq-control bg-bq-surface-2" x-bind:style="'min-height:' + (service.lanes * 46 + 8) + 'px'">
                            <template x-for="slot in service.free" x-bind:key="'slot-' + slot.id">
                                <a x-bind:href="slot.url" tabindex="-1" x-bind:title="'Catat booking pukul ' + dotted(slot.start)" x-bind:aria-label="'Catat booking ' + service.name + ' pukul ' + dotted(slot.start)"
                                    class="bq-board-free" x-bind:style="span(slot, 0, 1)"><x-owner.icon name="plus" class="size-3.5 shrink-0" /><span class="bq-num" x-show="width(slot) > 14" x-text="dotted(slot.start)"></span></a>
                            </template>
                            <template x-for="bar in service.bars" x-bind:key="bar.id">
                                <button type="button" x-on:click="open(bar, $el)" x-bind:style="span(bar, bar.lane, service.lanes) + ';' + inset(bar)"
                                    x-bind:title="bar.names + ', ' + bar.time + ', ' + stateLabel(bar)" x-bind:aria-label="bar.names + ', ' + service.name + ', ' + bar.time + ', ' + stateLabel(bar)"
                                    class="bq-board-bar" x-bind:class="barClass(bar)"><b class="bq-board-full" x-text="bar.title"></b><b class="bq-board-short" aria-hidden="true" x-text="bar.short"></b><span class="bq-board-time" x-text="bar.detail"></span></button>
                            </template>
                        </div>
                    </div>
                </template>
                <div x-show="nowOnBoard" class="pointer-events-none absolute inset-y-0 right-0 left-[calc(var(--bq-board-label)+0.75rem)] z-[1]" aria-hidden="true">
                    <span class="absolute top-7 bottom-0 w-0.5 -translate-x-1/2 bg-bq-warning-dot" x-bind:style="'left:' + at(nowMinutes) + '%'"></span>
                    <span class="bq-num absolute top-0 -translate-x-1/2 rounded-bq-small bg-bq-accent px-2 py-0.5 text-bq-small font-bold text-bq-ink" x-bind:style="'left:' + at(nowMinutes) + '%'" x-text="clock(nowMinutes)"></span>
                </div>
            </div>
            <p x-show="boardRows.length === 0" class="px-5 pt-4 text-bq-ink" x-text="beyond ? 'Belum ada sesi sampai ' + clock(view.to) + '.' : 'Semua sesi hari ini sudah lewat.'"></p>
            <div class="flex flex-wrap items-center gap-x-5 gap-y-1 px-5 pt-2 pb-3 text-bq-text-muted">
                <a x-show="beyond > 0" href="{{ route('owner.calendar') }}" class="bq-link py-1.5" x-text="beyond + ' booking lagi mulai ' + clock(view.to)"></a>
                <button type="button" x-show="finished.length > 0" class="bq-link inline-flex cursor-pointer items-center gap-1.5 py-1.5" x-on:click="showFinished = !showFinished" x-bind:aria-expanded="showFinished"><span x-text="(showFinished ? 'Tutup ' : 'Lihat ') + finishedText"></span><span class="transition-transform" x-bind:class="{ 'rotate-180': showFinished }"><x-owner.icon name="chevron-down" class="size-4" /></span></button>
                <span x-show="quiet.length > 0 && boardRows.length > 0" x-bind:title="quiet.map((service) => service.name).join(', ')" x-text="quiet.length > 2 ? quiet.length + ' layanan tidak punya sesi lagi hari ini' : 'Tidak ada sesi lagi: ' + quiet.map((service) => service.name).join(', ')"></span>
                <span x-show="freeSlots.some((slot) => inView(slot))" class="inline-flex items-center gap-1.5 text-bq-primary"><x-owner.icon name="plus" class="size-3.5" />Jam kosong, klik untuk mencatat</span>
                <span x-show="boardRows.some((service) => service.bars.some((bar) => stateKey(bar) === 'pending'))" class="inline-flex items-center gap-2"><span aria-hidden="true" class="bq-state-key bq-block-pending"></span>Menunggu bayar</span>
            </div>
                    <template x-if="showFinished"><ol class="mx-5 mb-4 grid grid-cols-2 gap-x-5 gap-y-2.5 @4xl/page:grid-cols-3">
                        <template x-for="row in finished" x-bind:key="row.id">
                        <li class="grid grid-cols-[3.25rem_minmax(0,1fr)] items-center gap-2">
                            <span class="bq-num font-bq-display text-bq-form font-bold text-bq-ink" x-text="dotted(row.start)"></span>
                            <button type="button" x-on:click="open(row, $el)" class="bq-today-board-row min-h-14 min-w-0 rounded-bq-control py-2 pr-3 pl-4 text-left" x-bind:class="barClass(row)">
                                <span class="block font-bold break-words text-bq-ink" x-text="row.customer"></span>
                                <span class="block text-bq-small font-normal text-bq-text" x-text="row.service + ', ' + stateLabel(row).toLowerCase()"></span>
                            </button>
                        </li>
                        </template>
                    </ol></template>
        </section>
        @endunless

        {{-- Phone: the day in time order --}}
        <section x-show="live.today.length > 0" aria-labelledby="next-title" class="bq-panel overflow-clip md:hidden">
            <div class="flex items-center justify-between gap-3 border-b border-bq-border px-4 py-1.5">
                <h2 id="next-title" class="text-bq-section text-bq-ink">{{ $counter ? 'Hari ini' : 'Papan hari ini' }}</h2>
                <a href="{{ route('owner.calendar') }}" class="bq-link inline-flex min-h-11 items-center">Buka kalender</a>
            </div>
            <div class="grid grid-cols-[minmax(0,1fr)] gap-3 p-4">
                <div x-show="finished.length > 0">
                    <button type="button" class="bq-board-fold" x-on:click="showFinished = !showFinished" x-bind:aria-expanded="showFinished">
                        <b class="min-w-0 text-bq-ink" x-text="finishedText"></b><span class="shrink-0 font-semibold text-bq-primary" x-text="showFinished ? 'Tutup' : 'Lihat'"></span>
                    </button>
                    <template x-if="showFinished"><ol class="mt-2.5 grid grid-cols-[minmax(0,1fr)] gap-2.5">
                        <template x-for="row in finished" x-bind:key="row.id">
                        <li class="grid grid-cols-[3.25rem_minmax(0,1fr)] items-center gap-2">
                            <span class="bq-num font-bq-display text-bq-form font-bold text-bq-ink" x-text="dotted(row.start)"></span>
                            <button type="button" x-on:click="open(row, $el)" class="bq-today-board-row min-h-14 min-w-0 rounded-bq-control py-2 pr-3 pl-4 text-left" x-bind:class="barClass(row)">
                                <span class="block font-bold break-words text-bq-ink" x-text="row.customer"></span>
                                <span class="block text-bq-small font-normal text-bq-text" x-text="row.service + ', ' + stateLabel(row).toLowerCase()"></span>
                            </button>
                        </li>
                        </template>
                    </ol></template>
                </div>
                <div x-show="due.length > 0" class="bq-board-due">
                    <b class="bq-num font-bq-display text-bq-figure-small text-bq-ink" x-text="due.length"></b>
                    <span class="min-w-0 flex-1"><b class="block text-bq-ink">Sesi belum ditutup hari ini</b><span class="block break-words text-bq-ink" x-text="dueText"></span></span>
                    <a href="{{ route('owner.bookings', ['tab' => 'action']) }}" class="bq-btn bq-btn-secondary shrink-0" aria-label="Tandai sesi yang sudah lewat">Tandai</a>
                </div>
                <template x-if="running.length > 0"><div class="grid grid-cols-[minmax(0,1fr)] gap-2.5">
                    <h3 class="font-bold text-bq-ink">Berlangsung</h3>
                    <ol class="grid grid-cols-[minmax(0,1fr)] gap-2.5"><template x-for="row in running" x-bind:key="row.id">
                        <li class="grid grid-cols-[3.25rem_minmax(0,1fr)] items-center gap-2">
                            <span class="bq-num font-bq-display text-bq-form font-bold text-bq-ink" x-text="dotted(row.start)"></span>
                            <button type="button" x-on:click="open(row, $el)" class="bq-today-board-row min-h-14 min-w-0 rounded-bq-control py-2 pr-3 pl-4 text-left" x-bind:class="barClass(row)">
                                <span class="block font-bold break-words text-bq-ink" x-text="row.customer"></span>
                                <span class="block text-bq-small font-normal text-bq-text" x-text="row.service + ', sampai ' + dotted(row.end)"></span>
                            </button>
                        </li>
                    </template></ol>
                </div></template>
                <template x-if="timeline.length > 0"><div class="grid grid-cols-[minmax(0,1fr)] gap-2.5">
                    <h3 class="font-bold text-bq-ink">Berikutnya</h3>
                    <ol class="grid grid-cols-[minmax(0,1fr)] gap-2.5"><template x-for="item in timeline" x-bind:key="item.key">
                        <li class="grid grid-cols-[3.25rem_minmax(0,1fr)] items-center gap-2">
                            <span class="bq-num font-bq-display text-bq-form font-bold text-bq-ink" x-text="clock(item.at)"></span>
                            <template x-if="item.kind === 'free' && item.slots.length > 1">
                                <div class="min-w-0 rounded-bq-control border border-dashed border-bq-primary text-bq-primary">
                                    <button type="button" class="flex min-h-14 w-full cursor-pointer items-center justify-between gap-3 px-3 py-2 text-left" x-on:click="openFree = openFree === item.start ? '' : item.start" x-bind:aria-expanded="openFree === item.start">
                                        <span class="min-w-0"><b class="block">Jam kosong</b><span class="block text-bq-small text-bq-text-muted" x-text="item.text + ', pilih layanannya'"></span></span><span class="shrink-0 transition-transform" x-bind:class="{ 'rotate-180': openFree === item.start }"><x-owner.icon name="chevron-down" class="size-5" /></span>
                                    </button>
                                    <template x-if="openFree === item.start"><ul class="px-3 pb-2">
                                        <template x-for="slot in item.slots" x-bind:key="slot.id"><li class="border-t border-bq-border"><a x-bind:href="slot.url" class="flex min-h-11 items-center justify-between gap-3 py-2 font-semibold"><span class="min-w-0 break-words" x-text="serviceName(slot)"></span><x-owner.icon name="plus" class="size-5 shrink-0" /></a></li></template>
                                    </ul></template>
                                </div>
                            </template>
                            <template x-if="item.kind === 'free' && item.slots.length === 1">
                                <a x-bind:href="item.url" class="flex min-h-14 items-center justify-between gap-3 rounded-bq-control border border-dashed border-bq-primary px-3 py-2 text-bq-primary">
                                    <span class="min-w-0"><b class="block">Jam kosong</b><span class="block truncate text-bq-small text-bq-text-muted" x-text="item.text" x-bind:title="item.text"></span></span><x-owner.icon name="plus" class="size-5 shrink-0" />
                                </a>
                            </template>
                            <template x-if="item.kind === 'booking'">
                                <button type="button" x-on:click="open(item.row, $el)" class="bq-today-board-row min-h-14 min-w-0 rounded-bq-control py-2 pr-3 pl-4 text-left" x-bind:class="barClass(item.row)">
                                    <span class="block font-bold break-words text-bq-ink" x-text="item.row.customer"></span>
                                    <span class="block text-bq-small font-normal text-bq-text" x-text="item.row.service + (stateKey(item.row) === 'paid' ? '' : ', ' + stateLabel(item.row).toLowerCase())"></span>
                                </button>
                            </template>
                        </li>
                    </template></ol>
                    <button type="button" x-show="restText" class="bq-board-fold" x-on:click="showAll = !showAll" x-bind:aria-expanded="showAll"><b class="min-w-0 text-bq-ink" x-text="showAll ? 'Semua tampil' : restText + ' lagi'"></b><span class="shrink-0 font-semibold text-bq-primary" x-text="showAll ? 'Ringkas' : 'Lihat'"></span></button>
                </div></template>
                <p x-show="running.length === 0 && timeline.length === 0" class="text-bq-ink">Semua sesi hari ini sudah lewat.</p>
            </div>
        </section>

        <div class="grid grid-cols-[minmax(0,1fr)] items-stretch gap-4 @2xl/page:grid-cols-2 @4xl/page:grid-cols-3">
            {{-- Today in figures; the role and the plan decide which --}}
            <section aria-labelledby="figures-title" class="grid grid-cols-[minmax(0,1fr)] content-start gap-5 rounded-bq-panel bg-bq-success-bg p-5">
                <div>
                    <h2 id="figures-title" class="font-owner text-bq-body font-normal tracking-normal text-bq-ink" x-text="figure('revenue') ? 'Uang hari ini' : 'Booking hari ini'"></h2>
                    <p class="bq-num font-bq-display text-[40px] leading-12 font-bold text-bq-ink" x-text="(figure('revenue') || figure('bookings')).value"></p>
                    <p x-show="figure('revenue')" class="text-bq-text">Kemarin <b class="bq-num text-bq-ink" x-text="figure('revenue')?.yesterday"></b></p>
                    <p x-show="!figure('revenue')" class="text-bq-text" x-text="figure('bookings').hint"></p>
                </div>
                <div x-show="figure('occupancy')">
                    <p class="flex justify-between gap-3 text-bq-ink"><span>Slot terisi hari ini</span><b class="bq-num" x-text="figure('occupancy')?.total ? figure('occupancy').taken + ' dari ' + figure('occupancy').total : 'Belum ada slot'"></b></p>
                    <span class="mt-2 flex gap-1" x-show="figure('occupancy')?.total > 0 && figure('occupancy').total <= 14" aria-hidden="true">
                        <template x-for="slot in (figure('occupancy')?.total <= 14 ? figure('occupancy').total : 0)" x-bind:key="slot"><span class="h-3 flex-1 rounded-[5px]" x-bind:class="slot <= figure('occupancy').taken ? 'bg-bq-data' : 'bg-bq-surface'"></span></template>
                    </span>
                    <span class="mt-2 block h-3 overflow-hidden rounded-full bg-bq-surface" x-show="figure('occupancy')?.total > 14" aria-hidden="true"><span class="block h-full bg-bq-data" x-bind:style="'width:' + (parseInt(figure('occupancy')?.value) || 0) + '%'"></span></span>
                </div>
                <p x-show="Number(figure('waiting')?.value) > 0" class="flex justify-between gap-3 border-t border-bq-success-border pt-3 text-bq-ink"><span>Menunggu bayar <span class="text-bq-text">di semua tanggal</span></span><b class="bq-num" x-text="figure('waiting')?.value + ' booking'"></b></p>
            </section>

            <section aria-labelledby="tomorrow-title" class="bq-panel overflow-clip">
                <div class="flex items-baseline justify-between gap-3 border-b border-bq-border px-5 py-3.5">
                    <h2 id="tomorrow-title" class="text-bq-section text-bq-ink">Besok, <span x-text="live.tomorrow.date"></span></h2>
                    <span x-show="live.tomorrow.count" class="shrink-0 text-bq-small text-bq-text-muted" x-text="live.tomorrow.count + ' booking'"></span>
                </div>
                <div x-show="live.tomorrow.count === 0" class="flex items-center gap-3 p-5">
                    <span class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-primary-light text-bq-primary"><x-owner.icon name="calendar" /></span>
                    <p class="text-bq-text-muted">Belum ada booking untuk besok.</p>
                </div>
                <ol x-show="live.tomorrow.count > 0" class="px-3 py-2.5">
                    <template x-for="item in live.tomorrow.bookings" x-bind:key="item.url">
                        <li>
                            <button type="button" class="bq-rail-row" x-on:click="$dispatch('open-booking-panel', { url: item.url, trigger: $el })">
                                <span class="bq-num font-bq-display text-bq-form font-bold text-bq-ink" x-text="item.time"></span>
                                <span class="bq-rail-dot" x-bind:class="item.paid ? 'bg-bq-data' : 'border-2 border-bq-warning-dot bg-bq-surface'" x-bind:title="item.status"><span class="sr-only" x-text="item.status"></span></span>
                                <span class="min-w-0">
                                    <span class="block truncate font-bold text-bq-ink" x-text="item.customer" x-bind:title="item.customer"></span>
                                    <span class="block truncate text-bq-small text-bq-text-muted" x-text="item.service" x-bind:title="item.service"></span>
                                </span>
                                <img x-bind:src="item.picture" alt="" class="size-10 rounded-bq-small bg-bq-primary-light object-cover">
                            </button>
                        </li>
                    </template>
                </ol>
                <a x-show="live.tomorrow.count > live.tomorrow.bookings.length" href="{{ route('owner.calendar', ['date' => now('Asia/Jakarta')->addDay()->toDateString()]) }}" class="bq-link flex min-h-11 items-center border-t border-bq-border px-5" x-text="'Lihat ' + (live.tomorrow.count - live.tomorrow.bookings.length) + ' lainnya'"></a>
            </section>

    @endif
        {{-- Booking link --}}
        @if ($link)
            <section aria-labelledby="link-title" class="bq-panel @2xl/page:@max-4xl/page:col-span-2 flex flex-col overflow-clip" x-data="ownerBookingLink(@js(Arr::only($link, ['url', 'share_text'])), @js(route('owner.dashboard.link-shared')))">
                <h2 id="link-title" class="border-b border-bq-border px-5 py-3.5 text-bq-section text-bq-ink">Link booking Anda</h2>
                <div class="flex flex-1 flex-col gap-4 p-5">
                    <div class="flex flex-1 items-center gap-4">
                        {{-- The QR SVG is generated on the server from the link (BuildBookingQr); it carries no user markup. --}}
                        <div role="img" aria-label="Kode QR untuk {{ $link['url'] }}" class="size-28 shrink-0 rounded-bq-control bg-bq-primary-light p-2.5 [&>svg]:size-full [&>svg]:rounded-[6px]">{!! $link['qr_svg'] !!}</div>
                        <div class="min-w-0">
                            <p class="font-bold break-words text-bq-ink">{{ preg_replace('#^https?://#', '', $link['url']) }}</p>
                            @unless ($guide)
                                <p x-show="freeSlots.length > 0" x-cloak class="text-bq-small text-bq-text-muted" x-text="freeSlots.length ? 'Kosong terdekat hari ini ' + dotted(freeSlots[0].start) : ''"></p>
                            @endunless
                            @if ($link['qr_url'])<a href="{{ $link['qr_url'] }}" class="bq-link inline-flex min-h-8 items-center text-bq-small max-md:min-h-11">Unduh QR dan poster</a>@endif
                        </div>
                    </div>
                    <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-2">
                        <x-ui.button variant="soft" :href="'https://wa.me/?text='.rawurlencode($link['share_text'])" target="_blank" rel="noopener" icon="whatsapp" x-on:click="mark()">Bagikan</x-ui.button>
                        <x-ui.button x-on:click="copy()" icon="copy"><span x-text="copied ? 'Tersalin' : 'Salin link'">Salin link</span></x-ui.button>
                    </div>
                </div>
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
            <section aria-labelledby="quick-title" @class(['bq-panel grid grid-cols-[minmax(0,1fr)] content-start gap-3 p-5', 'md:hidden' => ! $guide])>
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

@unless ($guide)
    @push('dock')
        @include('owner.calendar.partials.slot-dock', ['slotDockTitle' => 'Peserta sesi ini'])
    @endpush
@endunless
