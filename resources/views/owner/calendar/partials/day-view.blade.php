@php
    $showNow = $date->toDateString() === $today;
    $dayParameters = ['view' => 'day', 'date' => $date->toDateString()] + array_diff_key($filters, ['kolom' => true]);
    $byTime = collect($day['slots'])->groupBy('start');
@endphp

@if ($day['closed'])
    <p class="flex items-center gap-3 rounded-bq-panel bg-bq-accent-bg px-5 py-3.5 text-bq-ink"><x-owner.icon name="lock" class="size-5 text-bq-warning" /><b>Hari ini tutup.</b> {{ $day['closed'] !== 'Tutup' ? $day['closed'] : '' }}</p>
@endif

{{-- Phone: the hours one below another --}}
<ol class="grid grid-cols-[minmax(0,1fr)] gap-3 md:hidden" aria-label="Jadwal menurut jam">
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
                    @foreach ($slot['bookings'] as $booking)
                        @include('owner.calendar.partials.booking', ['running' => $slot['running']])
                    @endforeach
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

{{-- From 768 px: one column per service or unit --}}
<div class="grid grid-cols-[minmax(0,1fr)] gap-4 max-md:hidden">
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2" role="toolbar" aria-label="Kolom dan tanggal">
        @if ($canViewUnits)
            <x-ui.segmented label="Kolom kalender" :selected="$unitMode ? 'unit' : 'service'" :options="[
                'service' => ['label' => 'Per layanan', 'key' => 'l', 'href' => route('owner.calendar', $dayParameters)],
                'unit' => ['label' => 'Per unit', 'key' => 'u', 'href' => route('owner.calendar', $dayParameters + ['kolom' => 'unit'])],
            ]" />
        @endif
        @include('owner.calendar.partials.date-nav')
        @if (count($dayGrid['options']) > 1)
            <x-ui.button class="ml-auto border-transparent shadow-bq-card" icon="filter" x-on:click="$dispatch('open-dialog', { id: 'calendar-service-columns', trigger: $el })">
                {{ $unitMode ? 'Unit' : 'Layanan' }} {{ count($dayGrid['columns']) }} dari {{ count($dayGrid['options']) }}
            </x-ui.button>
        @endif
    </div>
    <x-owner.inline-form id="calendar-service-columns" icon="layout" title="Kolom yang ditampilkan" description="Paling banyak 6 supaya nama tetap terbaca.">
        <form method="GET" action="{{ route('owner.calendar') }}" x-data="{ chosen: @js(array_map('strval', $dayGrid['selected'])) }" class="grid gap-4">
            <input type="hidden" name="view" value="day">
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">
            @foreach ($filters as $field => $value)
                <input type="hidden" name="{{ $field }}" value="{{ $value }}">
            @endforeach
            <div class="grid gap-2 @2xl/page:grid-cols-2">
                @foreach ($dayGrid['options'] as $column)
                    <label class="flex cursor-pointer items-center gap-3 rounded-bq-control bg-bq-background p-2.5 pr-4 has-checked:bg-bq-primary-light has-disabled:cursor-not-allowed has-disabled:opacity-60">
                        <x-ui.service-image :src="$column['picture']" class="size-10 rounded-bq-small" />
                        <span class="min-w-0 flex-1"><span class="block font-bold break-words text-bq-ink">{{ $column['name'] }}</span><span class="block text-bq-small text-bq-text-muted">{{ $column['note'] }}</span></span>
                        <input type="checkbox" name="columns[]" value="{{ $column['id'] }}" x-model="chosen" x-bind:disabled="chosen.length >= 6 && !chosen.includes($el.value)" class="size-5 accent-bq-primary">
                    </label>
                @endforeach
            </div>
            <div class="flex justify-end gap-2">
                <x-ui.button x-on:click="hide()">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary">Tampilkan</x-ui.button>
            </div>
        </form>
    </x-owner.inline-form>
    @if ($dayGrid['columns'] !== [])
        <x-ui.day-grid :columns="$dayGrid['columns']" :hours="$dayGrid['hours']" :breaks="$dayGrid['breaks']" :minutes="$dayGrid['minutes']" :now-offset="$dayGrid['nowOffset']" :now-label="str_replace(':', '.', $todayTime)" :block-tone="$blockTone" />
    @elseif (! $day['closed'])
        <div class="bq-panel"><x-ui.empty title="Belum ada jam buka di hari ini" :description="$unitMode ? 'Belum ada layanan yang memakai unit di hari ini.' : 'Pilih hari lain, atau atur jam buka.'" icon="calendar" /></div>
    @endif
</div>

@if ($day['bookings'] !== [])
    <section class="grid gap-2" aria-labelledby="outside-title">
        <h3 id="outside-title" class="font-bold text-bq-ink">Di luar slot yang tampil <span class="font-normal text-bq-text-muted">dibatalkan atau slotnya sudah tidak ada</span></h3>
        <div class="grid gap-2 @2xl/page:grid-cols-2 @4xl/page:grid-cols-3">
            @foreach ($day['bookings'] as $booking)
                @include('owner.calendar.partials.booking')
            @endforeach
        </div>
    </section>
@endif
