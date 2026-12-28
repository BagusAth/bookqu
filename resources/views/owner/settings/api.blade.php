@if (! $apiAllowed)
    <x-owner.upgrade-prompt stage feature="API dan webhook" plan="Premium" title="Hubungkan BookQu dengan sistem Anda" description="Untuk bisnis yang punya aplikasi atau situs sendiri." :points="['Baca data booking dari aplikasi lain', 'Kabar otomatis setiap ada perubahan', 'Kirim ulang bila ada yang gagal']" />
@else
    <x-owner.field-error name="delivery" class="rounded-bq-panel bg-bq-danger-bg px-4 py-3 text-bq-body" />
    @isset($credential)
        <section class="overflow-clip rounded-bq-panel bg-bq-warning-bg" role="status" x-data="{ copied: false }">
            <x-ui.panel-head tone="now" icon="lock" :title="$label" description="Salin sekarang. Nilai ini hanya tampil sekali." />
            <div class="mx-4 mb-4 flex sm:mx-5 sm:mb-5 flex-wrap items-center gap-3 rounded-bq-control bg-bq-surface p-2 pl-4">
                <code x-ref="credential" class="min-w-0 flex-1 basis-52 break-all">{{ $credential }}</code>
                <x-ui.button icon="copy" x-on:click="Promise.resolve(navigator.clipboard?.writeText($refs.credential.textContent.trim()) ?? Promise.reject()).then(() => copied = true, () => $dispatch('toast', { type: 'error', message: 'Belum tersalin. Pilih teksnya lalu salin sendiri.' }))"><span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span></x-ui.button>
            </div>
        </section>
    @endisset

    <x-owner.inline-form id="buat-kunci" icon="lock" title="Kunci API baru" description="Aplikasi lain memakai kunci ini untuk membaca data bisnis Anda." reopen-for="buat-kunci">
        <form method="POST" action="{{ route('owner.api.keys.store') }}" id="form-kunci" class="max-w-2xl">
            @csrf
            <input type="hidden" name="_form" value="buat-kunci">
            <x-ui.field label="Nama kunci" for="key-name" name="name" form="buat-kunci" hint="Supaya Anda ingat dipakai di mana."><x-ui.input id="key-name" name="name" required maxlength="100" placeholder="Contoh: Aplikasi kasir" :value="old('_form') === 'buat-kunci' ? old('name') : ''" /></x-ui.field>
        </form>
        <x-slot:footer><x-ui.button x-on:click="hide()">Batal</x-ui.button><x-ui.button type="submit" form="form-kunci" variant="primary">Buat kunci</x-ui.button></x-slot:footer>
    </x-owner.inline-form>
    <x-owner.inline-form id="tambah-endpoint" icon="bell" title="Tambah alamat" description="BookQu mengirim kabar ke alamat ini setiap ada perubahan booking." reopen-for="tambah-endpoint">
        <form method="POST" action="{{ route('owner.api.webhooks.store') }}" id="form-endpoint" class="grid max-w-2xl gap-4">
            @csrf
            <input type="hidden" name="_form" value="tambah-endpoint">
            <x-ui.field label="Nama sistem" for="endpoint-name" name="name" form="tambah-endpoint"><x-ui.input id="endpoint-name" name="name" required maxlength="100" placeholder="Contoh: Sistem gudang" :value="old('_form') === 'tambah-endpoint' ? old('name') : ''" /></x-ui.field>
            <x-ui.field label="Alamat HTTPS" for="endpoint-url" name="url" form="tambah-endpoint"><x-ui.input id="endpoint-url" name="url" type="url" required maxlength="2048" pattern="https://.+" title="Alamat harus diawali https://" placeholder="https://" :value="old('url')" /></x-ui.field>
        </form>
        <x-slot:footer><x-ui.button x-on:click="hide()">Batal</x-ui.button><x-ui.button type="submit" form="form-endpoint" variant="primary">Tambah alamat</x-ui.button></x-slot:footer>
    </x-owner.inline-form>

    @php
        // Hides an opening button while its form is open on the page.
        $away = fn (string $id): string => '{ away: '.\Illuminate\Support\Js::from(request()->query('buka') === $id || old('_form') === $id).' }';
    @endphp
    <div class="grid grid-cols-[minmax(0,1fr)] gap-4 @3xl/page:grid-cols-2">
        <section class="bq-rows flex flex-col overflow-clip" aria-labelledby="keys-title">
            @include('owner.settings.flow', ['from' => ['logo', 'BookQu'], 'to' => ['services', 'Aplikasi Anda'], 'carries' => 'Data', 'tone' => 'brand'])
            <div class="grid flex-1 grid-cols-[minmax(0,1fr)] content-start gap-3.5 p-4 sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1 basis-56"><h2 id="keys-title" class="text-bq-section text-bq-ink">Aplikasi Anda mengambil data</h2><p class="text-bq-text-muted">Buat satu kunci untuk tiap aplikasi. Bisa dicabut kapan saja.</p></div>
                    <x-ui.button :variant="$keys->isEmpty() ? 'primary' : 'secondary'" icon="plus" x-data="{{ $away('buat-kunci') }}" x-show="! away" x-on:open-dialog.window="if ($event.detail.id === 'buat-kunci') away = true" x-on:dialog-closed.window="if ($event.detail.id === 'buat-kunci') away = false" x-on:click="$dispatch('open-dialog', { id: 'buat-kunci', trigger: $el })">Buat kunci</x-ui.button>
                </div>
                <ul class="flex flex-wrap gap-2" aria-label="Data yang bisa diambil">@foreach (['Layanan', 'Jadwal', 'Booking', 'Pelanggan'] as $name)<li class="rounded-bq-small bg-bq-surface-2 px-2.5 py-0.5 text-bq-small font-semibold text-bq-ink">{{ $name }}</li>@endforeach</ul>
                @if ($keys->isNotEmpty())
                    <div class="overflow-clip rounded-bq-control border border-bq-border">
                        <h3 class="bg-bq-primary-light px-4 py-2.5 font-semibold text-bq-ink">{{ $keys->count() }} kunci aktif</h3>
                        <ul>
                            @foreach ($keys as $key)
                                <li class="flex items-center gap-3 border-t border-bq-border px-4 py-2.5 first:border-t-0"><div class="min-w-0 flex-1"><b class="block truncate text-bq-ink" title="{{ $key->name }}">{{ $key->name }}</b><span class="text-bq-small text-bq-text-muted"><code>{{ $key->prefix }}…</code>, dibuat {{ \Carbon\Carbon::parse($key->created_at)->locale('id')->translatedFormat('j M Y') }}</span></div>
                                    <form method="POST" action="{{ route('owner.api.keys.revoke', $key->id) }}" id="revoke-api-key-{{ $key->id }}" x-data>@csrf @method('DELETE')<x-ui.button variant="ghost" class="text-bq-danger hover:bg-bq-danger-bg" aria-label="Cabut kunci {{ $key->name }}" x-on:click="$dispatch('open-confirm', { title: 'Cabut kunci API?', message: 'Aplikasi yang memakai kunci ini langsung berhenti berfungsi.', detail: {{ \Illuminate\Support\Js::from($key->name) }}, icon: 'lock', formId: 'revoke-api-key-{{ $key->id }}', confirmText: 'Cabut kunci', tone: 'danger', trigger: $el })">Cabut</x-ui.button></form></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <details class="group" @if ($keys->isEmpty()) open @endif>
                    <summary class="flex min-h-11 cursor-pointer list-none items-center gap-1.5 text-bq-small font-semibold text-bq-text-muted">Contoh permintaan<x-owner.icon name="chevron-down" class="size-4.5 transition-transform group-open:rotate-180" /></summary>
                    <pre class="bq-code" tabindex="0" aria-label="Contoh permintaan dan jawabannya"><code><i>GET</i> {{ route('api.v1.index', ['resource' => 'bookings']) }}
