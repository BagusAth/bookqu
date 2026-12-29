{{--
    Minggu: a row per service, a cell per day with its hours as a strip, the number of bookings and the free hours.
    A cell opens the names under its row. On a narrow page one day is chosen on top and its services stand below.
--}}
@php
    $dayUrl = fn (string $dayKey): string => route('owner.calendar', ['view' => 'day', 'date' => $dayKey] + $filters);
    $freeWord = ($filters['status'] ?? '') === 'blocked' ? 'ditutup' : 'kosong';
    $headNote = fn (string $dayKey, array $day): string => match (true) {
        $day['closed'] !== null => 'Tutup',
        // A filter on one state leaves nothing to say about the other hours of the day.
        $freeWord === 'ditutup' => $day['total'].' slot ditutup',
        ($filters['status'] ?? 'available') !== 'available' => '',
        $day['total'] === 0 => $activeFilters === [] ? 'Belum ada jam' : 'Tidak ada',
        $day['free'] > 0 => $day['free'].' slot kosong',
        $day['occupancy'] === 100 => 'Penuh',
        default => $dayKey < $today ? 'Sudah lewat' : 'Tidak ada slot kosong',
    };
    $cellNote = fn (array $cell, array $day): string => match (true) {
        $cell['count'] > 0 => $cell['count'].' booking',
        $cell['bookings'] !== [] => implode(', ', array_filter([
            ($cancelled = count(array_filter($cell['bookings'], fn (array $booking): bool => $booking['state'] === 'cancelled'))) ? $cancelled.' dibatalkan' : '',
            ($unpaid = count($cell['bookings']) - $cancelled) ? $unpaid.' waktu bayar habis' : '',
        ])),
        $day['closed'] !== null => 'Tutup',
        $activeFilters !== [] && ! $cell['open'] => 'Tidak ada',
        $cell['open'] => 'Belum ada booking',
        default => 'Tidak buka',
    };
    $cellLabel = fn (array $row, string $dayKey, array $cell): string => $row['name'].', '.$days[$dayKey]['label'].', '.$cellNote($cell, $days[$dayKey]).($cell['freeLabel'] ? ', '.$cell['freeLabel'].' '.$freeWord : '');
    $openDay = isset($days[$date->toDateString()]) ? $date->toDateString() : array_key_first($days);
