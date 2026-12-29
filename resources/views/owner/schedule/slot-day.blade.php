{{-- Slot on a phone where the business has classes: choose a day, then every service with the hours that are booked and its seats. --}}
<div class="grid grid-cols-[minmax(0,1fr)] gap-3 @min-[44rem]/page:hidden" x-data="{ seatDay: @js($openDay) }">
    <div class="grid grid-cols-7 gap-1" role="group" aria-label="Pilih hari">
        @foreach ($matrix['days'] as $day)
            <button type="button" aria-label="{{ $day['full'] }}, {{ $day['closed'] !== null ? 'tutup' : $day['people'].' peserta' }}" x-bind:aria-pressed="seatDay === '{{ $day['date'] }}'" x-on:click="seatDay = '{{ $day['date'] }}'"
                class="grid min-w-0 cursor-pointer justify-items-center rounded-bq-control py-2 text-bq-small shadow-bq-card" x-bind:class="seatDay === '{{ $day['date'] }}' ? 'bq-date-on' : 'bg-bq-surface text-bq-text-muted'">
                <span class="inline-flex items-center gap-1">@if ($day['today'])<span aria-hidden="true" class="bq-today-dot"></span>@endif{{ $day['weekday'] }}</span>
                <b class="font-bq-display text-bq-figure-medium text-bq-ink">{{ $day['number'] }}</b>
                <span class="tracking-tight whitespace-nowrap max-[22.5rem]:text-xs max-[22.5rem]:tracking-tighter">{{ $day['closed'] !== null ? 'Tutup' : ($day['people'] > 0 ? $day['people'].' org' : '–') }}</span>
            </button>
        @endforeach
    </div>
    @foreach ($matrix['rows'] as $row)
        @continue(! $row['empty'])
        <div class="bq-rows flex items-center gap-2.5 bg-bq-warning-bg! px-4 py-3">
            <x-ui.service-image :src="$row['picture']" class="size-11 rounded-bq-control" />
            <span class="min-w-0 flex-1"><b class="block break-words text-bq-ink">{{ $row['name'] }}</b><span class="block text-bq-small text-bq-ink">{{ ucfirst($row['runway']) }}</span></span>
            @if ($firstDay)<x-ui.button :aria-label="'Buka slot '.$row['name']" x-on:click="$dispatch('open-dialog', { id: 'slot-bulk', service: {{ $row['id'] }}, from: '{{ $firstDay }}', until: '{{ $matrix['until'] }}', trigger: $el })">Buka slot</x-ui.button>@endif
        </div>
    @endforeach
    @foreach ($matrix['days'] as $day)
        @php $sessions = collect($matrix['rows'])->sum(fn (array $row): int => count(array_filter($row['cells'][$day['date']] ?? [], $isTaken))); @endphp
        <section class="grid grid-cols-[minmax(0,1fr)] gap-3" aria-label="{{ $day['full'] }}" x-show="seatDay === '{{ $day['date'] }}'" @if ($day['date'] !== $openDay) x-cloak @endif>
            <h3 class="px-1"><b class="block text-bq-section text-bq-ink">{{ $day['full'] }}</b><span class="text-bq-text-muted">{{ $day['closed'] !== null ? 'Tutup: '.$day['closed'] : ($sessions === 0 ? 'Belum ada yang memesan' : ($day['people'] > 0 ? $day['people'].' peserta kelas, ' : '').$sessions.' sesi terisi') }}</span></h3>
            @foreach ($matrix['rows'] as $row)
                @continue($row['empty'])
                @php $slots = $row['cells'][$day['date']] ?? []; $rest = $restNote($slots, $day); @endphp
                <article class="bq-rows p-4" aria-label="{{ $row['name'] }}, {{ $day['full'] }}">
                    <div class="flex items-center gap-3">
                        <x-ui.service-image :src="$row['picture']" class="size-12 rounded-bq-control" />
                        <div class="min-w-0"><h4 class="text-bq-section leading-5.5 break-words text-bq-ink">{{ $row['name'] }}</h4><span class="text-bq-small text-bq-text-muted">{{ $row['price'] }}{{ $row['capacity'] > 1 ? ', '.$row['capacity'].' kursi' : '' }}</span></div>
                    </div>
                    @foreach (array_filter($slots, $isTaken) as $slot)
                        <button type="button" class="mt-3 grid min-h-11 w-full cursor-pointer gap-2 border-t border-bq-border pt-3 text-left" aria-label="{{ $row['name'] }}, {{ $slot['time'] }}, {{ $slot['label'] }}{{ $slot['capacity'] ? ', '.$slot['capacity'].' peserta' : '' }}"
                            data-calendar-slot-id="{{ $slot['id'] }}" data-calendar-slot="{{ \Illuminate\Support\Js::encode($slot['dock']) }}"
                            @if (count($slot['bookings']) === 1 && $slot['capacity'] === null) x-on:click="$dispatch('open-booking-panel', { url: @js($slot['bookings'][0]['url']), trigger: $el })"
                            @else x-on:click="$dispatch('open-calendar-slot', { slot: JSON.parse($el.dataset.calendarSlot), trigger: $el })" @endif>
                            <span class="flex items-baseline gap-2.5"><b class="bq-num font-bq-display text-bq-figure-medium leading-6 text-bq-ink">{{ $slot['start'] }}</b>
                                <span class="min-w-0 flex-1 break-words text-bq-ink">{{ $slot['seats'] ? $slot['seats'][0].' dari '.$slot['seats'][1] : $slot['label'] }}</span>
                                @if ($slot['seats'] && ! $isOver($slot))<b @class(['shrink-0', 'text-bq-data-text' => $slot['seats'][0] / $slot['seats'][1] >= .75, 'text-bq-text-muted' => $slot['seats'][0] / $slot['seats'][1] < .75])>{{ $seatWord($slot) }}</b>@endif</span>
                            @if ($slot['seats'])<x-ui.seats :taken="$slot['seats'][0]" :capacity="$slot['seats'][1]" :past="$isOver($slot)" />@endif
                        </button>
                    @endforeach
                    <a href="{{ $serviceUrl($row['id']) }}" class="mt-3 flex min-h-11 items-center justify-between gap-3 rounded-bq-control bg-bq-background px-3.5 text-bq-ink">
                        <span>{{ $rest ?: 'Tidak ada jam kosong' }}</span><b class="shrink-0 text-bq-primary">Lihat jam</b>
                    </a>
                </article>
            @endforeach
        </section>
    @endforeach
</div>