Authorization: Bearer <u>bq_kunci_anda</u>

{ "data": [{ "booking_code": "BKQ-20261229-AB12CD34",
    "namapelanggan": "Rina Kusuma",
    "jam": "09:00:00",
    "status": "paid" }] }</code></pre>
                    <p class="mt-2 text-bq-small text-bq-text-muted">Ganti <code>bookings</code> dengan <code>services</code>, <code>schedules</code>, atau <code>customers</code>. Tiap halaman berisi 50 baris; tambahkan <code>?page=2</code> untuk berikutnya.</p>
                </details>
            </div>
        </section>

        <section class="bq-rows flex flex-col overflow-clip" aria-labelledby="endpoints-title">
            @include('owner.settings.flow', ['from' => ['logo', 'BookQu'], 'to' => ['bell', 'Sistem Anda'], 'carries' => 'Kabar', 'tone' => 'data'])
            <div class="grid flex-1 grid-cols-[minmax(0,1fr)] content-start gap-3.5 p-4 sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1 basis-56"><h2 id="endpoints-title" class="text-bq-section text-bq-ink">BookQu mengabari sistem Anda</h2><p class="text-bq-text-muted">Setiap ada perubahan booking, dikirim ke alamat yang Anda isi.</p></div>
                    <x-ui.button icon="plus" x-data="{{ $away('tambah-endpoint') }}" x-show="! away" x-on:open-dialog.window="if ($event.detail.id === 'tambah-endpoint') away = true" x-on:dialog-closed.window="if ($event.detail.id === 'tambah-endpoint') away = false" x-on:click="$dispatch('open-dialog', { id: 'tambah-endpoint', trigger: $el })">Tambah alamat</x-ui.button>
                </div>
                <ul class="flex flex-wrap gap-2" aria-label="Kabar yang dikirim">@foreach ($events as $event => $name)<li class="rounded-bq-small bg-bq-surface-2 px-2.5 py-0.5 text-bq-small font-semibold text-bq-ink" title="{{ $event }}">{{ $name }}</li>@endforeach</ul>
                @if ($endpoints->isNotEmpty())
                    <div class="overflow-clip rounded-bq-control border border-bq-border">
                        <h3 class="bg-bq-success-bg px-4 py-2.5 font-semibold text-bq-ink">{{ $endpoints->count() }} alamat dikabari</h3>
                        <ul>
                            @foreach ($endpoints as $endpoint)
                                <li class="flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-bq-border px-4 py-2.5 first:border-t-0"><div class="min-w-0 flex-1 basis-44"><b class="block truncate text-bq-ink" title="{{ $endpoint->name }}">{{ $endpoint->name }}</b><span class="block text-bq-small break-all text-bq-text-muted">{{ $endpoint->url }}</span></div>
                                    <div class="flex gap-1.5">
                                        <form method="POST" action="{{ route('owner.api.webhooks.test', $endpoint->id) }}">@csrf<x-ui.button type="submit" aria-label="Kirim uji ke {{ $endpoint->name }}">Kirim uji</x-ui.button></form>
                                        <form method="POST" action="{{ route('owner.api.webhooks.destroy', $endpoint->id) }}" id="delete-webhook-{{ $endpoint->id }}" x-data>@csrf @method('DELETE')<x-ui.button variant="ghost" class="text-bq-danger hover:bg-bq-danger-bg" aria-label="Hapus {{ $endpoint->name }}" x-on:click="$dispatch('open-confirm', { title: 'Hapus alamat ini?', message: 'BookQu berhenti mengirim kabar ke alamat ini.', detail: {{ \Illuminate\Support\Js::from($endpoint->name) }}, icon: 'trash', formId: 'delete-webhook-{{ $endpoint->id }}', confirmText: 'Hapus', tone: 'danger', trigger: $el })">Hapus</x-ui.button></form>
                                    </div></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <details class="group" @if ($endpoints->isEmpty()) open @endif>
                    <summary class="flex min-h-11 cursor-pointer list-none items-center gap-1.5 text-bq-small font-semibold text-bq-text-muted">Contoh kabar<x-owner.icon name="chevron-down" class="size-4.5 transition-transform group-open:rotate-180" /></summary>
                    <pre class="bq-code" tabindex="0" aria-label="Contoh kabar yang dikirim"><code><i>POST</i> https://sistem-anda.com/kabar
