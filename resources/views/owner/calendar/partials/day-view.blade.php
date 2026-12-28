@php
    $showNow = $date->toDateString() === $today;
    $dayParameters = ['view' => 'day', 'date' => $date->toDateString()] + array_diff_key($filters, ['kolom' => true]);
    // Today on a phone starts at now: what is over and needs nothing any more is folded, with its number.
    $isDone = fn (array $slot): bool => $showNow && $slot['ended'] && $slot['bookings'] !== [] && in_array($slot['blockState'], ['done', 'off', 'cancelled', 'lapsed'], true);
    [$doneSlots, $openSlots] = collect($day['slots'])->partition($isDone);
    $doneBookings = $doneSlots->pluck('bookings')->flatten(1);
    $doneText = collect(['done' => 'selesai', 'off' => 'tidak datang', 'cancelled' => 'dibatalkan', 'lapsed' => 'waktu bayar habis'])
        ->map(fn (string $word, string $state): ?string => ($count = $doneBookings->where('state', $state)->count()) ? $count.' '.$word : null)->filter()->implode(', ');
    $byTime = $openSlots->groupBy('start');
@endphp

@if ($day['closed'])
    <p class="flex items-center gap-3 rounded-bq-panel bg-bq-accent-bg px-5 py-3.5 text-bq-ink"><x-owner.icon name="lock" class="size-5 text-bq-warning" /><b>{{ $showNow ? 'Hari ini tutup.' : 'Tutup, '.str_replace(',', '', $day['label']).'.' }}</b> {{ $day['closed'] !== 'Tutup' ? $day['closed'] : '' }}</p>
@endif

