@extends('owner.layouts.app')

@section('title', 'Kalender')

{{--
    Kalender (owner-portal.md §8.3), Variation 4: how full each day is, then the day by service or unit, the week
    by service or the month. A booking opens in the dock beside the grid; a slot does too. Filters open in their place.
--}}

@php
    $topbarPrimary = $hasEntries;
    $activeCalendarFilters = count(array_diff_key($filters, ['kolom' => true]));
    $clearFiltersUrl = route('owner.calendar', ['view' => $view, 'date' => $date->toDateString()] + array_intersect_key($filters, ['kolom' => true]));
    $viewOptions = collect($views)->mapWithKeys(fn ($label, $key) => [$key => ['label' => $label, 'key' => ['day' => 'h', 'week' => 'm', 'month' => 'b'][$key], 'href' => route('owner.calendar', ['view' => $key, 'date' => $date->toDateString()] + $filters)]])->all();
    // One fill per state, the same in the grid, the week and on a phone.
    $blockTone = fn (string $state): string => $state === 'paid' ? '' : 'bq-block-'.$state;
@endphp

@section('content')
<div class="mx-auto grid max-w-7xl grid-cols-[minmax(0,1fr)] gap-4" x-data data-refresh-after-move>
    <x-owner.page-header lift title="Kalender" :purpose="$summary">
        <x-slot:action>
            <x-ui.segmented class="max-md:hidden" label="Tampilan" :selected="$view" :options="$viewOptions" />
            <x-ui.button icon="filter" class="max-md:hidden" data-shortcut="f" title="Filter (F)" x-on:click="$dispatch('open-dialog', { id: 'calendar-filter', trigger: $el })">Filter{{ $activeCalendarFilters ? ' ('.$activeCalendarFilters.')' : '' }}</x-ui.button>
        </x-slot:action>
    </x-owner.page-header>
    <div class="flex items-center justify-between gap-2 md:hidden">
        <x-ui.segmented label="Tampilan" :selected="$view" :options="$viewOptions" />
        <x-ui.button icon="filter" :icon-only="$activeCalendarFilters === 0" class="border-transparent shadow-bq-card" :aria-label="'Filter'.($activeCalendarFilters ? ', '.$activeCalendarFilters.' aktif' : '')" x-on:click="$dispatch('open-dialog', { id: 'calendar-filter', trigger: $el })">{{ $activeCalendarFilters ?: '' }}</x-ui.button>
    </div>
    <h2 class="sr-only">{{ $view === 'day' ? 'Jadwal Harian · ' : '' }}{{ $dateLabel }}</h2>

    <x-owner.inline-form id="calendar-filter" icon="filter" title="Filter kalender" description="Hanya tampilkan yang Anda pilih.">
        @include('owner.calendar.partials.controls')
    </x-owner.inline-form>

    <div data-calendar-results class="grid grid-cols-[minmax(0,1fr)] gap-4">
        <div @class(['flex flex-wrap items-center gap-2', 'md:hidden' => $view === 'day' && $hasEntries]) role="toolbar" aria-label="Tanggal">
            @include('owner.calendar.partials.date-nav')
        </div>
        @if ($activeFilters !== [])
            <p class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-bq-control bg-bq-primary-light px-4 py-1 text-bq-ink" data-calendar-filters><span class="min-w-0 break-words">Hanya tampil: <b>{{ implode(', ', $activeFilters) }}</b></span><a class="bq-link inline-flex min-h-11 items-center" href="{{ $clearFiltersUrl }}">Hapus filter</a></p>
        @endif
        @if ($errors->any())
            <p data-calendar-error class="rounded-bq-control bg-bq-danger-bg px-4 py-3 text-bq-danger" role="alert">{{ $errors->first() }}</p>
        @endif
        @if ($view === 'day')
            <nav aria-label="Hari di minggu ini" class="grid grid-cols-7 gap-1.5 max-md:bq-panel max-md:gap-0.5 max-md:p-1.5 md:gap-2.5">
                @foreach ($strip as $dayKey => $day)
                    @php $isShown = $dayKey === $date->toDateString(); @endphp
                    <a href="{{ route('owner.calendar', ['view' => 'day', 'date' => $dayKey] + $filters) }}" @if ($isShown) aria-current="date" @endif
                        aria-label="{{ $day['label'] }}, {{ $day['closed'] ? 'tutup' : $day['occupancy'].' persen terisi' }}" title="{{ $day['closed'] ?? $day['occupancy'].'% terisi' }}"
                        @class(['grid min-w-0 content-start justify-items-center gap-0.5 rounded-bq-control px-1 py-2 text-bq-small md:rounded-bq-panel md:py-3 md:shadow-bq-card', 'bq-date-on' => $isShown, 'bg-bq-surface text-bq-text-muted hover:bg-bq-primary-light' => ! $isShown])>
                        <span @class(['inline-flex items-center gap-1', 'font-bold' => $isShown || $dayKey === $today])>@if ($dayKey === $today)<span aria-hidden="true" class="bq-today-dot"></span><span class="sr-only">Hari ini,</span>@endif{{ $day['weekday'] }}</span>
                        <span class="bq-num font-bq-display text-bq-figure-medium font-bold {{ $isShown ? 'text-bq-primary' : 'text-bq-ink' }}">{{ $day['number'] }}</span>
                        @if ($day['closed'])
                            <span class="max-w-full truncate">Tutup</span>
                        @else
                            <x-ui.fill-line :value="$day['occupancy']" :soft="! $isShown" class="my-1 max-w-14" />
                            <span class="bq-num max-md:hidden">{{ $day['total'] ? $day['occupancy'].'%' : 'Belum ada jam' }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        @endif
        @if (! $hasEntries && ! $emptyPeriod['invite'])
            <div class="bq-panel"><x-ui.empty :title="$emptyPeriod['title']" :description="$emptyPeriod['text']" icon="calendar">
                <x-slot:action>
                    @if ($activeFilters !== [])<x-ui.button :href="$clearFiltersUrl">Hapus filter</x-ui.button>
                    @elseif ($scheduleUrl && $emptyPeriod['action'])<x-ui.button :href="$scheduleUrl">{{ $emptyPeriod['action'] }}</x-ui.button>@endif
                </x-slot:action>
            </x-ui.empty></div>
        @elseif (! $hasEntries)
            <x-owner.first-time scene="ruang" :title="$emptyPeriod['title']" :description="$emptyPeriod['text']"
                :hints="[['calendar', 'Siapa datang jam berapa', 'Per layanan, per unit atau per minggu'], ['chart', 'Hari yang paling ramai', 'Garis di tiap tanggal berarti seberapa penuh'], ['plus', 'Jam yang masih kosong', 'Klik untuk mencatat booking']]">
                @if ($scheduleUrl)
                    <x-slot:action><x-ui.button variant="primary" :href="$scheduleUrl">{{ $emptyPeriod['action'] }}</x-ui.button></x-slot:action>
                @endif
            </x-owner.first-time>
        @elseif ($view === 'day')
            @include('owner.calendar.partials.day-view', ['day' => reset($days)])
        @else
            @include('owner.calendar.partials.'.$view.'-view')
        @endif
    </div>
</div>
@endsection

@push('dock')
    @include('owner.calendar.partials.slot-dock')
@endpush
