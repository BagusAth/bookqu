{{-- Libur & tutup: three months to tap a date in, the form in its place, then the closed dates ahead beside the fixed days off. --}}
@php
    $legend = [
        'size-4 rounded-[5px] bg-bq-ink' => 'Tutup',
        'bq-day-off size-4 rounded-[5px] outline -outline-offset-1 outline-bq-border-strong' => 'Libur mingguan',
        'h-1 w-4 rounded-full bg-bq-data' => 'Ada booking',
        'bq-today-dot size-2!' => 'Hari ini',
        'size-4 rounded-[5px] bq-selected' => 'Dipilih',
    ];
    // A date the server refused: its first bookings are named in the form, the rest is one link away.
    $conflicts = session('blocked_date_conflicts');
    $named = array_slice($conflicts['bookings'] ?? [], 0, 5);
    $rest = count($conflicts['bookings'] ?? []) - count($named);
@endphp

{{-- One date for the calendar and the form: a tap fills the form, and the form marks its day. --}}
<div class="grid grid-cols-[minmax(0,1fr)] gap-4" x-data="{ date: @js(old('tanggal_block', '')), booked: @js((object) $bookedDates), closing: false, refused: @js($conflicts['tanggal'] ?? null) }"
    x-on:open-dialog.window="if ($event.detail.id === 'close-date' && $event.detail.date) date = $event.detail.date">
    <section class="bq-rows overflow-clip" aria-labelledby="months-title" x-data="{ all: false }">
        <header class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2.5 bg-bq-primary-light px-4 py-4 sm:px-5">
            <div class="min-w-0">
                <h2 id="months-title" class="text-bq-section text-bq-ink">Ketuk tanggal untuk menutupnya</h2>
                <p class="text-bq-ink">Seharian penuh, untuk semua layanan.</p>
            </div>
            <ul class="flex flex-wrap gap-x-4 gap-y-1.5 text-bq-small text-bq-ink" aria-label="Arti tanda">
                @foreach ($legend as $mark => $name)<li class="inline-flex items-center gap-2"><span aria-hidden="true" class="{{ $mark }}"></span>{{ $name }}</li>@endforeach
            </ul>
        </header>
        <div class="grid grid-cols-[minmax(0,1fr)] gap-6 p-4 sm:p-5 @xl/page:grid-cols-2 @3xl/page:grid-cols-3 @3xl/page:gap-8">
            @foreach ($months as $month)
                <div @if ($loop->last) x-bind:class="all || '@max-xl/page:hidden'" @endif @class(['@max-xl/page:hidden' => $loop->last])>
                    <h3 class="mb-2 text-bq-form font-bold text-bq-ink">{{ $month['label'] }}</h3>
                    <div class="grid grid-cols-7 gap-1 text-center">
                        @foreach ($weekdays as $label)<span aria-hidden="true" class="pb-0.5 text-bq-small text-bq-text-muted">{{ mb_substr($label, 0, 3) }}</span>@endforeach
                        @if ($month['offset'] > 0)<span aria-hidden="true" @class(['@max-xl/page:hidden' => $month['days'][0]['weekOver']]) style="grid-column: span {{ $month['offset'] }}"></span>@endif
                        @foreach ($month['days'] as $day)
                            @php
                                $about = $day['full'].match ($day['state']) { 'closed' => ', tutup'.($day['reason'] ? ': '.$day['reason'] : ''), 'off' => ', libur mingguan', default => '' }.($day['booked'] ? ', '.$day['booked'].' booking' : '').($day['today'] ? ', hari ini' : '');
                                $cell = 'bq-num relative grid h-11 place-items-center rounded-bq-small text-bq-body sm:h-10';
                            @endphp
                            @if ($day['state'] === 'past')
                                <span title="{{ $about }}" @class([$cell, 'text-bq-disabled', '@max-xl/page:hidden' => $day['weekOver']])><span aria-hidden="true">{{ $day['number'] }}</span><span class="sr-only">{{ $about }}, sudah lewat</span></span>
                            @elseif ($day['state'] === 'closed')
                                <a href="#closed-{{ $day['date'] }}" title="{{ $about }}" class="{{ $cell }} bg-bq-ink font-bold text-white hover:ring-2 hover:ring-bq-primary hover:ring-offset-1"><span aria-hidden="true">{{ $day['number'] }}</span><span class="sr-only">{{ $about }}</span></a>
                            @else
                                <button type="button" title="{{ $about }}" aria-label="Tutup {{ $about }}" x-on:click="$dispatch('open-dialog', { id: 'close-date', date: '{{ $day['date'] }}', trigger: $el })"
                                    x-bind:class="closing && date === '{{ $day['date'] }}' && 'bq-selected text-bq-primary! font-bold outline-0!'" x-bind:aria-pressed="closing && date === '{{ $day['date'] }}'"
                                    @class([$cell, 'cursor-pointer text-bq-ink outline -outline-offset-1 hover:bg-bq-primary-light hover:text-bq-primary hover:outline-bq-primary', 'bq-day-off outline-bq-border-strong' => $day['state'] === 'off', 'outline-bq-border' => $day['state'] === 'open'])>
                                    {{ $day['number'] }}
                                    @if ($day['today'])<span aria-hidden="true" class="bq-today-dot absolute top-1 right-1 size-1.75!"></span>@endif
                                    @if ($day['booked'])<span aria-hidden="true" class="absolute bottom-1.25 h-1 w-3.5 rounded-full bg-bq-data"></span>@endif
                                </button>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
            <button type="button" class="bq-btn bq-btn-secondary @xl/page:hidden" x-show="!all" x-on:click="all = true">Tampilkan {{ end($months)['label'] }}</button>
        </div>
    </section>

    <x-owner.inline-form id="close-date" icon="calendar" title="Tutup tanggal" description="Seharian penuh, untuk semua layanan." reopen-for="close-date" :initially-open="$conflicts !== null">
        <form id="close-date-form" method="POST" action="{{ route('owner.schedule.availability', ['tab' => 'closed']) }}" class="grid items-start gap-x-8 gap-y-5 @3xl/page:grid-cols-2"
            x-effect="closing = open" x-data="{ reason: @js((string) old('alasan', '')), part(options) { return this.date ? new Date(this.date + 'T00:00:00').toLocaleDateString('id-ID', options) : '' } }">
            @csrf
            <input type="hidden" name="_form" value="close-date">
            <div class="grid gap-5">
                <x-ui.field label="Tanggal" for="close-date-day" :name="$conflicts ? null : 'tanggal_block'" form="close-date">
                    <x-ui.input id="close-date-day" type="date" name="tanggal_block" required :min="now('Asia/Jakarta')->toDateString()" x-model="date" />
                </x-ui.field>
                <x-ui.field label="Alasan (opsional)" for="close-reason" name="alasan" form="close-date" hint="Pelanggan membaca alasan ini di halaman booking.">
                    <x-ui.input id="close-reason" name="alasan" x-model="reason" :value="old('alasan')" maxlength="200" placeholder="Misalnya: Acara keluarga" />
                </x-ui.field>
            </div>
            <div class="grid content-start gap-3">
                <div class="grid gap-3 rounded-bq-panel bg-bq-background p-4">
                    <p class="font-semibold text-bq-ink">Yang terjadi di tanggal ini</p>
                    <div class="flex items-center gap-3.5">
                        <span class="grid size-14 shrink-0 place-content-center rounded-bq-control text-center leading-none" x-bind:class="date ? 'bg-bq-ink text-white' : 'border border-dashed border-bq-selected-border text-bq-text-muted'"><b class="font-bq-display text-bq-figure-small leading-none" x-text="part({ day: 'numeric' }) || '?'">?</b><span class="mt-0.5 text-bq-small font-semibold" x-text="part({ month: 'short' })"></span></span>
                        <span class="min-w-0 flex-1">
                            <b class="block text-bq-ink" x-text="part({ weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) || 'Pilih tanggalnya dulu'">Pilih tanggalnya dulu</b>
                            <span x-show="reason.trim()" x-cloak class="mt-1 block w-fit max-w-full rounded-bq-control rounded-tl-none bg-bq-surface-2 px-3 py-1.5 break-words text-bq-ink" x-text="reason"></span>
                            <span x-show="!reason.trim()" class="block text-bq-small text-bq-text-muted">Semua jam tertutup untuk pelanggan.</span>
                        </span>
                    </div>
                </div>
                <p x-show="date && !booked[date]" x-cloak role="status" class="flex items-center gap-2.5 rounded-bq-control bg-bq-success-bg px-4 py-3 font-semibold text-bq-success"><x-owner.icon name="check" class="size-4.5 shrink-0" />Belum ada booking di tanggal ini. Aman untuk ditutup.</p>
                <div x-show="date && booked[date]" x-cloak class="grid gap-3 rounded-bq-control bg-bq-warning-bg px-4 py-3">
                    <p x-bind:role="refused === date ? 'alert' : 'status'" class="flex items-start gap-2.5 text-bq-warning"><x-owner.icon name="alert" class="mt-0.5 size-4.5 shrink-0" />
                        <span x-text="refused === date ? @js($errors->first('tanggal_block')) : booked[date] + ' booking aktif di tanggal ini. Pindahkan atau batalkan dulu, baru tanggalnya bisa ditutup.'"></span></p>
                    @if ($named !== [])
                        <ul id="blocked-date-conflicts" x-show="refused === date" class="divide-y divide-bq-border rounded-bq-control bg-bq-surface">
                            @foreach ($named as $conflict)
                                <li><a href="{{ route('owner.bookings', ['katakunci' => $conflict['booking_code']]) }}" class="flex min-h-12 items-center gap-3 px-3.5 py-2 hover:bg-bq-background" aria-label="Buka booking {{ $conflict['namapelanggan'] }}">
                                    <b class="shrink-0 text-bq-ink tabular-nums">{{ str_replace(':', '.', $conflict['jam']) }}</b>
                                    <span class="min-w-0 flex-1 break-words"><b class="line-clamp-2 text-bq-ink" title="{{ $conflict['namapelanggan'] }}">{{ $conflict['namapelanggan'] }}</b><span class="line-clamp-2 text-bq-small text-bq-text-muted" title="{{ $conflict['layanan'] }}, {{ $conflict['booking_code'] }}">{{ $conflict['layanan'] }}, {{ $conflict['booking_code'] }}</span></span>
                                    <x-owner.icon name="chevron-right" class="size-4.5 shrink-0" />
                                </a></li>
                            @endforeach
                        </ul>
                        @if ($rest > 0)<p x-show="refused === date" class="text-bq-text">Dan {{ $rest }} booking lainnya.</p>@endif
                    @endif
                    <a class="bq-btn bq-btn-secondary justify-self-start" x-bind:href="@js(route('owner.bookings')) + '?from=' + date + '&to=' + date" x-text="'Lihat ' + booked[date] + ' booking'">Lihat booking</a>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <x-ui.button x-on:click="hide()">Batal</x-ui.button>
            <x-ui.button type="submit" form="close-date-form" variant="primary" x-bind:disabled="Boolean(date && booked[date])">Tutup tanggal</x-ui.button>
        </x-slot:footer>
    </x-owner.inline-form>
