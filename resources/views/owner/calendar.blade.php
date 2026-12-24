@extends('layouts.owner-layout')

@section('title', 'Kalender')

{{--
    Kalender (owner-portal.md §8.3), Variation 4: how full each day is, then the day by service or unit, the week
    or the month. A booking opens in the dock beside the grid; a slot does too. Filters open in their place.
--}}

@php
    $topbarPrimary = $hasEntries;
    $activeCalendarFilters = count(array_diff_key($filters, ['kolom' => true]));
    $viewOptions = collect($views)->mapWithKeys(fn ($label, $key) => [$key => ['label' => $label, 'key' => ['day' => 'h', 'week' => 'm', 'month' => 'b'][$key], 'href' => route('owner.calendar', ['view' => $key, 'date' => $date->toDateString()] + $filters)]])->all();
    // One fill per state, the same in the grid, the week and on a phone.
    $blockTone = fn (array $booking, bool $running = false): string => match (true) {
        $booking['status'] === 'pending' => 'bq-block-pending',
        in_array($booking['status'], ['cancelled', 'no_show'], true) => 'bq-block-off',
        $running => 'bq-block-now',
        $booking['toClose'] => 'bq-block-due',
        $booking['status'] === 'completed' => 'bq-block-done',
        default => '',
    };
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
        <x-ui.button icon="filter" icon-only class="border-transparent shadow-bq-card" :aria-label="'Filter'.($activeCalendarFilters ? ', '.$activeCalendarFilters.' aktif' : '')" x-on:click="$dispatch('open-dialog', { id: 'calendar-filter', trigger: $el })" />
    </div>
    <h2 class="sr-only">{{ $view === 'day' ? 'Jadwal Harian · ' : '' }}{{ $dateLabel }}</h2>

    <x-owner.inline-form id="calendar-filter" title="Filter kalender">
        @include('owner.partials.calendar.controls')
    </x-owner.inline-form>

    <div data-calendar-results class="grid grid-cols-[minmax(0,1fr)] gap-4">
        <div @class(['flex flex-wrap items-center gap-2', 'md:hidden' => $view === 'day' && $hasEntries]) role="toolbar" aria-label="Tanggal">
            @include('owner.partials.calendar.date-nav')
        </div>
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
        @if (! $hasEntries)
            <x-owner.first-time scene="ruang" title="Belum ada jam buka di periode ini" description="Atur jam buka sekali. Slot lalu terbuka otomatis setiap minggu dan pelanggan bisa memilih jamnya."
                :hints="[['calendar', 'Siapa datang jam berapa', 'Per layanan, per unit atau per minggu'], ['chart', 'Hari yang paling ramai', 'Garis di tiap tanggal berarti seberapa penuh'], ['plus', 'Jam yang masih kosong', 'Klik untuk mencatat booking']]">
                @if ($scheduleUrl)
                    <x-slot:action><x-ui.button variant="primary" :href="$scheduleUrl">Atur jam buka</x-ui.button></x-slot:action>
                @endif
            </x-owner.first-time>
        @elseif ($view === 'day')
            @include('owner.partials.calendar.day-view', ['day' => reset($days)])
        @else
            @include('owner.partials.calendar.range-view')
        @endif
        @if ($hasEntries && $view !== 'month')
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-bq-small text-bq-ink">
                <x-owner.block-legend :states="['now' => 'Berlangsung', 'paid' => 'Terkonfirmasi', 'due' => 'Belum ditutup', 'pending' => 'Menunggu bayar', 'done' => 'Selesai', 'off' => 'Dibatalkan atau tidak datang'] + ($view === 'day' ? ['blocked' => 'Tidak bisa dipesan'] : [])" />
            </div>
        @endif
    </div>
</div>
@endsection

@push('dock')
    @include('owner.partials.calendar.slot-dock')
@endpush
