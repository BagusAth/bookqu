{{-- Libur & tutup: the form in its place, the week with its fixed days off, then the closed dates ahead and the ones that passed. --}}
@if ($conflicts = session('blocked_date_conflicts'))
    <section id="blocked-date-conflicts" role="alert" class="grid gap-3 rounded-bq-panel bg-bq-danger-bg p-4 sm:p-5">
        <div>
            <h2 class="text-bq-section text-bq-ink">{{ \Carbon\Carbon::parse($conflicts['tanggal'])->locale('id')->translatedFormat('l, j F') }} belum bisa ditutup</h2>
            <p>Masih ada {{ count($conflicts['bookings']) }} booking aktif. Pindahkan atau batalkan dulu, lalu tutup lagi tanggalnya.</p>
        </div>
        <ul class="bq-rows">
            @foreach ($conflicts['bookings'] as $conflict)
                <li class="bq-row">
                    <x-ui.service-image :name="$conflict['layanan']" />
                    <span class="min-w-0 flex-1"><b class="block truncate text-bq-ink" title="{{ $conflict['namapelanggan'] }}">{{ $conflict['namapelanggan'] }}</b><span class="block truncate text-bq-small text-bq-text-muted">{{ str_replace(':', '.', $conflict['jam']) }}, {{ $conflict['layanan'] }}, {{ $conflict['booking_code'] }}</span></span>
                    <x-ui.button :href="route('owner.bookings', ['katakunci' => $conflict['booking_code']])" :aria-label="'Buka booking '.$conflict['namapelanggan']">Buka booking</x-ui.button>
                </li>
            @endforeach
        </ul>
    </section>
@endif

<x-owner.inline-form id="close-date" title="Tutup tanggal" description="Seharian penuh, untuk semua layanan." reopen-for="close-date">
    <form id="close-date-form" method="POST" action="{{ route('owner.schedule.availability', ['tab' => 'closed']) }}" class="grid max-w-xl gap-5"
        x-data="{ date: @js(old('tanggal_block', '')), booked: @js($bookedDates) }">
        @csrf
        <input type="hidden" name="_form" value="close-date">
        <x-ui.field label="Tanggal" for="close-date-day" name="tanggal_block" form="close-date">
            <x-ui.input id="close-date-day" type="date" name="tanggal_block" required :min="now('Asia/Jakarta')->toDateString()" x-model="date" />
        </x-ui.field>
        <x-ui.field label="Alasan (opsional)" for="close-reason" name="alasan" form="close-date" hint="Pelanggan membaca alasan ini di halaman booking.">
            <x-ui.input id="close-reason" name="alasan" :value="old('alasan')" maxlength="200" placeholder="Misalnya: Acara keluarga" />
        </x-ui.field>
        <p x-show="date && !booked[date]" x-cloak role="status" class="flex items-center gap-2.5 rounded-bq-control bg-bq-success-bg px-4 py-3 font-semibold text-bq-success"><x-owner.icon name="check" class="size-4.5" />Belum ada booking di tanggal ini. Aman untuk ditutup.</p>
        <p x-show="date && booked[date]" x-cloak role="status" class="flex items-center gap-2.5 rounded-bq-control bg-bq-warning-bg px-4 py-3 text-bq-warning"><x-owner.icon name="alert" class="size-4.5 shrink-0" /><span><span x-text="booked[date]"></span> booking aktif di tanggal ini. Pindahkan atau batalkan dulu.</span></p>
    </form>
    <x-slot:footer>
        <x-ui.button x-on:click="hide()">Batal</x-ui.button>
        <x-ui.button type="submit" form="close-date-form" variant="primary">Tutup tanggal</x-ui.button>
    </x-slot:footer>
</x-owner.inline-form>

