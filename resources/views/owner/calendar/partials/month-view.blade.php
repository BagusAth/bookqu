{{-- Bulan: every day fills up with its occupancy; what stands out is told beside it. A date opens its day. --}}
@php $dayUrl = fn (string $dayKey): string => route('owner.calendar', ['view' => 'day', 'date' => $dayKey] + $filters); @endphp
<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @5xl/page:grid-cols-[minmax(0,1fr)_19rem]">
    <section class="bq-panel p-2.5 sm:p-4" aria-label="Kalender bulan ini">
        <div class="grid grid-cols-7 gap-1 md:gap-2">
            @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $weekday)
                <span class="pb-1 text-center text-bq-small text-bq-text-muted"><span class="md:hidden">{{ substr($weekday, 0, 3) }}</span><span class="max-md:hidden">{{ $weekday }}</span></span>
            @endforeach
            @for ($offset = 0; $offset < $monthOffset; $offset++)
                <span aria-hidden="true"></span>
            @endfor
            @foreach ($days as $dayKey => $day)
                @php
                    $isToday = $dayKey === $today;
                    $isPlain = $day['closed'] === null && $day['total'] === 0 && $day['booked'] === 0;
                    $about = $day['label'].($isToday ? ', hari ini' : '').', '.($day['closed'] !== null ? 'tutup'.($day['closed'] !== 'Tutup' ? ': '.$day['closed'] : '') : ($day['total'] ? $day['occupied'].' dari '.$day['total'].' slot terisi' : 'belum ada jam')).($day['booked'] ? ', '.$day['booked'].' booking' : '');
                @endphp
                <a href="{{ $dayUrl($dayKey) }}" title="{{ $about }}" aria-label="{{ $about }}" @if ($isToday) aria-current="date" @endif
                    @class([
                        '@container relative min-w-0 overflow-clip rounded-bq-control p-1.5 text-bq-ink hover:outline-2 hover:-outline-offset-2 hover:outline-bq-primary md:p-2.5',
                        'min-h-13' => $isPlain || $day['closed'] !== null,
                        'min-h-15 md:min-h-24' => ! $isPlain && $day['closed'] === null,
                        'bg-bq-ink text-white!' => $day['closed'] !== null,
                        'bg-bq-surface' => ! $isPlain && $day['closed'] === null,
                        'outline-2 -outline-offset-2 outline-bq-primary' => $isToday,
                        'outline -outline-offset-1 outline-bq-border-strong' => ! $isToday && ! $isPlain && $day['closed'] === null,
                    ])>
                    @if ($day['closed'] === null && $day['occupancy'] > 0)<span aria-hidden="true" @class(['absolute inset-x-0 bottom-0 bg-bq-data-bg', 'm-0.5 rounded-b-[12px]' => $isToday]) style="height: {{ $day['occupancy'] }}%"></span>@endif
                    <span aria-hidden="true" class="relative block">
                        <span class="flex items-center justify-between gap-1"><span @class(['font-bq-display text-bq-section tabular-nums md:text-xl', 'font-bold' => ! $isPlain, 'font-medium text-bq-text-muted' => $isPlain && ! $isToday, 'text-bq-primary' => $isToday && $day['closed'] === null])>{{ $day['number'] }}</span>@if ($isToday)<span class="bq-today-dot"></span>@endif</span>
                        @if ($day['closed'] !== null)
                            <span class="-mx-1 block text-bq-small whitespace-nowrap md:mx-0">Tutup</span>
                            @if ($day['booked'])<b class="block text-bq-small">{{ $day['booked'] }}<span class="hidden @min-[4.75rem]:inline"> booking</span></b>@endif
                        @elseif (! $isPlain)
                            <b class="block text-bq-small md:mt-2.5">{{ $day['booked'] ?: '' }}<span class="hidden @min-[4.75rem]:inline">{{ $day['booked'] ? '' : '0' }} booking</span></b>
                            <span class="block text-bq-small whitespace-nowrap max-md:hidden">{{ $day['total'] ? $day['occupancy'].'%' : '' }}<span class="hidden @min-[4.75rem]:inline">{{ $day['total'] ? ' terisi' : 'Tanpa slot' }}</span></span>
                        @endif
                    </span>
                </a>
            @endforeach
        </div>
        <p class="flex flex-wrap items-center gap-x-5 gap-y-1 px-1 pt-3 text-bq-small text-bq-text-muted">
            <span><b class="text-bq-ink">Angka bawah</b>: jumlah booking</span>
            <span class="inline-flex items-center gap-2"><span aria-hidden="true" class="size-3.5 rounded-[4px] bg-bq-data-bg outline outline-bq-border-strong"></span>Seberapa penuh</span>
        </p>
    </section>

    <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @2xl/page:grid-cols-3 @5xl/page:grid-cols-[minmax(0,1fr)]">
        <section class="bq-panel h-full bg-bq-success-bg! p-4 sm:p-5" aria-label="Booking di {{ $monthSummary['month'] }}">
            <h3 class="font-semibold text-bq-ink">Booking di {{ $monthSummary['month'] }}</h3>
            <p class="font-bq-display text-[2.75rem] leading-13 font-bold text-bq-ink tabular-nums">{{ number_format($monthSummary['bookings'], 0, ',', '.') }}</p>
            <p class="text-bq-ink">{{ $monthSummary['text'] }}</p>
            @if ($activeFilters === [])<p class="mt-1 text-bq-small text-bq-text">Tidak termasuk yang dibatalkan atau waktu bayarnya habis.</p>@endif
        </section>
        @if ($monthSummary['busiest'] !== [])
            <section class="bq-panel h-full p-4 sm:p-5" aria-label="Hari paling penuh">
                <h3 class="text-bq-section text-bq-ink">Paling penuh</h3>
                <ol class="mt-1">
                    @foreach ($monthSummary['busiest'] as $busy)
                        <li><a href="{{ $dayUrl($busy['date']) }}" class="group flex min-h-11 items-center gap-3 rounded-bq-small" aria-label="{{ $busy['label'] }}, {{ $busy['occupancy'] }}% terisi, {{ $busy['booked'] }} booking">
                            <b class="w-7 font-bq-display text-xl text-bq-ink tabular-nums group-hover:text-bq-primary">{{ $busy['number'] }}</b>
                            <x-ui.fill-line :value="$busy['occupancy']" class="flex-1" />
                            <span class="shrink-0 text-right text-bq-small leading-4 text-bq-text-muted tabular-nums"><b class="block text-bq-body text-bq-ink">{{ $busy['occupancy'] }}%</b>{{ $busy['booked'] }} booking</span>
                        </a></li>
                    @endforeach
                </ol>
            </section>
        @endif
        @if ($monthSummary['empty'])
            <section class="bq-panel flex h-full gap-3.5 p-4 sm:p-5" aria-label="Hari tanpa jam">
                <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-bq-control bg-bq-primary-light text-bq-primary"><x-owner.icon name="clock" class="size-5" /></span>
                <div class="min-w-0"><h3 class="font-bold text-bq-ink">{{ $monthSummary['empty']['title'] }}</h3><p class="text-bq-small text-bq-text-muted">Hari tanpa slot tidak bisa dipesan.</p>
                    @if ($openSlotsUrl)<a href="{{ $openSlotsUrl }}" class="bq-link inline-flex min-h-11 items-center font-semibold">Buka slot</a>@endif</div>
            </section>
        @endif
    </div>
</div>
