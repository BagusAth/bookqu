@if (! $integrationsAllowed)
    <x-owner.upgrade-prompt stage feature="Integrasi" plan="Basic+" title="Hubungkan alat yang sudah Anda pakai" :points="['Booking masuk ke Google Calendar', 'Google Analytics di halaman booking', 'Meta Pixel untuk iklan Anda']" />
@else
    @if ($connected || $configured)
    <section class="bq-rows flex flex-wrap items-center gap-x-4 gap-y-3 p-4 sm:p-5" aria-labelledby="calendar-title">
        <span @class(['grid size-12 shrink-0 place-items-center rounded-bq-control', 'bg-bq-success-bg text-bq-success' => $connected, 'bg-bq-primary-light text-bq-primary' => ! $connected]) aria-hidden="true"><x-owner.icon name="calendar" class="size-6" /></span>
        <div class="min-w-0 flex-1 basis-60">
            <h2 id="calendar-title" class="font-bold text-bq-ink">Google Calendar</h2>
            <p class="text-bq-text-muted">{{ $connected ? 'Terhubung. Booking terkonfirmasi masuk ke kalender utama Anda.' : 'Booking terkonfirmasi dan perubahannya masuk ke kalender utama Anda.' }}</p>
            @error('calendar')<p class="font-medium text-bq-danger" role="alert">{{ $message }}</p>@enderror
        </div>
        @if ($connected)
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('owner.settings.integrations.calendar.test') }}">@csrf<x-ui.button type="submit">Tes koneksi</x-ui.button></form>
                <form method="POST" action="{{ route('owner.settings.integrations.calendar.disconnect') }}" id="disconnect-calendar" x-data>
                    @csrf @method('DELETE')
                    <x-ui.button variant="danger" x-on:click="$dispatch('open-confirm', { title: 'Putuskan Google Calendar?', message: 'Booking baru tidak masuk lagi ke kalender Anda. Yang sudah ada tetap di sana.', formId: 'disconnect-calendar', icon: 'calendar', confirmText: 'Putuskan', tone: 'danger', trigger: $el })">Putuskan</x-ui.button>
                </form>
            </div>
        @else
            <form method="POST" action="{{ route('owner.settings.integrations.calendar.connect') }}">@csrf<x-ui.button type="submit" variant="primary">Hubungkan Google Calendar</x-ui.button></form>
        @endif
    </section>
    @endif

    <form method="POST" action="{{ route('owner.settings.integrations.tracking') }}" data-guard="{{ $errors->any() ? 'edited' : '' }}" x-data="{ sending: false }" x-on:submit="sending = true" class="grid grid-cols-[minmax(0,1fr)] gap-4" aria-label="Ukur pengunjung halaman booking">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-[minmax(0,1fr)] gap-4 @2xl/page:grid-cols-2">
            {{-- Both only count page views of the booking pages; nothing about a booking or its amount is sent. --}}
            @foreach ([
                ['chart', 'brand', 'Google Analytics', 'Lihat dari mana pengunjung halaman booking datang.', 'google_analytics_id', 'Measurement ID', $googleAnalytics, 'G-[A-Z0-9]+', 'Contoh: G-ABC123XYZ', 'Diawali G- lalu huruf besar atau angka'],
                ['meta', 'data', 'Meta Pixel', 'Lihat kunjungan dari iklan Instagram dan Facebook Anda.', 'meta_pixel_id', 'Pixel ID', $metaPixel, '[0-9]{8,24}', 'Hanya angka', '8 sampai 24 angka'],
            ] as [$icon, $tone, $title, $description, $field, $label, $value, $pattern, $placeholder, $rule])
                <section class="bq-rows flex flex-col overflow-clip" aria-labelledby="{{ $field }}-title">
                    @include('owner.settings.flow', ['from' => ['globe', 'Halaman booking'], 'to' => [$icon, $title], 'carries' => null, 'tone' => $tone])
                    <div class="grid flex-1 grid-cols-[minmax(0,1fr)] content-between gap-3.5 p-4 sm:p-5">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2"><h2 id="{{ $field }}-title" class="text-bq-section text-bq-ink">{{ $title }}</h2><x-ui.badge :tone="filled($value) ? 'success' : 'neutral'">{{ filled($value) ? 'Terpasang' : 'Belum diisi' }}</x-ui.badge></div>
                            <p>{{ $description }}</p>
                        </div>
                        <x-ui.field :label="$label" :for="$field" :name="$field"><x-ui.input :id="$field" :name="$field" maxlength="24" :pattern="$pattern" :title="$rule" :placeholder="$placeholder" :value="old($field, $value)" autocomplete="off" /></x-ui.field>
                    </div>
                </section>
            @endforeach
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3"><p class="px-1 text-bq-text-muted">Isi yang Anda pakai saja. Kosongkan bila tidak dipakai.</p><div class="max-sm:w-full">@include('owner.settings.save', ['save' => 'Simpan'])</div></div>
    </form>

    <section class="bq-rows p-4 sm:p-5" aria-labelledby="managed-title">
        <h2 id="managed-title" class="text-bq-section text-bq-ink">Dikelola BookQu</h2>
        <p class="text-bq-small text-bq-text-muted">Tidak perlu dihubungkan.</p>
        <ul class="mt-3.5 grid grid-cols-[minmax(0,1fr)] gap-2.5 @2xl/page:grid-cols-2">
            @foreach (array_filter([
                ['wallet', 'Pembayaran online', 'QRIS, virtual account, dan e-wallet', true],
                ['mail', 'Email booking', 'Bukti booking dan pengingat', true],
                ! $connected && ! $configured ? ['calendar', 'Google Calendar belum tersedia', 'Booking Anda tetap lengkap di Kalender BookQu.', false] : null,
            ]) as [$icon, $title, $text, $ready])
                <li @class(['flex items-center gap-3.5 rounded-bq-panel px-4 py-3.5 text-bq-ink', 'bg-bq-success-bg' => $ready, 'bg-bq-surface-2 @2xl/page:col-span-2' => ! $ready])>
                    <span aria-hidden="true" @class(['grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-surface', $ready ? 'text-bq-success' : 'text-bq-text-muted'])><x-owner.icon :name="$icon" class="size-5" /></span>
                    <span class="min-w-0 flex-1"><b class="block">{{ $title }}</b><span class="block text-bq-small">{{ $text }}</span></span>
                    @if ($ready)<x-owner.icon name="check" class="size-5 shrink-0 text-bq-success" /><span class="sr-only">Sudah aktif</span>@endif
                </li>
            @endforeach
        </ul>
    </section>
@endif