X-BookQu-Timestamp: 1798509600
X-BookQu-Signature: <u>sha256=…</u>

{ "id": "6f1c2a9e-…",
  "event": "booking.paid",
  "subject_id": 1042 }</code></pre>
                    <p class="mt-2 text-bq-small text-bq-text-muted"><code>subject_id</code> adalah nomor <code>id</code> booking. Tanda tangannya HMAC SHA-256 dari waktu, titik, lalu isi kabar, dengan kunci rahasia yang tampil saat alamat ditambahkan.</p>
                </details>
            </div>
        </section>
    </div>

    {{-- Deliveries exist only once there is an address to send to. --}}
    <section class="bq-rows overflow-clip" aria-labelledby="deliveries-title">
        @if ($endpoints->isEmpty() && $deliveries->isEmpty())
            <div class="flex items-center gap-3.5 p-4 sm:p-5"><span aria-hidden="true" class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-surface-2 text-bq-ink"><x-owner.icon name="clock" /></span><div><h2 id="deliveries-title" class="font-semibold text-bq-ink">Pengiriman terakhir muncul di sini</h2><p class="text-bq-text-muted">Setelah ada alamat, Anda bisa mengirim uji dan mengirim ulang yang gagal.</p></div></div>
        @else
            <x-ui.panel-head icon="clock" title="Pengiriman terakhir" :description="$deliveries->isEmpty() ? 'Belum ada pengiriman. Tekan Kirim uji untuk mencoba.' : ($deliveries->count() === 1 ? 'Satu kabar terakhir.' : $deliveries->count().' kabar terakhir.')" />
            <ul>
                @foreach ($deliveries as $delivery)
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-bq-border px-4 py-3 first:border-t-0 sm:px-5">
                        <div class="min-w-0 flex-1 basis-56">
                            <x-ui.status-dot :tone="match ($delivery->status) { 'delivered' => 'success', 'failed' => 'danger', 'pending' => 'warning', default => 'neutral' }" class="font-semibold wrap-anywhere text-bq-ink">{{ $delivery->event_label }}{{ $delivery->endpoint_name !== null ? ', ke '.$delivery->endpoint_name : '' }}</x-ui.status-dot>
                            <p class="mt-0.5 text-bq-small text-bq-text-muted">{{ $delivery->status_label }}.</p>
                            @if (! $delivery->can_redeliver && $delivery->status !== 'pending')<p class="text-bq-small text-bq-text-muted">{{ $delivery->endpoint_id ? 'Data untuk kirim ulang sudah tidak tersedia.' : 'Alamatnya sudah dihapus.' }}</p>@endif
                            <details class="group">
                                <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-1.5 text-bq-small font-semibold text-bq-text-muted">Rincian teknis<x-owner.icon name="chevron-down" class="size-4 transition-transform group-open:rotate-180" /></summary>
                                <p class="pb-1 text-bq-small wrap-anywhere text-bq-text-muted">{{ $delivery->event_name }}{{ $delivery->http_status !== null ? ', jawaban HTTP '.$delivery->http_status.' dalam '.number_format((int) $delivery->elapsed_ms, 0, ',', '.').' ms' : ', belum ada jawaban' }}. ID {{ $delivery->event_id }}</p>
                            </details>
                        </div>
                        <span class="bq-num shrink-0 text-bq-small text-bq-text-muted">{{ \Carbon\Carbon::parse($delivery->created_at)->locale('id')->translatedFormat(\Carbon\Carbon::parse($delivery->created_at)->isToday() ? 'H.i' : 'j M H.i') }}</span>
                        @if ($delivery->can_redeliver)<form method="POST" action="{{ route('owner.api.webhooks.redeliver', $delivery->id) }}">@csrf<x-ui.button type="submit">Kirim ulang</x-ui.button></form>@endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endif