{{-- Phone: the hours one below another --}}
<ol class="grid grid-cols-[minmax(0,1fr)] gap-3 md:hidden" aria-label="Jadwal menurut jam">
    @if ($doneSlots->isNotEmpty())
        <li><details class="group" data-calendar-done>
            <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 rounded-bq-control bg-bq-surface-2 px-4 py-2"><b class="min-w-0 text-bq-ink">{{ $doneText }}</b><span class="shrink-0 font-semibold text-bq-primary"><span class="group-open:hidden">Lihat</span><span class="hidden group-open:inline">Tutup</span></span></summary>
            <ol class="mt-3 grid grid-cols-[minmax(0,1fr)] gap-3">
                @foreach ($doneSlots->groupBy('start') as $time => $slots)
                    <li class="grid grid-cols-[3.25rem_minmax(0,1fr)] gap-2">
                        <h3 class="bq-num pt-2.5 font-bq-display text-bq-section font-bold text-bq-ink">{{ str_replace(':', '.', $time) }}</h3>
                        <div class="grid min-w-0 grid-cols-[minmax(0,1fr)] gap-2">
                            @foreach ($slots as $slot)
                                @if ($slot['capacity'] !== null)
                                    @include('owner.calendar.partials.class-card')
                                @else
                                    @foreach ($slot['bookings'] as $booking)
                                        @include('owner.calendar.partials.booking')
                                    @endforeach
                                @endif
                            @endforeach
                        </div>
                    </li>
                @endforeach
            </ol>
        </details></li>
    @endif
    @php $nowShown = false; @endphp
    @foreach ($byTime as $time => $slots)
        @php
            $free = $slots->filter(fn ($slot) => $slot['bookings'] === [] && $slot['state'] === 'Tersedia' && ($slot['walkIn'] || $slot['edit']));
            $unbookable = $slots->filter(fn ($slot) => $slot['bookings'] === [] && $slot['state'] !== 'Tersedia' && $slot['edit']);
            $booked = $slots->filter(fn ($slot) => $slot['bookings'] !== []);
        @endphp
        @if ($showNow && ! $nowShown && $time > $todayTime)
            @php $nowShown = true; @endphp
            <li class="flex items-center gap-2"><span class="bq-num rounded-bq-small bg-bq-accent px-2.5 py-1 text-bq-small font-bold text-bq-ink">{{ str_replace(':', '.', $todayTime) }} sekarang</span><span aria-hidden="true" class="h-0.5 flex-1 rounded-full bg-bq-accent"></span></li>
        @endif
        @continue($booked->isEmpty() && $free->isEmpty() && $unbookable->isEmpty())
        <li class="grid grid-cols-[3.25rem_minmax(0,1fr)] gap-2">
            <h3 class="bq-num pt-2.5 font-bq-display text-bq-section font-bold text-bq-ink">{{ str_replace(':', '.', $time) }}</h3>
            <div class="grid min-w-0 grid-cols-[minmax(0,1fr)] gap-2">
                @foreach ($booked as $slot)
                    @if ($slot['capacity'] !== null)
                        @include('owner.calendar.partials.class-card')
                    @else
                        @foreach ($slot['bookings'] as $booking)
                            @include('owner.calendar.partials.booking')
                        @endforeach
                    @endif
                @endforeach
                @if ($free->isNotEmpty() || $unbookable->isNotEmpty())
                    <details class="group">
                        <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 px-2 font-semibold {{ $free->isEmpty() ? 'text-bq-text-muted' : 'text-bq-primary' }}"><x-owner.icon name="chevron-down" class="size-4.5 shrink-0 transition-transform group-open:rotate-180" /><span>{{ $free->isEmpty() ? $unbookable->count().' layanan tidak bisa dipesan' : $free->count().' layanan '.($booked->isEmpty() ? '' : 'masih ').'kosong' }}@if ($free->isNotEmpty() && $unbookable->isNotEmpty())<span class="font-normal text-bq-text-muted">, {{ $unbookable->count() }} tidak bisa dipesan</span>@endif</span></summary>
                        <div class="grid grid-cols-[minmax(0,1fr)] gap-2">
                            @foreach ($free->concat($unbookable) as $slot)
                                <button type="button" class="flex min-h-13 items-center gap-3 rounded-bq-control border px-2.5 py-2 text-left {{ $slot['state'] === 'Tersedia' ? 'border-bq-border-strong bg-bq-surface' : 'border-bq-border bg-bq-surface-2' }}"
                                    data-calendar-slot-id="{{ $slot['id'] }}" data-calendar-slot="{{ \Illuminate\Support\Js::encode($slot) }}"
                                    x-on:click="$dispatch('open-calendar-slot', { slot: JSON.parse($el.dataset.calendarSlot), trigger: $el })">
                                    <x-ui.service-image :src="$slot['picture']" class="size-9 rounded-bq-small" />
                                    <span class="min-w-0 flex-1"><span class="block truncate font-semibold text-bq-ink" title="{{ $slot['service'] }}">{{ $slot['service'] }}</span><span class="block text-bq-small text-bq-text-muted">{{ $slot['closed'] ? 'Ditutup' : ($slot['reason'] ?? $slot['price']) }}</span></span>
                                    <span class="shrink-0 font-semibold text-bq-primary">{{ $slot['walkIn'] ? 'Catat' : 'Kelola' }}</span>
                                </button>
                            @endforeach
                        </div>
                    </details>
                @endif
            </div>
        </li>
    @endforeach
</ol>

