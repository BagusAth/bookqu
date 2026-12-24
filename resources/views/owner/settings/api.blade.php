@if (! $apiAllowed)
    <x-owner.upgrade-prompt stage feature="API dan webhook" plan="Premium" title="Hubungkan BookQu dengan sistem Anda" description="Untuk bisnis yang punya aplikasi atau situs sendiri." :points="['Baca data booking dari aplikasi lain', 'Kabar otomatis setiap ada perubahan', 'Kirim ulang bila ada yang gagal']" />
@else
    <x-owner.field-error name="delivery" class="rounded-bq-panel bg-bq-danger-bg px-4 py-3 text-bq-body" />
    @isset($credential)
        <section class="rounded-bq-panel bg-bq-warning-bg p-4 sm:p-5" role="status" x-data="{ copied: false }">
            <h2 class="text-bq-section text-bq-ink">{{ $label }}</h2>
            <p class="text-bq-warning-copy">Salin sekarang. Nilai ini hanya tampil sekali.</p>
            <div class="mt-3 flex flex-wrap items-center gap-3 rounded-bq-control bg-bq-surface p-2 pl-4">
                <code x-ref="credential" class="min-w-0 flex-1 basis-52 break-all">{{ $credential }}</code>
                <x-ui.button icon="copy" x-on:click="Promise.resolve(navigator.clipboard?.writeText($refs.credential.textContent.trim()) ?? Promise.reject()).then(() => copied = true, () => $dispatch('toast', { type: 'error', message: 'Belum tersalin. Pilih teksnya lalu salin sendiri.' }))"><span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span></x-ui.button>
            </div>
        </section>
    @endisset

    <x-owner.inline-form id="buat-kunci" title="Buat kunci API" description="Aplikasi lain memakai kunci ini untuk membaca data bisnis Anda." reopen-for="buat-kunci">
        <form method="POST" action="{{ route('owner.api.keys.store') }}" id="form-kunci" class="max-w-2xl">
            @csrf
            <input type="hidden" name="_form" value="buat-kunci">
            <x-ui.field label="Nama kunci" for="key-name" name="name" form="buat-kunci" hint="Supaya Anda ingat dipakai di mana."><x-ui.input id="key-name" name="name" required maxlength="100" placeholder="Contoh: Aplikasi kasir" :value="old('_form') === 'buat-kunci' ? old('name') : ''" /></x-ui.field>
        </form>
        <x-slot:footer><x-ui.button x-on:click="hide()">Batal</x-ui.button><x-ui.button type="submit" form="form-kunci" variant="primary">Buat kunci</x-ui.button></x-slot:footer>
    </x-owner.inline-form>
    <x-owner.inline-form id="tambah-endpoint" title="Tambah endpoint" description="BookQu mengirim kabar ke alamat ini setiap ada perubahan booking." reopen-for="tambah-endpoint">
        <form method="POST" action="{{ route('owner.api.webhooks.store') }}" id="form-endpoint" class="grid max-w-2xl gap-4">
            @csrf
            <input type="hidden" name="_form" value="tambah-endpoint">
            <x-ui.field label="Nama endpoint" for="endpoint-name" name="name" form="tambah-endpoint"><x-ui.input id="endpoint-name" name="name" required maxlength="100" placeholder="Contoh: Sistem gudang" :value="old('_form') === 'tambah-endpoint' ? old('name') : ''" /></x-ui.field>
            <x-ui.field label="Alamat HTTPS" for="endpoint-url" name="url" form="tambah-endpoint"><x-ui.input id="endpoint-url" name="url" type="url" required maxlength="2048" pattern="https://.+" title="Alamat harus diawali https://" placeholder="https://" :value="old('url')" /></x-ui.field>
        </form>
        <x-slot:footer><x-ui.button x-on:click="hide()">Batal</x-ui.button><x-ui.button type="submit" form="form-endpoint" variant="primary">Tambah endpoint</x-ui.button></x-slot:footer>
    </x-owner.inline-form>

    {{-- Deliveries exist only once there is an address to send to; until then the two ways to connect stand side by side. --}}
    @php $showDeliveries = $endpoints->isNotEmpty() || $deliveries->isNotEmpty(); @endphp
    <div @class(['grid grid-cols-[minmax(0,1fr)] items-start gap-4', '@4xl/page:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]' => $showDeliveries])>
        <div @class(['grid grid-cols-[minmax(0,1fr)] gap-4', '@3xl/page:grid-cols-2' => ! $showDeliveries])>
            <section class="bq-rows" aria-labelledby="keys-title">
                <header class="flex flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-5"><div class="min-w-0 flex-1 basis-56"><h2 id="keys-title" class="text-bq-section text-bq-ink">Kunci API</h2><p class="text-bq-text-muted">{{ $keys->isEmpty() ? 'Belum ada kunci. ' : '' }}Aplikasi Anda membaca layanan, jadwal, booking, dan pelanggan dari BookQu.</p></div><x-ui.button icon="plus" x-data="{ away: {{ \Illuminate\Support\Js::from(request()->query('buka') === 'buat-kunci' || old('_form') === 'buat-kunci') }} }" x-show="! away" x-on:open-dialog.window="if ($event.detail.id === 'buat-kunci') away = true" x-on:dialog-closed.window="if ($event.detail.id === 'buat-kunci') away = false" x-on:click="$dispatch('open-dialog', { id: 'buat-kunci', trigger: $el })">Buat kunci</x-ui.button></header>
                @if ($keys->isNotEmpty())
                    <ul class="border-t border-bq-border">
                        @foreach ($keys as $key)
                            <li class="bq-row"><div class="min-w-0 flex-1"><b class="block truncate text-bq-ink" title="{{ $key->name }}">{{ $key->name }}</b><span class="text-bq-small text-bq-text-muted"><code>{{ $key->prefix }}…</code>, dibuat {{ \Carbon\Carbon::parse($key->created_at)->locale('id')->translatedFormat('j M Y') }}</span></div>
                                <form method="POST" action="{{ route('owner.api.keys.revoke', $key->id) }}" id="revoke-api-key-{{ $key->id }}" x-data>@csrf @method('DELETE')<x-ui.button variant="ghost" class="text-bq-danger hover:bg-bq-danger-bg" aria-label="Cabut kunci {{ $key->name }}" x-on:click="$dispatch('open-confirm', { title: 'Cabut kunci API?', message: 'Aplikasi yang memakai kunci ini langsung berhenti berfungsi.', detail: {{ \Illuminate\Support\Js::from($key->name) }}, formId: 'revoke-api-key-{{ $key->id }}', confirmText: 'Cabut kunci', tone: 'danger', trigger: $el })">Cabut</x-ui.button></form></li>
                        @endforeach
                    </ul>
                @endif
            </section>
            <section class="bq-rows" aria-labelledby="endpoints-title">
                <header class="flex flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-5"><div class="min-w-0 flex-1 basis-56"><h2 id="endpoints-title" class="text-bq-section text-bq-ink">Endpoint webhook</h2><p class="text-bq-text-muted">{{ $endpoints->isEmpty() ? 'Belum ada alamat tujuan. ' : '' }}BookQu mengabari sistem Anda setiap ada perubahan booking.</p></div><x-ui.button icon="plus" x-data="{ away: {{ \Illuminate\Support\Js::from(request()->query('buka') === 'tambah-endpoint' || old('_form') === 'tambah-endpoint') }} }" x-show="! away" x-on:open-dialog.window="if ($event.detail.id === 'tambah-endpoint') away = true" x-on:dialog-closed.window="if ($event.detail.id === 'tambah-endpoint') away = false" x-on:click="$dispatch('open-dialog', { id: 'tambah-endpoint', trigger: $el })">Tambah endpoint</x-ui.button></header>
                @if ($endpoints->isNotEmpty())
                    <ul class="border-t border-bq-border">
                        @foreach ($endpoints as $endpoint)
                            <li class="bq-row flex-wrap"><div class="min-w-0 flex-1 basis-52"><b class="block truncate text-bq-ink" title="{{ $endpoint->name }}">{{ $endpoint->name }}</b><span class="block text-bq-small break-all text-bq-text-muted">{{ $endpoint->url }}</span></div>
                                <form method="POST" action="{{ route('owner.api.webhooks.test', $endpoint->id) }}">@csrf<x-ui.button type="submit" aria-label="Kirim uji ke {{ $endpoint->name }}">Kirim uji</x-ui.button></form>
                                <form method="POST" action="{{ route('owner.api.webhooks.destroy', $endpoint->id) }}" id="delete-webhook-{{ $endpoint->id }}" x-data>@csrf @method('DELETE')<x-ui.button variant="ghost" class="text-bq-danger hover:bg-bq-danger-bg" aria-label="Hapus {{ $endpoint->name }}" x-on:click="$dispatch('open-confirm', { title: 'Hapus endpoint?', message: 'BookQu berhenti mengirim kabar ke alamat ini.', detail: {{ \Illuminate\Support\Js::from($endpoint->name) }}, formId: 'delete-webhook-{{ $endpoint->id }}', confirmText: 'Hapus', tone: 'danger', trigger: $el })">Hapus</x-ui.button></form></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
        @if ($showDeliveries)
        <section class="bq-rows" aria-labelledby="deliveries-title">
            <h2 id="deliveries-title" class="px-4 pt-4 pb-3 text-bq-section text-bq-ink sm:px-5">Pengiriman terakhir</h2>
            @forelse ($deliveries as $delivery)
                <div class="border-t border-bq-border px-4 py-3 sm:px-5" title="{{ $delivery->event_id }}">
                    <div class="flex items-start justify-between gap-3"><x-ui.status-dot :tone="match ($delivery->status) { 'delivered' => 'success', 'failed' => 'danger', 'pending' => 'warning', default => 'neutral' }" class="min-w-0 font-semibold break-all text-bq-ink">{{ $delivery->event_name }}</x-ui.status-dot><span class="bq-num shrink-0 text-bq-small text-bq-text-muted">{{ \Carbon\Carbon::parse($delivery->created_at)->locale('id')->translatedFormat(\Carbon\Carbon::parse($delivery->created_at)->isToday() ? 'H.i' : 'j M H.i') }}</span></div>
                    <p class="mt-0.5 text-bq-small text-bq-text-muted">{{ $delivery->status_label }}, {{ $delivery->attempts }} percobaan{{ $delivery->http_status !== null ? ', HTTP '.$delivery->http_status.' dalam '.$delivery->elapsed_ms.' ms' : '' }}</p>
                    @if ($delivery->can_redeliver)
                        <form method="POST" action="{{ route('owner.api.webhooks.redeliver', $delivery->id) }}" class="mt-2">@csrf<x-ui.button type="submit">Kirim ulang</x-ui.button></form>
                    @elseif ($delivery->status !== 'pending')
                        <p class="text-bq-small text-bq-text-muted">{{ $delivery->endpoint_id ? 'Data untuk kirim ulang sudah tidak tersedia.' : 'Endpoint sudah dihapus.' }}</p>
                    @endif
                </div>
            @empty
                <p class="border-t border-bq-border px-4 py-4 text-bq-text-muted sm:px-5">Belum ada pengiriman. Tekan Kirim uji untuk mencoba.</p>
            @endforelse
        </section>
        @endif
    </div>
@endif