</div>

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,1fr)_21rem]">
    <section class="bq-rows overflow-clip" aria-labelledby="dates-title">
        <h2 id="dates-title" class="px-4 pt-4 pb-3 text-bq-section text-bq-ink sm:px-5">Tanggal tutup</h2>
        @if ($closedDates['upcoming'] === [])
            <div class="flex items-center gap-3.5 border-t border-bq-border px-4 py-4 sm:px-5">
                <span aria-hidden="true" class="grid size-14 shrink-0 place-items-center rounded-bq-control border border-dashed border-bq-selected-border text-bq-primary"><x-owner.icon name="calendar" class="size-5" /></span>
                <span class="min-w-0"><b class="block text-bq-ink">Belum ada tanggal tutup</b><span class="block text-bq-text-muted">Tutup tanggal saat Anda libur, misalnya hari raya atau perawatan tempat.</span></span>
            </div>
        @else
            <ul class="border-t border-bq-border">
                @foreach ($closedDates['upcoming'] as $date)
                    @php $daysLeft = (int) now('Asia/Jakarta')->startOfDay()->diffInDays(\Carbon\Carbon::parse($date['date'], 'Asia/Jakarta')); @endphp
                    <li id="closed-{{ $date['date'] }}" class="bq-row scroll-mt-24 flex-wrap target:bg-bq-primary-light">
                        <x-ui.date-tile :day="$date['day']" :month="$date['month']" class="size-14! bg-bq-ink! text-white!" />
                        <span class="min-w-0 flex-1 basis-44">
                            <span class="block"><b class="text-bq-ink">{{ $date['weekday'] }}</b><span class="text-bq-text-muted">, {{ match ($daysLeft) { 0 => 'hari ini', 1 => 'besok', default => $daysLeft.' hari lagi' } }}</span></span>
                            @if ($date['reason'])
                                <span class="mt-1 block w-fit max-w-full rounded-bq-control rounded-tl-none bg-bq-surface-2 px-3 py-1.5 break-words text-bq-ink" title="Pelanggan membaca alasan ini"><span class="sr-only">Pelanggan membaca: </span>{{ $date['reason'] }}</span>
                            @else
                                <span class="block text-bq-small text-bq-text-muted">Tanpa alasan. Pelanggan hanya melihat tanggalnya tutup.</span>
                            @endif
                        </span>
                        <form method="POST" id="reopen-date-{{ $date['id'] }}" action="{{ route('owner.schedule.blocked-dates.delete', ['blockedDate' => $date['id'], 'tab' => 'closed']) }}">
                            @csrf
                            @method('DELETE')
                            <x-ui.button :aria-label="'Buka lagi '.$date['full']" x-on:click="$dispatch('open-confirm', { title: {{ \Illuminate\Support\Js::from('Buka lagi '.$date['full'].'?') }}, message: 'Slot kosong di tanggal ini bisa dipesan pelanggan lagi.', formId: $el.form.id, tone: 'primary', confirmText: 'Buka lagi', icon: 'calendar', trigger: $el })">Buka lagi</x-ui.button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($closedDates['past'] !== [])
            <details class="group border-t border-bq-border">
                <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-bq-text-muted sm:px-5 [&::-webkit-details-marker]:hidden">{{ count($closedDates['past']) }} tanggal sudah lewat <x-owner.icon name="chevron-down" class="size-4 transition-transform group-open:rotate-180" /></summary>
                <ul class="px-4 pb-3 sm:px-5">
                    @foreach ($closedDates['past'] as $date)
                        <li class="flex items-center gap-3 py-1.5"><x-ui.date-tile :day="$date['day']" :month="$date['month']" muted class="size-12!" /><span class="min-w-0"><span class="block text-bq-ink">{{ $date['full'] }}</span>@if ($date['reason'])<span class="block text-bq-small break-words text-bq-text-muted">{{ $date['reason'] }}</span>@endif</span></li>
                    @endforeach
                </ul>
            </details>
        @endif
    </section>

    <section class="bq-rows p-4 sm:p-5" aria-labelledby="weekly-title">
        <h2 id="weekly-title" class="text-bq-section text-bq-ink">Libur setiap minggu</h2>
        <ul class="my-3 grid grid-cols-7 gap-1.5" aria-hidden="true">
            @foreach ($weekdays as $label)
                @php $off = in_array($label, $weeklyClosed, true); @endphp
                <li @class(['grid h-12 place-content-center justify-items-center rounded-bq-small text-bq-small', 'border-[1.5px] border-dashed border-bq-selected-border text-bq-text-muted' => $hoursUnset, 'bg-bq-ink font-bold text-white' => ! $hoursUnset && $off, 'bg-bq-data-bg text-bq-data-text' => ! $hoursUnset && ! $off])>{{ mb_substr($label, 0, 3) }}@unless ($hoursUnset)<x-owner.icon :name="$off ? 'x' : 'check'" class="mt-0.5 size-3.5" />@endunless</li>
            @endforeach
        </ul>
        <p class="text-bq-text-muted">{{ $hoursUnset ? 'Jam buka belum diisi. Hari libur terlihat setelah disimpan.' : ($weeklyClosed === [] ? 'Buka setiap hari. Matikan satu hari di Jam buka untuk libur rutin.' : 'Tutup setiap '.implode(', ', $weeklyClosed).'.') }}</p>
        <x-ui.button class="mt-3 w-full" :href="route('owner.schedule', ['tab' => 'hours'])">Atur jam buka</x-ui.button>
    </section>
</div>
