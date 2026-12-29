{{-- All services over seven days: what is taken, what is free and which service cannot be booked. Below 704 px every service is one block with its seven days. --}}
@php
    $weekUrl = fn (?string $from): string => route('owner.schedule', array_filter(['tab' => 'slots', 'mulai' => $from]));
    $serviceUrl = fn (int $id): string => route('owner.schedule', ['tab' => 'slots', 'layanan' => $id, 'mulai' => $matrix['from']]);
    // The week as the form takes it: from today, never from a day that has passed.
    $firstDay = collect($matrix['days'])->first(fn (array $day): bool => ! $day['past'] && $day['closed'] === null)['date'] ?? null;
    $has = fn (string $state): bool => in_array($state, $matrix['states'], true);
    $figures = [
        [$matrix['filled'], $matrix['partial'] > 0 ? 'slot penuh' : 'slot terisi', 'bg-bq-success-bg'],
        ...($matrix['partial'] > 0 ? [[$matrix['partial'], 'terisi sebagian', '']] : []),
        [$matrix['free'], 'slot kosong', ''],
        [$matrix['empty'], 'layanan tanpa slot', $matrix['empty'] > 0 ? 'bg-bq-warning-bg' : ''],
    ];
    // A class shows its seats; on a phone the page then opens one day at a time.
    $classes = array_any($matrix['rows'], fn (array $row): bool => $row['capacity'] > 1 && ! $row['empty']);
    $private = array_any($matrix['rows'], fn (array $row): bool => $row['capacity'] <= 1 && ! $row['empty']);
    $openDay = collect($matrix['days'])->first(fn (array $day): bool => ! $day['past'])['date'] ?? $matrix['days'][0]['date'];
    $isTaken = fn (array $slot): bool => in_array($slot['state'], ['booked', 'partial'], true);
    $isOver = fn (array $slot): bool => $slot['past'] && $slot['state'] === 'partial';
    $seatWord = fn (array $slot): string => match (true) {
        $slot['state'] === 'booked' => 'penuh',
        $isOver($slot) => $slot['seats'][0].' orang',
        default => 'sisa '.($slot['seats'][1] - $slot['seats'][0]),
    };
    // What a day without a taken class still has to say.
    $restNote = function (array $slots, array $day) use ($isTaken): string {
        $rest = collect($slots)->reject($isTaken);
        $open = $rest->where('state', 'open')->count();

        return match (true) {
            $day['closed'] !== null => 'Tutup',
            $slots === [] => 'Belum ada slot',
            $open > 0 => $open.' jam kosong',
            $rest->contains('state', 'blocked') => 'Tidak bisa dipesan',
            $rest->contains('state', 'closed') => 'Ditutup',
            $rest->isNotEmpty() => count($slots) === $rest->count() ? 'Sudah lewat' : '',
            default => '',
        };
    };
