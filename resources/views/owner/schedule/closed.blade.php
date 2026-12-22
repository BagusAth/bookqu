{{-- Libur & tutup: the form in its place, closed dates ahead, the weekly day off beside it. --}}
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

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,1fr)_19rem]">
    @if ($closedDates['upcoming'] === [])
        <section class="bq-rows"><x-ui.empty title="Belum ada tanggal tutup" description="Tutup tanggal saat Anda libur, misalnya hari raya atau perawatan tempat. Pelanggan tidak bisa memesan di hari itu." icon="calendar" /></section>
    @else
        <ul class="bq-rows" aria-label="Tanggal tutup">
            @foreach ($closedDates['upcoming'] as $date)
                <li class="bq-row">
                    <x-ui.date-tile :day="$date['day']" :month="$date['month']" />
                    <span class="min-w-0 flex-1"><b class="block text-bq-ink">{{ $date['weekday'] }}</b><span class="block text-bq-small break-words text-bq-text-muted">{{ $date['reason'] ? 'Pelanggan membaca: '.$date['reason'] : 'Tanpa alasan' }}</span></span>
                    <form method="POST" id="reopen-date-{{ $date['id'] }}" action="{{ route('owner.schedule.blocked-dates.delete', ['blockedDate' => $date['id'], 'tab' => 'closed']) }}">
                        @csrf
                        @method('DELETE')
                        <x-ui.button :aria-label="'Buka lagi '.$date['full']" x-on:click="$dispatch('open-confirm', { title: {{ \Illuminate\Support\Js::from('Buka lagi '.$date['full'].'?') }}, message: 'Slot kosong di tanggal ini bisa dipesan pelanggan lagi.', formId: $el.form.id, tone: 'primary', confirmText: 'Buka lagi', trigger: $el })">Buka lagi</x-ui.button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
        <section class="bq-rows grid justify-items-start gap-3 p-4 sm:p-5">
            <div>
                <h2 class="text-bq-section text-bq-ink">Libur setiap minggu</h2>
                <p class="text-bq-text-muted">{{ $weeklyClosed === [] ? 'Belum ada. Matikan satu hari di Jam buka untuk libur rutin.' : implode(', ', $weeklyClosed).'.' }}</p>
            </div>
            <x-ui.button :href="route('owner.schedule', ['tab' => 'hours'])">Atur jam buka</x-ui.button>
        </section>
        @if ($closedDates['past'] !== [])
            <details class="group bq-rows">
                <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 font-semibold sm:px-5 [&::-webkit-details-marker]:hidden">{{ count($closedDates['past']) }} tanggal sudah lewat <x-owner.icon name="chevron-down" class="size-4 transition-transform group-open:rotate-180" /></summary>
                <ul class="grid gap-2 px-4 pb-4 text-bq-small text-bq-text-muted sm:px-5">
                    @foreach ($closedDates['past'] as $date)<li>{{ $date['full'] }}{{ $date['reason'] ? ', '.$date['reason'] : '' }}</li>@endforeach
                </ul>
            </details>
        @endif
    </div>
</div>