@endphp
<section class="bq-panel overflow-clip @max-2xl/page:hidden" aria-label="Minggu ini per layanan" x-data="{ open: '' }" x-on:keydown.escape="open = ''">
    <div class="bq-week-row sticky top-bq-topbar z-20 border-b border-bq-border bg-bq-surface">
        <span></span>
        @foreach ($days as $dayKey => $day)
            @php $isToday = $dayKey === $today; @endphp
            <a href="{{ $dayUrl($dayKey) }}" aria-label="{{ $day['label'] }}, {{ $day['booked'] }} booking, {{ $headNote($dayKey, $day) ?: 'sesuai filter' }}, lihat harinya" title="{{ $day['label'] }}{{ $day['closed'] !== null ? ', tutup: '.$day['closed'] : ($day['total'] ? ', '.$day['occupancy'].'% terisi' : '') }}" @if ($isToday) aria-current="date" @endif
                @class(['min-w-0 border-l border-bq-border px-2.5 py-3 leading-tight hover:text-bq-primary', 'bg-bq-primary-light' => $isToday])>
                <span @class(['block truncate text-bq-ink', 'font-bold' => $isToday])>{{ $isToday ? 'Hari ini' : \Illuminate\Support\Str::substr($day['label'], 0, 3) }}</span>
                <b @class(['block font-bq-display text-[1.625rem] leading-7.5', 'text-bq-primary' => $isToday, 'text-bq-ink' => ! $isToday])>{{ $day['number'] }}</b>
                <span class="block text-bq-small text-bq-text-muted">{{ $day['booked'] }} booking</span>
                <span @class(['block text-bq-small', 'font-semibold text-bq-primary' => $day['free'] > 0 && $day['closed'] === null, 'text-bq-text-muted' => $day['free'] === 0 || $day['closed'] !== null])>{{ $headNote($dayKey, $day) }}</span>
            </a>
        @endforeach
    </div>
    @foreach ($weekGrid['rows'] as $row)
        <div @class(['bq-week-row', 'border-t border-bq-border' => ! $loop->first])>
            <div class="flex min-w-0 items-center gap-2.5 py-2.5 pr-2 pl-4">
                <x-ui.service-image :src="$row['picture']" class="size-9 rounded-bq-small @max-4xl/page:hidden" />
                <span class="min-w-0"><b class="line-clamp-3 leading-4.25 break-words text-bq-ink" title="{{ $row['name'] }}">{{ $row['name'] }}</b><span class="block truncate text-bq-small text-bq-text-muted">{{ $row['note'] }}</span></span>
            </div>
            @foreach ($row['cells'] as $dayKey => $cell)
                @php $key = $row['id'].'-'.$dayKey; $isToday = $dayKey === $today; @endphp
                @if ($cell['items'] === [])
                    <div @class(['bq-week-cell', 'bq-week-today' => $isToday])>@include('owner.calendar.partials.week-strip')<span class="mt-1.5 block text-bq-small leading-4 text-bq-text-muted">{{ $cellNote($cell, $days[$dayKey]) }}</span></div>
                @else
                    <button type="button" @class(['bq-week-cell', 'bq-week-today' => $isToday]) data-week-cell="{{ $key }}" aria-label="{{ $cellLabel($row, $dayKey, $cell) }}" aria-expanded="false" x-bind:aria-expanded="open === '{{ $key }}'" aria-controls="week-{{ $row['id'] }}"
                        x-on:click="open = open === '{{ $key }}' ? '' : '{{ $key }}'">
                        @include('owner.calendar.partials.week-strip')
                        <span class="mt-1.5 block text-bq-small leading-4 text-bq-text-muted">{{ $cellNote($cell, $days[$dayKey]) }}</span>
                        @if ($cell['freeLabel'])<span class="block text-bq-small leading-4 font-semibold text-bq-primary">{{ $cell['freeLabel'] }} {{ $freeWord }}</span>@endif
                    </button>
                @endif
            @endforeach
        </div>
        <div id="week-{{ $row['id'] }}">
            @foreach ($row['cells'] as $dayKey => $cell)
                @continue($cell['items'] === [])
                <template x-if="open === '{{ $row['id'].'-'.$dayKey }}'">
                    <div class="grid gap-3 border-t border-bq-border bg-bq-background px-4 pt-3 pb-4">
                        <div class="flex items-center justify-between gap-4">
                            <h3 class="font-bold text-bq-ink">{{ $row['name'] }}, {{ $days[$dayKey]['label'] }}</h3>
                            <a class="bq-link shrink-0" href="{{ $dayUrl($dayKey) }}">Lihat harinya</a>
                        </div>
                        @include('owner.calendar.partials.week-cell')
                    </div>
                </template>
            @endforeach
        </div>
    @endforeach
    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-bq-border px-4 py-3 text-bq-small text-bq-ink">
        @include('owner.calendar.partials.week-legend')
        @if ($weekGrid['idle'] !== [] && array_diff_key($filters, ['kolom' => true]) === [])
            <span class="text-bq-text-muted">Tanpa jam minggu ini: {{ implode(', ', $weekGrid['idle']) }}</span>
        @endif
    </div>
</section>