@endphp
<div data-calendar-results class="grid grid-cols-[minmax(0,1fr)] gap-4">
    <dl @class(['bq-rows grid overflow-clip', 'grid-cols-3 divide-x divide-bq-border' => count($figures) === 3, 'grid-cols-2 gap-px bg-bq-border! *:bg-bq-surface sm:grid-cols-4' => count($figures) === 4]) aria-label="Slot {{ $matrix['label'] }}">
        @foreach ($figures as [$figure, $label, $fill])
            <div class="flex flex-col-reverse justify-end px-3.5 py-3.5 sm:px-5 sm:py-4 {{ $fill }}">
                <dt class="text-bq-ink">{{ $label }}</dt>
                <dd class="font-bq-display text-[1.875rem] leading-9 font-bold text-bq-ink tabular-nums">{{ number_format($figure, 0, ',', '.') }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
        <x-ui.date-nav :label="$matrix['label']" :previous="$weekUrl($matrix['previous'])" :today="$matrix['isNow'] ? null : $weekUrl(null)" :next="$weekUrl($matrix['next'])" />
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-bq-small text-bq-ink">
            @if ($classes)<span class="inline-flex items-center gap-1.5"><x-ui.seats :taken="2" :capacity="3" class="h-4! w-8!" />Satu kotak satu kursi</span>@endif
            @if ($private || ! $classes)
                <span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="bq-block-key"></span>Terisi</span>
                <span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="h-4 w-6 rounded-[5px] bg-bq-surface outline -outline-offset-1 outline-bq-border-strong"></span>Kosong</span>
            @endif
            @if ($has('blocked'))<span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="h-4 w-6 rounded-[5px] bg-bq-surface-2 outline -outline-offset-1 outline-bq-border-strong outline-dashed"></span>Tidak bisa dipesan</span>@endif
            @if ($has('closed'))<span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="bq-day-off h-4 w-6 rounded-[5px] outline -outline-offset-1 outline-bq-border"></span>Ditutup</span>@endif
            @if ($has('past'))<span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="h-4 w-6 rounded-[5px] bg-bq-surface-2"></span>Lewat</span>@endif
            @unless ($matrix['isOver'])<span class="inline-flex items-center gap-1.5 @max-[44rem]/page:hidden"><x-owner.icon name="plus" class="size-3.5" />Buka jam di sini</span>@endunless
            @if ($matrix['special'])<span class="inline-flex items-center gap-1.5 @max-[44rem]/page:hidden"><x-owner.icon name="tag" class="size-3.5 text-bq-primary" />Harga khusus</span>@endif
            @if ($matrix['selectable'])
                <button type="button" class="bq-btn bq-btn-secondary bq-btn-sm @max-[44rem]/page:hidden" x-on:click="choosing = ! choosing; if (! choosing) picked = []" x-bind:aria-pressed="choosing" x-text="choosing ? 'Selesai memilih' : 'Pilih slot'">Pilih slot</button>
            @endif
        </div>
    </div>

    <p x-show="choosing" x-cloak role="status" class="rounded-bq-control bg-bq-primary-light px-4 py-3 text-bq-ink @max-[44rem]/page:hidden">Pilih jam yang tampak di bawah. Untuk memilih semua jam di satu hari, buka layanannya lewat namanya.</p>

    <x-owner.field-error name="slot_ids" />

    @if ($classes)
        @include('owner.schedule.slot-day')
    @endif
    <section @class(['bq-rows overflow-clip', '@max-[44rem]/page:hidden' => $classes]) aria-label="Slot tiap layanan">
        <table class="w-full table-fixed border-separate border-spacing-0 text-left @max-[44rem]/page:hidden">
            <colgroup><col class="w-46 @4xl/page:w-67"><col span="7"></colgroup>
            <thead>
                <tr class="*:sticky *:top-bq-topbar *:z-10 *:bg-bq-surface-2 *:py-2.5">
                    <th scope="col" class="px-3 align-bottom text-bq-small font-normal text-bq-text-muted @4xl/page:px-5">Layanan</th>
                    @foreach ($matrix['days'] as $day)
                        <th scope="col" title="{{ $day['full'] }}{{ $day['closed'] !== null ? ', tutup: '.$day['closed'] : '' }}" @class(['px-1 text-center font-normal', 'bg-bq-primary-light! text-bq-primary' => $day['today'], 'text-bq-ink' => ! $day['today']])>
                            <span @class(['block text-bq-small', 'font-bold' => $day['today'], 'text-bq-text-muted' => $day['past']])>{{ $day['today'] ? 'Hari ini' : $day['weekday'] }}</span>
                            <b @class(['block font-bq-display text-bq-figure-medium leading-6', 'text-bq-text-muted' => $day['past']])>{{ $day['number'] }}</b>
                            @if ($day['closed'] !== null)<span class="block text-bq-small text-bq-text-muted">Tutup</span>@endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($matrix['rows'] as $row)
                    <tr @class(['*:border-t *:border-bq-border', 'bg-bq-warning-bg' => $row['empty']])>
                        <th scope="row" class="px-3 py-2.5 font-normal @4xl/page:pl-5">
                            <a href="{{ $serviceUrl($row['id']) }}" class="group flex items-center gap-2.5 rounded-bq-small" aria-label="{{ $row['name'] }}, buka slotnya">
                                <x-ui.service-image :src="$row['picture']" class="size-10 rounded-bq-small @max-4xl/page:hidden" />
                                <span class="min-w-0"><b class="block truncate text-bq-ink group-hover:text-bq-primary" title="{{ $row['name'] }}">{{ $row['name'] }}</b><span @class(['block truncate text-bq-small', 'text-bq-ink' => $row['empty'], 'text-bq-text-muted' => ! $row['empty']]) title="{{ $row['price'] }}, {{ $row['runway'] }}">{{ $row['empty'] ? ucfirst($row['runway']) : $row['price'].', '.$row['runway'] }}</span></span>
                            </a>
                        </th>
                        @if ($row['empty'])
                            <td colspan="7" class="px-3 py-2 @4xl/page:px-5">
                                <span class="flex items-center justify-between gap-3"><b class="text-bq-ink">{{ $matrix['isNow'] ? 'Tidak bisa dipesan selama 7 hari ini' : 'Belum ada slot di 7 hari ini' }}</b>
                                    @if ($firstDay)<x-ui.button icon="plus" :aria-label="'Buka slot '.$row['name']" x-on:click="$dispatch('open-dialog', { id: 'slot-bulk', service: {{ $row['id'] }}, from: '{{ $firstDay }}', until: '{{ $matrix['until'] }}', trigger: $el })">Buka slot</x-ui.button>@endif</span>
                            </td>
                        @else
                            @foreach ($matrix['days'] as $day)
                                @php $slots = $row['cells'][$day['date']] ?? []; $more = count($slots) > \App\Actions\Schedule\GetSlotMatrix::SLOTS_PER_DAY ? count($slots) - \App\Actions\Schedule\GetSlotMatrix::SLOTS_PER_DAY + 1 : 0; @endphp
                                <td @class(['px-1.25 py-1.75', 'align-top' => $row['capacity'] > 1, 'bg-bq-primary-light/45' => $day['today']])>
                                    @if ($slots === [])
                                        @if ($day['past'] || $day['closed'] !== null || ! $row['active'])
                                            <span class="grid min-h-8.5 place-items-center text-bq-text-muted" title="{{ $day['closed'] !== null ? 'Tutup: '.$day['closed'] : 'Tidak ada slot' }}">–</span>
                                        @else
                                            <button type="button" class="bq-slot-add" aria-label="Buka jam untuk {{ $row['name'] }}, {{ $day['full'] }}" title="Buka jam, {{ $day['full'] }}" x-on:click="$dispatch('open-dialog', { id: 'slot-bulk', service: {{ $row['id'] }}, from: '{{ $day['date'] }}', until: '{{ $day['date'] }}', trigger: $el })"><x-owner.icon name="plus" class="size-4" /></button>
                                        @endif
                                    @elseif ($row['capacity'] > 1)
                                        @include('owner.schedule.class-day')
                                    @else
                                        <ul class="grid gap-1.25">
                                            @foreach ($more ? array_slice($slots, 0, -$more) : $slots as $slot)
                                                @php $about = $row['name'].', '.$day['full'].' '.$slot['time'].', '.$slot['label'].', '.$slot['price'].($slot['capacity'] ? ', '.$slot['capacity'].' peserta' : ''); @endphp
                                                <li class="relative">
                                                    <button type="button" class="bq-slot-chip" data-state="{{ $slot['state'] }}" title="{{ $about }}" aria-label="{{ $about }}" data-calendar-slot-id="{{ $slot['id'] }}" data-calendar-slot="{{ \Illuminate\Support\Js::encode($slot['dock']) }}"
                                                        @if (count($slot['bookings']) === 1 && $slot['capacity'] === null)
                                                            x-on:click="$dispatch('open-booking-panel', { url: @js($slot['bookings'][0]['url']), trigger: $el })"
                                                        @else
                                                            x-on:click="$dispatch('open-calendar-slot', { slot: JSON.parse($el.dataset.calendarSlot), trigger: $el })"
                                                        @endif>{{ $slot['start'] }}@if ($slot['capacity'] && in_array($slot['state'], ['booked', 'partial'], true))<span class="text-[12px] font-semibold text-bq-text-muted">{{ $slot['capacity'] }}</span>@elseif ($slot['special'])<x-owner.icon name="tag" class="size-3.5 text-bq-primary" />@endif</button>
                                                    @if ($slot['selectable'])
                                                        <label class="bq-slot-tick"><input type="checkbox" name="slot_ids[]" form="selected-slots" value="{{ $slot['id'] }}" x-model="picked" class="size-4 accent-bq-primary focus-visible:outline-none" aria-label="Pilih {{ $about }}">{{ $slot['start'] }}</label>
                                                    @endif
                                                </li>
                                            @endforeach
                                            @if ($more)
                                                @php
                                                    // What the number hides: slots with a booking must not disappear in it.
                                                    $taken = count(array_filter(array_slice($slots, -$more), fn (array $slot): bool => in_array($slot['state'], ['booked', 'partial'], true)));
                                                @endphp
                                                <li><a href="{{ $serviceUrl($row['id']) }}" class="grid min-h-8.5 place-content-center text-center leading-tight rounded-bq-small text-bq-small font-semibold text-bq-primary hover:bg-bq-primary-light pointer-coarse:min-h-11" aria-label="{{ $more }} slot lagi, {{ $taken }} terisi, {{ $row['name'] }}, {{ $day['full'] }}">+{{ $more }} lagi<span class="block text-[12px] font-normal text-bq-text-muted">{{ $taken > 0 ? $taken.' terisi' : 'belum terisi' }}</span></a></li>
                                            @endif
                                        </ul>
                                    @endif
                                </td>
                            @endforeach
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>

        @unless ($classes)
        <ul class="@min-[44rem]/page:hidden">
            @foreach ($matrix['rows'] as $row)
                <li @class(['relative px-4 py-3.5 not-first:border-t not-first:border-bq-border', 'bg-bq-warning-bg' => $row['empty']])>
                    <div class="flex items-center gap-2.5">
                        <x-ui.service-image :src="$row['picture']" class="size-10 rounded-bq-small" />
                        <a href="{{ $serviceUrl($row['id']) }}" class="grid min-h-11 min-w-0 flex-1 grid-cols-[minmax(0,1fr)] content-center {{ $row['empty'] ? '' : 'after:absolute after:inset-0' }}"><b class="block truncate text-bq-ink" title="{{ $row['name'] }}">{{ $row['name'] }}</b><span class="block truncate text-bq-small {{ $row['empty'] ? 'text-bq-ink' : 'text-bq-text-muted' }}">{{ $row['empty'] ? ucfirst($row['runway']) : $row['price'].', '.$row['runway'] }}</span></a>
                        @if ($row['empty'] && $firstDay)
                            <x-ui.button :aria-label="'Buka slot '.$row['name']" x-on:click="$dispatch('open-dialog', { id: 'slot-bulk', service: {{ $row['id'] }}, from: '{{ $firstDay }}', until: '{{ $matrix['until'] }}', trigger: $el })">Buka slot</x-ui.button>
                        @else
                            <x-owner.icon name="chevron-right" class="size-4.5 shrink-0" />
                        @endif
                    </div>
                    @unless ($row['empty'])
                        <ol class="mt-2.5 grid grid-cols-7 gap-1">
                            @foreach ($matrix['days'] as $day)
                                @php
                                    $slots = collect($row['cells'][$day['date']] ?? []);
                                    $free = $slots->where('state', 'open');
                                    $partial = $slots->where('state', 'partial');
                                    $booked = $slots->where('state', 'booked');
                                    $first = $free->first() ?? $partial->first() ?? $slots->first();
                                    // The marks of the legend with how many there are of each.
                                    $marks = array_filter(['outline -outline-offset-1 outline-bq-text-muted' => $free->count(), 'bq-slot-partial' => $partial->count(), 'bg-bq-data' => $booked->count()]);
                                    $tone = match (true) { $slots->isEmpty() => 'bg-bq-surface-2 text-bq-text-muted', $free->isNotEmpty() || $partial->isNotEmpty() => 'bg-bq-surface text-bq-ink outline -outline-offset-1 outline-bq-border-strong', $booked->isNotEmpty() => 'bg-bq-data-bg text-bq-ink', default => 'bg-bq-surface-2 text-bq-text-muted' };
                                @endphp
                                <li class="grid content-start justify-items-center rounded-bq-small py-1.25 {{ $tone }}">
                                    <span aria-hidden="true" @class(['text-[12px] leading-4', 'font-bold text-bq-primary' => $day['today'], 'text-bq-text-muted' => ! $day['today']])>{{ $day['weekday'] }}</span>
                                    <b aria-hidden="true" class="text-bq-small tabular-nums max-[22.5rem]:text-[12px] max-[22.5rem]:tracking-tighter">{{ $first['start'] ?? '–' }}</b>
                                    @foreach ($marks as $mark => $count)<span aria-hidden="true" class="inline-flex items-center gap-1 text-[12px] leading-4 tabular-nums"><span class="size-2.5 rounded-[3px] {{ $mark }}"></span>{{ $count }}</span>@endforeach
                                    <span class="sr-only">{{ $day['full'] }}: {{ $day['closed'] !== null ? 'tutup' : ($slots->isEmpty() ? 'tidak ada slot' : $free->count().' kosong, '.($partial->isNotEmpty() ? $partial->count().' terisi sebagian, ' : '').$booked->count().' terisi') }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @endunless
                </li>
            @endforeach
        </ul>
        @endunless
        @if ($matrix['pages']->hasPages() && ! $classes)
            <x-ui.pager :paginator="$matrix['pages']->withPath(route('owner.schedule'))->appends(['tab' => 'slots', 'mulai' => $matrix['from']])" noun="layanan" />
        @endif
    </section>
    @if ($matrix['pages']->hasPages() && $classes)
        <x-ui.pager :paginator="$matrix['pages']->withPath(route('owner.schedule'))->appends(['tab' => 'slots', 'mulai' => $matrix['from']])" noun="layanan" />
    @endif
</div>
