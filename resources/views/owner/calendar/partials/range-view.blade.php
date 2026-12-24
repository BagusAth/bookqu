@if ($view === 'month')
    <section class="bq-panel p-2.5 sm:p-5" aria-label="Kalender bulan ini">
        <div class="grid grid-cols-7 gap-1 md:gap-2">
            @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $weekday)
                <span class="pb-1 text-center text-bq-small text-bq-text-muted md:pl-2 md:text-left"><span class="md:hidden">{{ substr($weekday, 0, 3) }}</span><span class="max-md:hidden">{{ $weekday }}</span></span>
            @endforeach
            @for ($offset = 0; $offset < $monthOffset; $offset++)
                <span aria-hidden="true"></span>
            @endfor
            @foreach ($days as $dayKey => $day)
                @php $isToday = $dayKey === $today; @endphp
                <a href="{{ route('owner.calendar', ['view' => 'day', 'date' => $dayKey] + $filters) }}"
                    title="{{ $day['label'] }}, {{ $day['occupied'] }} dari {{ count($day['slots']) }} slot terisi{{ $day['closed'] ? ', '.$day['closed'] : '' }}"
                    @if ($isToday) aria-current="date" @endif
                    @class([
                        'grid min-h-13 min-w-0 content-between gap-1 rounded-bq-control p-2 hover:ring-2 hover:ring-bq-primary md:min-h-22 md:p-3',
                        'text-bq-ink',
                        'ring-2 ring-bq-primary' => $isToday,
                        'bg-bq-surface-2' => $day['closed'] || $day['total'] === 0,
                        'bg-bq-data-soft' => ! $day['closed'] && $day['total'] > 0 && $day['occupancy'] < 25,
                        'bg-bq-heat-1' => ! $day['closed'] && $day['occupancy'] >= 25 && $day['occupancy'] < 50,
                        'bg-bq-heat-2' => ! $day['closed'] && $day['occupancy'] >= 50 && $day['occupancy'] < 80,
                        'bg-bq-heat-3' => ! $day['closed'] && $day['occupancy'] >= 80,
                    ])>
                    <span class="flex items-center gap-1.5"><span class="bq-num font-bq-display text-bq-section font-bold">{{ $day['number'] }}</span>@if ($isToday)<span aria-hidden="true" class="bq-today-dot"></span>@endif</span>
                    <span class="sr-only">{{ $day['label'] }}, {{ $day['closed'] ? 'tutup' : $day['occupied'].' dari '.count($day['slots']).' slot terisi' }}</span>
                    <span aria-hidden="true" class="truncate text-bq-small max-md:hidden">{{ $day['closed'] ? ($day['closed'] === 'Tutup' ? 'Tutup' : $day['closed']) : ($day['total'] ? $day['occupancy'].'% terisi' : 'Belum ada jam') }}</span>
                    <span aria-hidden="true" class="bq-num text-xs md:hidden">{{ $day['closed'] ? 'Tutup' : ($day['total'] ? $day['occupancy'].'%' : '') }}</span>
                </a>
            @endforeach
        </div>
        <p class="mt-4 text-bq-small text-bq-text-muted">Makin pekat, makin penuh. Klik tanggal untuk melihat harinya.</p>
    </section>
@else
    <div class="grid items-stretch gap-2.5 max-md:gap-3 @2xl/page:grid-cols-7">
        @foreach ($days as $dayKey => $day)
            @php $isToday = $dayKey === $today; @endphp
            <section @class(['min-w-0 rounded-bq-panel bg-bq-surface p-2.5 shadow-bq-card', 'ring-2 ring-bq-primary' => $isToday])>
                <h3>
                    <a class="block rounded-bq-control px-1 pb-2.5 hover:text-bq-primary" href="{{ route('owner.calendar', ['view' => 'day', 'date' => $dayKey] + $filters) }}" aria-label="{{ $day['label'] }}, lihat harinya">
                        <span class="flex items-baseline justify-between gap-1"><b class="inline-flex items-center gap-1.5 text-bq-ink">@if ($isToday)<span aria-hidden="true" class="bq-today-dot"></span>@endif{{ \Illuminate\Support\Str::of($day['label'])->substr(0, 3) }} {{ $day['number'] }}</b><span class="bq-num text-bq-small text-bq-text-muted">{{ $day['closed'] ? 'Tutup' : ($day['total'] ? $day['occupancy'].'%' : '') }}</span></span>
                        <x-ui.fill-line :value="$day['occupancy']" :soft="! $isToday" class="mt-1.5 !h-1" />
                    </a>
                </h3>
                <ul class="grid gap-1.5">
                    @foreach ($day['weekBookings'] as $booking)
                        <li>
                            <button type="button" class="bq-block bq-week-block {{ $blockTone($booking, $booking['running']) }}" title="{{ $booking['customer'] }}, {{ $booking['service'] }}{{ $booking['staff'] ? ', '.$booking['staff'] : '' }}, {{ $booking['statusLabel'] }}"
                                data-booking-panel-url="{{ $booking['url'] }}"
                                x-on:click="$dispatch('open-booking-panel', { url: $el.dataset.bookingPanelUrl, trigger: $el })">
                                <b class="bq-num">{{ str_replace(':', '.', $booking['time']) }}<span class="sr-only">, {{ $booking['statusLabel'] }}</span></b>
                                <span>{{ $booking['customer'] }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
                @if ($day['weekBookings'] === [])
                    <p @class(['px-2 text-bq-small text-bq-text-muted @2xl/page:text-center', 'py-3' => ! $day['closed'], 'grid content-center rounded-bq-control bg-bq-surface-2 py-3 @2xl/page:min-h-40' => $day['closed']])>@if ($day['closed'])<span>Tutup</span>@if ($day['closed'] !== 'Tutup')<span>{{ $day['closed'] }}</span>@endif @else Belum ada booking @endif</p>
                @endif
            </section>
        @endforeach
    </div>
@endif