<div class="grid grid-cols-[minmax(0,1fr)] gap-3 @2xl/page:hidden" x-data="{ day: @js($openDay), open: '' }">
    <div class="grid grid-cols-7 gap-1" role="group" aria-label="Pilih hari">
        @foreach ($days as $dayKey => $day)
            <button type="button" data-week-day="{{ $dayKey }}" aria-label="{{ $day['label'] }}, {{ $day['booked'] }} booking, {{ $headNote($dayKey, $day) ?: 'sesuai filter' }}" x-bind:aria-pressed="day === '{{ $dayKey }}'" x-on:click="day = '{{ $dayKey }}'; open = ''"
                class="grid min-w-0 cursor-pointer justify-items-center rounded-bq-control py-2 text-bq-small shadow-bq-card" x-bind:class="day === '{{ $dayKey }}' ? 'bq-date-on' : 'bg-bq-surface text-bq-text-muted'">
                <span class="inline-flex items-center gap-1">@if ($dayKey === $today)<span aria-hidden="true" class="bq-today-dot"></span>@endif{{ \Illuminate\Support\Str::substr($day['label'], 0, 3) }}</span>
                <b class="font-bq-display text-bq-figure-medium text-bq-ink">{{ $day['number'] }}</b>
                <span @class(['font-semibold text-bq-primary' => $day['free'] > 0 && $day['closed'] === null])>{{ $day['closed'] !== null ? 'Tutup' : ($day['free'] > 0 ? $day['free'].' slot' : ($day['total'] && $day['occupancy'] === 100 ? 'Penuh' : '–')) }}</span>
            </button>
        @endforeach
    </div>
    @foreach ($days as $dayKey => $day)
        <section class="bq-panel overflow-clip" aria-label="{{ $day['label'] }}" x-show="day === '{{ $dayKey }}'" @if ($dayKey !== $openDay) x-cloak @endif>
            <div class="flex items-center justify-between gap-3 border-b border-bq-border px-4 py-2.5">
                <h3 class="min-w-0"><span class="flex flex-wrap items-center gap-x-2.5 gap-y-1"><b class="text-bq-section text-bq-ink">{{ $day['label'] }}</b>@if ($dayKey === $today)<span class="rounded-bq-small bg-bq-accent px-2 py-0.5 text-bq-small font-bold text-bq-ink tabular-nums">{{ now()->format('H.i') }} sekarang</span>@endif</span><span class="block text-bq-small text-bq-text-muted">{{ $day['booked'] }} booking{{ ($note = $headNote($dayKey, $day)) !== '' ? ', '.mb_strtolower($note) : '' }}{{ $day['closed'] !== null && $day['closed'] !== 'Tutup' ? ': '.$day['closed'] : '' }}</span></h3>
                <a class="bq-link inline-flex min-h-11 shrink-0 items-center" href="{{ $dayUrl($dayKey) }}">Lihat harinya</a>
            </div>
            @php $dayRows = array_filter($weekGrid['rows'], fn (array $row): bool => $row['cells'][$dayKey]['items'] !== []); @endphp
            @if ($dayRows !== [])
                <div class="px-4 pt-3" aria-hidden="true"><div class="relative h-4.5 text-bq-small text-bq-text-muted tabular-nums">@foreach ($weekGrid['ticks'] as $tick)<span @class(['absolute', '-translate-x-1/2' => ! $loop->first]) style="left: {{ $tick['left'] }}%">{{ $tick['label'] }}</span>@endforeach</div></div>
            @endif
            @forelse ($dayRows as $row)
                @php $cell = $row['cells'][$dayKey]; $key = $row['id'].'-'.$dayKey; @endphp
                <div @class(['border-t border-bq-border' => ! $loop->first])>
                    <button type="button" class="grid w-full cursor-pointer gap-2 px-4 py-3 text-left" aria-label="{{ $cellLabel($row, $dayKey, $cell) }}" x-bind:aria-expanded="open === '{{ $key }}'" x-on:click="open = open === '{{ $key }}' ? '' : '{{ $key }}'">
                        <span class="flex items-center gap-3">
                            <x-ui.service-image :src="$row['picture']" class="size-9 rounded-bq-small" />
                            <span class="min-w-0 flex-1"><b class="block break-words text-bq-ink">{{ $row['name'] }}</b><span class="flex flex-wrap justify-between gap-x-3 text-bq-small text-bq-text-muted"><span>{{ $cellNote($cell, $day) }}</span>@if ($cell['freeLabel'])<span class="font-semibold text-bq-primary">{{ $cell['freeLabel'] }} {{ $freeWord }}</span>@endif</span></span>
                            <span class="shrink-0 transition-transform" x-bind:class="{ 'rotate-180': open === '{{ $key }}' }"><x-owner.icon name="chevron-down" class="size-4.5" /></span>
                        </span>
                        @include('owner.calendar.partials.week-line', ['isToday' => $dayKey === $today])
                    </button>
                    <template x-if="open === '{{ $key }}'"><div class="px-4 pb-4">@include('owner.calendar.partials.week-cell')</div></template>
                </div>
            @empty
                <p class="px-4 py-3 text-bq-text-muted">Belum ada booking atau jam kosong.</p>
            @endforelse
        </section>
    @endforeach
    @include('owner.calendar.partials.week-legend')
</div>
