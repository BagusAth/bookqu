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
                    <x-ui.button variant="danger" x-on:click="$dispatch('open-confirm', { title: 'Putuskan Google Calendar?', message: 'Booking baru tidak masuk lagi ke kalender Anda. Yang sudah ada tetap di sana.', formId: 'disconnect-calendar', confirmText: 'Putuskan', tone: 'danger', trigger: $el })">Putuskan</x-ui.button>
                </form>
            </div>
        @else
            <form method="POST" action="{{ route('owner.settings.integrations.calendar.connect') }}">@csrf<x-ui.button type="submit" variant="primary">Hubungkan Google Calendar</x-ui.button></form>
        @endif
    </section>
    @endif

    <form method="POST" action="{{ route('owner.settings.integrations.tracking') }}" data-guard="{{ $errors->any() ? 'edited' : '' }}" x-data="{ sending: false }" x-on:submit="sending = true" class="bq-rows">
        @csrf
        @method('PUT')
        <div class="px-4 pt-4 pb-3 sm:px-5">
            <h2 class="text-bq-section text-bq-ink">Ukur pengunjung halaman booking</h2>
            <p class="text-bq-text-muted">Isi yang Anda pakai saja. Kosongkan bila tidak dipakai.</p>
        </div>
        @foreach ([
            ['chart', 'Google Analytics', 'Lihat dari mana pengunjung halaman booking datang.', 'google_analytics_id', 'Measurement ID', $googleAnalytics, 'G-[A-Z0-9]+', 'Contoh: G-ABC123XYZ', 'Diawali G- lalu huruf besar atau angka'],
            ['globe', 'Meta Pixel', 'Ukur hasil iklan Instagram dan Facebook Anda.', 'meta_pixel_id', 'Pixel ID', $metaPixel, '[0-9]{8,24}', 'Hanya angka', '8 sampai 24 angka'],
        ] as [$icon, $title, $description, $field, $label, $value, $pattern, $placeholder, $rule])
            <section class="grid items-center gap-x-6 gap-y-3 border-t border-bq-border p-4 sm:p-5 @3xl/page:grid-cols-2" aria-labelledby="{{ $field }}-title">
                <div class="flex items-center gap-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-bq-control bg-bq-primary-light text-bq-primary" aria-hidden="true"><x-owner.icon :name="$icon" class="size-6" /></span>
                    <div class="min-w-0"><h3 id="{{ $field }}-title" class="font-bold text-bq-ink">{{ $title }}</h3><p class="text-bq-text-muted">{{ $description }}</p></div>
                </div>
                <x-ui.field :label="$label" :for="$field" :name="$field"><x-ui.input :id="$field" :name="$field" maxlength="24" :pattern="$pattern" :title="$rule" :placeholder="$placeholder" :value="old($field, $value)" autocomplete="off" /></x-ui.field>
            </section>
        @endforeach
        <div class="border-t border-bq-border px-4 py-3 sm:px-5">@include('owner.settings.save', ['save' => 'Simpan'])</div>
    </form>
    <section class="rounded-bq-panel border border-bq-border px-4 text-bq-text-muted sm:px-5" aria-label="Yang tidak perlu dihubungkan">
        <p class="flex items-center gap-3 py-3"><x-owner.icon name="check" class="size-5 shrink-0 text-bq-success" /><span><b class="text-bq-ink">Dikelola BookQu.</b> Pembayaran online, bukti booking, dan email pengingat tidak perlu dihubungkan.</span></p>
        @if (! $connected && ! $configured)
            <p class="flex items-center gap-3 border-t border-bq-border py-3"><x-owner.icon name="calendar" class="size-5 shrink-0" /><span><b class="text-bq-ink">Google Calendar belum tersedia.</b> Booking Anda tetap lengkap di Kalender BookQu.</span></p>
        @endif
    </section>
@endif