<section class="bq-rows grid gap-x-6 gap-y-3 p-4 sm:p-5 @3xl/page:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)_auto] @3xl/page:items-center" aria-labelledby="weekly-title">
    <div class="min-w-0">
        <h2 id="weekly-title" class="text-bq-section text-bq-ink">Libur setiap minggu</h2>
        <p class="text-bq-text-muted">{{ $weeklyClosed === [] ? 'Belum ada. Matikan satu hari di Jam buka untuk libur rutin.' : implode(', ', $weeklyClosed).'.' }}</p>
    </div>
    <ul class="grid grid-cols-7 gap-1 sm:gap-1.5" aria-hidden="true">
        @foreach ($weekdays as $label)
            @php $off = in_array($label, $weeklyClosed, true); @endphp
            <li @class(['grid justify-items-center rounded-bq-small py-1.5 text-bq-small', 'bg-bq-surface-2 font-semibold text-bq-ink' => $off, 'text-bq-text-muted outline outline-bq-border' => ! $off])>{{ mb_substr($label, 0, 3) }}<span class="text-bq-phone-nav font-normal text-bq-text-muted">{{ $off ? 'Libur' : 'Buka' }}</span></li>
        @endforeach
    </ul>
    <x-ui.button class="justify-self-start" :href="route('owner.schedule', ['tab' => 'hours'])">Atur jam buka</x-ui.button>
</section>

<section class="bq-rows" aria-labelledby="dates-title">
    <h2 id="dates-title" class="px-4 pt-4 pb-3 text-bq-section text-bq-ink sm:px-5">Tanggal tutup</h2>
    @if ($closedDates['upcoming'] === [])
        <div class="border-t border-bq-border"><x-ui.empty title="Belum ada tanggal tutup" description="Tutup tanggal saat Anda libur, misalnya hari raya atau perawatan tempat. Pelanggan tidak bisa memesan di hari itu." icon="calendar" /></div>
    @else
        <ul class="border-t border-bq-border">
            @foreach ($closedDates['upcoming'] as $date)
                @php $daysLeft = (int) now('Asia/Jakarta')->startOfDay()->diffInDays(\Carbon\Carbon::parse($date['date'], 'Asia/Jakarta')); @endphp
                <li class="bq-row">
                    <x-ui.date-tile :day="$date['day']" :month="$date['month']" />
                    <span class="min-w-0 flex-1"><span class="block"><b class="text-bq-ink">{{ $date['weekday'] }}</b><span class="text-bq-text-muted">, {{ match ($daysLeft) { 0 => 'hari ini', 1 => 'besok', default => $daysLeft.' hari lagi' } }}</span></span><span class="block text-bq-small break-words text-bq-text-muted">{{ $date['reason'] ? 'Pelanggan membaca: '.$date['reason'] : 'Tanpa alasan' }}</span></span>
                    <form method="POST" id="reopen-date-{{ $date['id'] }}" action="{{ route('owner.schedule.blocked-dates.delete', ['blockedDate' => $date['id'], 'tab' => 'closed']) }}">
                        @csrf
                        @method('DELETE')
                        <x-ui.button :aria-label="'Buka lagi '.$date['full']" x-on:click="$dispatch('open-confirm', { title: {{ \Illuminate\Support\Js::from('Buka lagi '.$date['full'].'?') }}, message: 'Slot kosong di tanggal ini bisa dipesan pelanggan lagi.', formId: $el.form.id, tone: 'primary', confirmText: 'Buka lagi', trigger: $el })">Buka lagi</x-ui.button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
    @if ($closedDates['past'] !== [])
        <details class="group border-t border-bq-border">
            <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-bq-text-muted sm:px-5 [&::-webkit-details-marker]:hidden">{{ count($closedDates['past']) }} tanggal sudah lewat <x-owner.icon name="chevron-down" class="size-4 transition-transform group-open:rotate-180" /></summary>
            <ul class="grid gap-2 px-4 pb-4 text-bq-small text-bq-text-muted sm:px-5">
                @foreach ($closedDates['past'] as $date)<li>{{ $date['full'] }}{{ $date['reason'] ? ', '.$date['reason'] : '' }}</li>@endforeach
            </ul>
        </details>
    @endif
</section>