{{-- From 768 px: one row per service or unit, every one of them --}}
<div class="grid grid-cols-[minmax(0,1fr)] gap-4 max-md:hidden">
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2" role="toolbar" aria-label="Baris dan tanggal">
        @if ($canViewUnits && ($day['closed'] === null || $day['slots'] !== []))
            <x-ui.segmented label="Baris kalender" :selected="$unitMode ? 'unit' : 'service'" :options="[
                'service' => ['label' => 'Per layanan', 'key' => 'l', 'href' => route('owner.calendar', $dayParameters)],
                'unit' => ['label' => 'Per unit', 'key' => 'u', 'href' => route('owner.calendar', $dayParameters + ['kolom' => 'unit'])],
            ]" />
        @endif
        @include('owner.calendar.partials.date-nav')
    </div>
    @if ($dayGrid['rows'] !== [])
        @php
            $rowWord = $unitMode ? 'unit' : 'layanan';
            $shownBookings = array_sum($dayGrid['states']);
            $complete = array_diff_key($filters, ['kolom' => true]) === [] && $withoutRow === 0;
            $stateNames = ['now' => 'berlangsung', 'paid' => $showNow ? 'berikutnya' : 'terkonfirmasi', 'due' => 'belum ditutup', 'pending' => 'menunggu bayar', 'done' => 'selesai', 'off' => 'tidak datang', 'cancelled' => 'dibatalkan', 'lapsed' => 'waktu bayar habis'];
        @endphp
        <section class="bq-panel overflow-clip" aria-labelledby="day-grid-title">
            <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 border-b border-bq-border px-5 py-3.5">
                <h3 id="day-grid-title" class="text-bq-section text-bq-ink">{{ $shownBookings ? $shownBookings.' booking' : 'Belum ada booking' }} di {{ count($dayGrid['rows']) }} {{ $rowWord }} <span class="text-bq-body font-normal text-bq-text-muted">{{ $complete ? 'semua '.$rowWord.' tampil' : ($withoutRow ? '' : 'sesuai filter') }}</span></h3>
                @if ($withoutRow)
                    <a class="bq-link" href="{{ route('owner.calendar', $dayParameters) }}">{{ $withoutRow }} booking lain tanpa unit, lihat per layanan</a>
                @elseif ($complete && $dayGrid['idle'] !== [])
                    <p class="text-bq-text-muted" title="{{ implode(', ', $dayGrid['idle']) }}">{{ count($dayGrid['idle']) > 2 ? count($dayGrid['idle']).' '.$rowWord : implode(' dan ', $dayGrid['idle']) }} tanpa jam di hari ini</p>
                @endif
            </div>
            @if ($dayGrid['states'] !== [])
                <ul class="flex flex-wrap items-center gap-x-6 gap-y-1 px-5 pt-3" aria-label="Booking menurut status">
                    @foreach ($dayGrid['states'] as $state => $count)
                        <li @class(['inline-flex items-center gap-2', 'text-bq-ink' => ! in_array($state, ['done', 'off', 'cancelled', 'lapsed'], true), 'text-bq-text-muted' => in_array($state, ['done', 'off', 'cancelled', 'lapsed'], true)])><span aria-hidden="true" class="bq-state-key bq-block-{{ $state }}"></span><b class="bq-num font-bq-display text-bq-figure-medium">{{ $count }}</b>{{ $stateNames[$state] }}</li>
                    @endforeach
                </ul>
            @endif
            <x-ui.day-grid class="pb-4" :rows="$dayGrid['rows']" :hours="$dayGrid['hours']" :breaks="$dayGrid['breaks']" :minutes="$dayGrid['minutes']" :hour-width="$dayGrid['hourWidth']" :now-offset="$dayGrid['nowOffset']" :now-label="str_replace(':', '.', $todayTime)" :block-tone="$blockTone" />
        </section>
    @elseif ($unitMode && $day['slots'] !== [])
        <div class="bq-panel"><x-ui.empty :title="$withoutRow ? $withoutRow.' booking tidak memakai unit' : 'Layanan yang buka tidak memakai unit'" description="Lihat per layanan untuk semua jam dan booking." icon="calendar">
            <x-slot:action><x-ui.button :href="route('owner.calendar', $dayParameters)">Lihat per layanan</x-ui.button></x-slot:action>
        </x-ui.empty></div>
    @elseif (! $day['closed'])
        <div class="bq-panel"><x-ui.empty title="Tidak ada jam di hari ini" description="Booking di bawah tidak punya jam di jadwal lagi." icon="calendar" /></div>
    @endif
</div>

@if ($day['bookings'] !== [])
    <section class="grid gap-2" aria-labelledby="outside-title">
        <h3 id="outside-title" class="font-bold text-bq-ink">Di luar slot yang tampil <span class="font-normal text-bq-text-muted">dibatalkan, waktu bayar habis, atau slotnya sudah tidak ada</span></h3>
        <div class="grid gap-2 @2xl/page:grid-cols-2 @4xl/page:grid-cols-3">
            @foreach ($day['bookings'] as $booking)
                @include('owner.calendar.partials.booking')
            @endforeach
        </div>
    </section>
@endif
