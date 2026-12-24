{{-- Slot: one service over seven days, one column per day; one day at a time where they do not fit. A tile opens the same dock as the calendar. --}}
@if ($daftarlayanan->isEmpty())
    <x-owner.first-time title="Buat layanan dulu" scene="foto" description="Slot adalah jam yang bisa dipesan untuk satu layanan. Setelah layanan pertama dibuat, slotnya dibuka di sini.">
        <x-slot:action><x-ui.button variant="primary" icon="plus" :href="route('owner.services.create')">Tambah layanan</x-ui.button></x-slot:action>
    </x-owner.first-time>
@else
    @include('owner.schedule.bulk-form')

    @if ($overview['open_until'] === null && $board['total'] === 0)
        <x-owner.first-time title="Belum ada slot terbuka" scene="foto" description="Isi jam buka dan biarkan slot dibuat otomatis setiap hari, atau buka sendiri untuk tanggal tertentu.">
            <x-slot:action>
                <x-ui.button variant="primary" :href="route('owner.schedule', ['tab' => 'hours'])">Atur jam buka</x-ui.button>
                <x-ui.button x-on:click="$dispatch('open-dialog', { id: 'slot-bulk', trigger: $el })">Buka slot sekaligus</x-ui.button>
            </x-slot:action>
        </x-owner.first-time>
    @endif

    <div x-data="{ picked: [], operation: 'close', day: {{ $board['firstDay'] }} }" class="grid grid-cols-[minmax(0,1fr)] gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <x-ui.date-nav :label="$board['label']"
                :previous="route('owner.schedule', ['tab' => 'slots', 'layanan' => $board['serviceId'], 'mulai' => $board['previous']])"
                :today="! $board['isNow'] ? route('owner.schedule', ['tab' => 'slots', 'layanan' => $board['serviceId']]) : null"
                :next="route('owner.schedule', ['tab' => 'slots', 'layanan' => $board['serviceId'], 'mulai' => $board['next']])" />
            @if ($daftarlayanan->count() > 1 && $daftarlayanan->count() <= 4)
                <nav class="ml-auto flex flex-wrap gap-2" aria-label="Layanan">
                    @foreach ($daftarlayanan as $service)<a href="{{ route('owner.schedule', ['tab' => 'slots', 'layanan' => $service->id, 'mulai' => $board['from']]) }}" @if ($service->id === $board['serviceId']) aria-current="true" @endif @class(['bq-chip', 'bq-chip-on' => $service->id === $board['serviceId']])>{{ $service->namalayanan }}</a>@endforeach
                </nav>
            @elseif ($daftarlayanan->count() > 4)
                <form method="GET" action="{{ route('owner.schedule') }}" class="ml-auto min-w-0 max-sm:w-full">
                    <input type="hidden" name="tab" value="slots">
                    <input type="hidden" name="mulai" value="{{ $board['from'] }}">
                    <x-ui.select name="layanan" aria-label="Layanan" x-on:change="$el.form.requestSubmit()" class="sm:w-64">
                        @foreach ($daftarlayanan as $service)<option value="{{ $service->id }}" @selected($service->id === $board['serviceId'])>{{ $service->namalayanan }}</option>@endforeach
                    </x-ui.select>
                    <noscript><button class="bq-btn bq-btn-secondary">Tampilkan</button></noscript>
                </form>
            @endif
        </div>

        <x-owner.field-error name="slot_ids" />

        <div data-calendar-results class="grid grid-cols-[minmax(0,1fr)] gap-3">
            {{-- Where seven columns do not fit: choose a day here, one day shows below. --}}
            <div class="bq-day-strip" role="group" aria-label="Pilih hari">
                @foreach ($board['days'] as $day)
                    @php $count = $day['open'] + $day['booked']; @endphp
                    <button type="button" x-on:click="day = {{ $loop->index }}" x-bind:aria-pressed="day === {{ $loop->index }}" aria-pressed="{{ $loop->index === $board['firstDay'] ? 'true' : 'false' }}"
                        aria-label="{{ $day['full'] }}, {{ $day['closed'] !== null ? 'tutup' : ($day['slots'] === [] ? 'belum ada slot' : $day['open'].' kosong, '.$day['booked'].' terisi') }}"
                        @class(['bq-day-strip-day', 'text-bq-text-muted' => $day['slots'] === []])>
                        <span class="text-[12px] leading-4 font-semibold">{{ $day['weekday'] }}</span>
                        <b class="font-bq-display text-xl leading-6">{{ $day['number'] }}</b>
                        <span aria-hidden="true" @class(['block h-1.5 w-7 overflow-clip rounded-full', 'bg-bq-data-bg' => $count > 0])>@if ($count > 0)<span class="block h-full bg-bq-data" style="width: {{ round($day['booked'] / $count * 100) }}%"></span>@endif</span>
                    </button>
                @endforeach
            </div>
            <div class="bq-slot-board">
            @foreach ($board['days'] as $day)
                <section aria-label="{{ $day['full'] }}" x-on:click.capture="day = {{ $loop->index }}"
                    @class(['min-w-0', '@max-[44rem]/page:hidden' => $loop->index !== $board['firstDay']]) x-bind:class="{ '@max-[44rem]/page:hidden': day !== {{ $loop->index }} }">
                    <div class="bq-slot-day">
                        <div class="min-w-0">
                            <h2 class="text-bq-body font-bold text-bq-ink"><span class="@min-[44rem]/page:hidden">{{ $day['full'] }}</span><span class="@max-[44rem]/page:hidden">{{ $day['label'] }}</span>@if ($day['today'])<span class="ml-1.5 text-bq-small font-semibold text-bq-text-muted @min-[44rem]/page:sr-only">Hari ini</span>@endif</h2>
                            <p class="truncate text-bq-small text-bq-text-muted tabular-nums">{{ $day['price'] ?? ($day['closed'] !== null ? 'Tutup' : 'Tanpa slot') }}</p>
                        </div>
                        @if (count($day['free']) > 1)
                            <button type="button" class="bq-link min-h-11 cursor-pointer text-bq-small" x-data="{ ids: @js(array_map('strval', $day['free'])) }"
                                x-on:click="picked = ids.every((id) => picked.includes(id)) ? picked.filter((id) => !ids.includes(id)) : [...new Set([...picked, ...ids])]"
                                x-text="ids.every((id) => picked.includes(id)) ? 'Batal' : 'Pilih'" aria-label="Pilih semua slot kosong {{ $day['full'] }}">Pilih</button>
                        @endif
                    </div>
                    @if ($day['closed'] !== null)
                        <p class="grid min-h-24 place-content-center rounded-bq-control bg-bq-surface px-3 py-4 text-center text-bq-small text-bq-text-muted"><b class="block text-bq-ink">Tutup</b>{{ $day['closed'] }}</p>
                    @elseif ($day['slots'] === [])
                        <p class="grid min-h-24 place-content-center rounded-bq-control border border-dashed border-bq-border-strong px-3 py-4 text-center text-bq-small text-bq-text-muted">Belum ada slot</p>
                    @endif
                    <ul class="grid grid-cols-[repeat(auto-fill,minmax(8.5rem,1fr))] gap-2 @min-[44rem]/page:grid-cols-1 @min-[44rem]/page:gap-1.5">
                        @foreach ($day['slots'] as $id)
                            @php $slot = $board['slots'][$id]; $selectable = in_array($id, $day['free'], true); @endphp
                            <li class="bq-slot" data-state="{{ $slot['state'] }}">
                                <button type="button" class="bq-slot-open" data-calendar-slot-id="{{ $id }}" data-calendar-slot="{{ \Illuminate\Support\Js::encode($slot['dock']) }}"
                                    @if ($slot['state'] === 'booked' && count($slot['bookings']) === 1)
                                        x-on:click="$dispatch('open-booking-panel', { url: @js($slot['bookings'][0]['url']), trigger: $el })"
                                    @else
                                        x-on:click="$dispatch('open-calendar-slot', { slot: JSON.parse($el.dataset.calendarSlot), trigger: $el })"
                                    @endif>
                                    <b class="text-bq-ink tabular-nums">{{ $slot['start'] }}</b>
                                    <span class="bq-slot-label truncate text-bq-small" title="{{ $slot['label'] }}">{{ $slot['label'] }}</span>
                                    @if ($slot['price'] !== $day['price'])
                                        <span class="basis-full text-bq-small font-bold text-bq-ink tabular-nums" @if ($slot['note']) title="{{ $slot['note'] }}" @endif>{{ $slot['price'] }}</span>
                                    @endif
                                </button>
                                @if ($selectable)
                                    <label class="bq-slot-pick"><input type="checkbox" name="slot_ids[]" form="selected-slots" value="{{ $id }}" x-model="picked" class="size-5 accent-bq-primary" aria-label="Pilih {{ $day['full'] }} {{ $slot['time'] }}"></label>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
            </div>
        </div>
        <form id="selected-slots" method="POST" action="{{ route('owner.schedule.slots.bulk') }}" x-show="picked.length" x-cloak
            class="bq-dirtybar border border-bq-primary sm:px-5" aria-label="Slot yang dipilih">
            @csrf
            <input type="hidden" name="operation" :value="operation">
            <b class="mr-auto text-bq-ink" role="status" x-text="picked.length + ' slot dipilih'"></b>
            <x-ui.button x-on:click="operation = 'close'; $dispatch('open-confirm', { title: 'Tutup ' + picked.length + ' slot?', message: 'Pelanggan tidak bisa memilih jam ini. Anda bisa membukanya lagi kapan saja.', formId: 'selected-slots', tone: 'primary', confirmText: 'Tutup slot', trigger: $el })">Tutup slot</x-ui.button>
            <x-ui.button variant="danger" x-on:click="operation = 'delete'; $dispatch('open-confirm', { title: 'Hapus ' + picked.length + ' slot?', message: 'Slot kosong yang dipilih dihapus dan tidak bisa dipesan lagi.', formId: 'selected-slots', tone: 'danger', confirmText: 'Hapus slot', trigger: $el })">Hapus slot</x-ui.button>
            <x-ui.button variant="ghost" x-on:click="picked = []">Batal</x-ui.button>
        </form>
    </div>

    @push('dock')
        @include('owner.calendar.partials.slot-dock')
    @endpush
@endif
