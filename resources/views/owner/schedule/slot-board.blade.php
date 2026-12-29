{{-- One service over seven days, one column per day; one day at a time where they do not fit. --}}
@php
    $boardUrl = fn (array $change = []): string => route('owner.schedule', array_filter($change + ['tab' => 'slots', 'layanan' => $board['serviceId'], 'mulai' => $board['from']]));
    $own = collect($runway)->firstWhere('service_id', $board['serviceId']);
    $until = $own['open_until'] ?? null;
@endphp
<div data-calendar-results class="grid grid-cols-[minmax(0,1fr)] gap-3">
    <section class="bq-rows flex flex-wrap items-center gap-x-4 gap-y-3 p-4 sm:px-5" aria-label="Layanan yang dilihat">
        <x-ui.service-image :src="$chosen->picture_url" class="size-14 rounded-bq-control" />
        <div class="min-w-0 flex-1 basis-44">
            <h2 class="text-bq-section break-words text-bq-ink">{{ $chosen->namalayanan }}</h2>
            <p class="text-bq-text-muted">{{ \App\Support\Rupiah::format($chosen->harga) }}, {{ $chosen->is_active ? ($until ? 'terbuka sampai '.\App\Actions\Schedule\GetScheduleOverview::label($until) : 'belum ada jam kosong') : 'tidak aktif' }}</p>
        </div>
        @if ($daftarlayanan->count() > 1)
            <form method="GET" action="{{ route('owner.schedule') }}" class="flex min-w-0 items-center gap-2 max-sm:w-full">
                <input type="hidden" name="tab" value="slots">
                <input type="hidden" name="mulai" value="{{ $board['from'] }}">
                <x-ui.select name="layanan" aria-label="Layanan" x-on:change="$el.form.requestSubmit()" class="min-w-0 max-sm:flex-1 sm:w-64">
                    @foreach ($daftarlayanan as $service)<option value="{{ $service->id }}" @selected($service->id === $board['serviceId'])>{{ $service->namalayanan }}</option>@endforeach
                </x-ui.select>
                <noscript><button class="bq-btn bq-btn-secondary">Tampilkan</button></noscript>
                <x-ui.button :href="$boardUrl(['layanan' => null])">Semua layanan</x-ui.button>
            </form>
        @endif
    </section>

    <x-ui.date-nav :label="$board['label']" :previous="$boardUrl(['mulai' => $board['previous']])" :today="$board['isNow'] ? null : $boardUrl(['mulai' => null])" :next="$boardUrl(['mulai' => $board['next']])" />

    <x-owner.field-error name="slot_ids" />

    {{-- Where seven columns do not fit: choose a day here, one day shows below. --}}
    <div class="bq-day-strip" role="group" aria-label="Pilih hari">
        @foreach ($board['days'] as $day)
            @php $count = $day['open'] + $day['partial'] + $day['booked']; @endphp
            <button type="button" x-on:click="day = {{ $loop->index }}" x-bind:aria-pressed="day === {{ $loop->index }}" aria-pressed="{{ $loop->index === $board['firstDay'] ? 'true' : 'false' }}"
                aria-label="{{ $day['full'] }}, {{ $day['closed'] !== null ? 'tutup' : ($day['slots'] === [] ? 'belum ada slot' : $day['open'].' kosong, '.($day['partial'] ? $day['partial'].' terisi sebagian, ' : '').$day['booked'].' terisi') }}"
                @class(['bq-day-strip-day', 'text-bq-text-muted' => $day['slots'] === []])>
                <span class="text-[12px] leading-4 font-semibold">{{ $day['weekday'] }}</span>
                <b class="font-bq-display text-xl leading-6">{{ $day['number'] }}</b>
                <span aria-hidden="true" @class(['block h-1.5 w-7 overflow-clip rounded-full', 'bg-bq-data-bg' => $count > 0])>@if ($count > 0)<span class="block h-full bg-bq-data" style="width: {{ $day['filled'] }}%"></span>@endif</span>
            </button>
        @endforeach
    </div>
    <div class="bq-slot-board">
        @foreach ($board['days'] as $day)
            <section aria-label="{{ $day['full'] }}" x-on:click.capture="day = {{ $loop->index }}"
                @class(['min-w-0', '@max-[44rem]/page:hidden' => $loop->index !== $board['firstDay']]) x-bind:class="{ '@max-[44rem]/page:hidden': day !== {{ $loop->index }} }">
                <div @class(['bq-slot-day @min-[44rem]/page:rounded-bq-control @min-[44rem]/page:px-2.5', '@min-[44rem]/page:bg-bq-primary-light!' => $day['today'], '@min-[44rem]/page:bg-bq-surface-2!' => ! $day['today']])>
                    <div class="min-w-0">
                        <h3 @class(['text-bq-body font-bold', 'text-bq-primary!' => $day['today']])><span class="@min-[44rem]/page:hidden">{{ $day['full'] }}</span><span class="@max-[44rem]/page:hidden">{{ $day['label'] }}</span>@if ($day['today'])<span class="ml-1.5 text-bq-small font-semibold text-bq-text-muted @min-[44rem]/page:sr-only">Hari ini</span>@endif</h3>
                        <p class="truncate text-bq-small text-bq-text-muted tabular-nums">{{ $day['price'] ?? ($day['closed'] !== null ? 'Tutup' : 'Tanpa slot') }}</p>
                    </div>
                    @if (count($day['free']) > 1)
                        <button type="button" class="bq-link min-h-11 cursor-pointer text-bq-small" x-data="{ ids: @js(array_map('strval', $day['free'])) }"
                            x-on:click="picked = ids.every((id) => picked.includes(id)) ? picked.filter((id) => !ids.includes(id)) : [...new Set([...picked, ...ids])]"
                            x-text="ids.every((id) => picked.includes(id)) ? 'Batal' : 'Pilih'" aria-label="Pilih semua slot kosong {{ $day['full'] }}">Pilih</button>
                    @endif
                </div>
                @if ($day['closed'] !== null)
                    <p class="mb-1.5 grid min-h-24 place-content-center rounded-bq-control bg-bq-ink px-3 py-4 text-center text-bq-small text-white"><b class="block">Tutup</b>{{ $day['closed'] }}</p>
                @endif
                <ul class="grid grid-cols-[repeat(auto-fill,minmax(8.5rem,1fr))] gap-2 @min-[44rem]/page:grid-cols-1 @min-[44rem]/page:gap-1.5">
                    @foreach ($day['slots'] as $id)
                        @php $slot = $board['slots'][$id]; @endphp
                        <li class="bq-slot" data-state="{{ $slot['state'] }}">
                            <button type="button" class="bq-slot-open" data-calendar-slot-id="{{ $id }}" data-calendar-slot="{{ \Illuminate\Support\Js::encode($slot['dock']) }}"
                                @if (count($slot['bookings']) === 1 && $slot['capacity'] === null)
                                    x-on:click="$dispatch('open-booking-panel', { url: @js($slot['bookings'][0]['url']), trigger: $el })"
                                @else
                                    x-on:click="$dispatch('open-calendar-slot', { slot: JSON.parse($el.dataset.calendarSlot), trigger: $el })"
                                @endif>
                                <b class="text-bq-ink tabular-nums">{{ $slot['start'] }}</b>
                                <span @class(['bq-slot-label truncate text-bq-small', 'sr-only' => $slot['capacity'] && $slot['label'] === 'Kosong']) title="{{ $slot['label'] }}">{{ $slot['label'] }}</span>
                                @if ($slot['capacity'])<span class="text-bq-small tabular-nums" title="{{ $slot['capacity'] }} peserta">{{ $slot['capacity'] }}<span class="sr-only"> peserta</span></span>@endif
                                @if ($slot['price'] !== $day['price'])
                                    <span class="basis-full text-bq-small font-bold text-bq-ink tabular-nums" @if ($slot['note']) title="{{ $slot['note'] }}" @endif>{{ $slot['price'] }}</span>
                                @endif
                            </button>
                            @if ($slot['selectable'])
                                <label class="bq-slot-pick"><input type="checkbox" name="slot_ids[]" form="selected-slots" value="{{ $id }}" x-model="picked" class="size-5 accent-bq-primary" aria-label="Pilih {{ $day['full'] }} {{ $slot['time'] }}"></label>
                            @endif
                        </li>
                    @endforeach
                    @if (! $day['past'] && $day['closed'] === null && $chosen->is_active)
                        <li><button type="button" class="bq-slot-new" aria-label="Buka jam, {{ $day['full'] }}" x-on:click="$dispatch('open-dialog', { id: 'slot-bulk', service: {{ $board['serviceId'] }}, from: '{{ $day['date'] }}', until: '{{ $day['date'] }}', trigger: $el })"><x-owner.icon name="plus" class="size-4" />Buka jam</button></li>
                    @elseif ($day['slots'] === [] && $day['closed'] === null)
                        <li class="grid min-h-11 place-items-center rounded-bq-control border border-dashed border-bq-border-strong px-2 text-bq-small text-bq-text-muted">Tidak ada slot</li>
                    @endif
                </ul>
            </section>
        @endforeach
    </div>
</div>
