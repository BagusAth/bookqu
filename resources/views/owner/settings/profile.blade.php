@php $prefix = $storefrontUrl ? \Illuminate\Support\Str::of($storefrontUrl)->after('://')->beforeLast('/').'/' : 'bookqu.id/'; @endphp

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,7fr)_minmax(0,3fr)]"
    x-data="{ sending: false, initials(name) { return (name.match(/[\p{L}\p{N}]\S*/gu) ?? []).slice(0, 2).map((word) => [...word][0]).join('').toUpperCase(); }, name: @js(old('namabisnis', $tenant->namabisnis) ?? ''), text: @js(old('deskripsi', $tenant->deskripsi) ?? ''), phone: @js(old('nomorhp', $tenant->nomorhp) ?? ''), address: @js(old('alamat', $tenant->alamat) ?? ''), slug: @js(old('slug', $tenant->slug) ?? '') }">
    <form method="POST" action="{{ route('owner.settings.profile') }}" id="settings-profile" data-guard="{{ $errors->any() ? 'edited' : '' }}" class="grid grid-cols-[minmax(0,1fr)] gap-4"
        x-on:submit="
            if (slug.trim() !== @js($tenant->slug) && @js((bool) $tenant->slug) && ! $event.submitter?.hasAttribute('data-rename-confirmed')) {
                $event.preventDefault();
                $dispatch('open-dialog', { id: 'settings-rename', trigger: $event.submitter });
                return;
            }
            sending = true;
        ">
        @csrf
        <section class="bq-rows overflow-clip" aria-label="Identitas">
            <x-ui.panel-head title="Identitas" description="Nama dan alamat yang dilihat pelanggan" icon="tag" />
            <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-5">
            <x-ui.field label="Nama bisnis" for="input-namabisnis" name="namabisnis"><x-ui.input id="input-namabisnis" name="namabisnis" x-model="name" required maxlength="150" :value="old('namabisnis', $tenant->namabisnis)" autocomplete="organization" /></x-ui.field>
            <x-ui.field label="Jenis bisnis" for="input-jenisbisnis" name="jenisbisnis"><x-ui.input id="input-jenisbisnis" name="jenisbisnis" required maxlength="150" :value="old('jenisbisnis', $tenant->jenisbisnis)" /></x-ui.field>
            <x-ui.field label="Alamat link booking" for="input-slug" name="slug" class="sm:col-span-2" hint="Huruf kecil, angka, dan tanda hubung. Bila diubah, link, kode QR, dan poster lama berhenti berfungsi.">
                <span class="flex min-w-0 items-center rounded-bq-control border border-bq-disabled bg-bq-background focus-within:outline-2 focus-within:outline-bq-primary"><span class="max-w-1/2 shrink-0 truncate pl-3 text-bq-text-muted">{{ $prefix }}</span><input id="input-slug" name="slug" x-model="slug" required maxlength="150" pattern="[a-z0-9]+(-[a-z0-9]+)*" title="Huruf kecil, angka, dan tanda hubung" value="{{ old('slug', $tenant->slug) }}" autocapitalize="none" spellcheck="false" class="bq-input w-full min-w-0 rounded-l-none border-0 pl-1.5 outline-none"></span>
            </x-ui.field>
            <x-ui.field label="Deskripsi" for="input-deskripsi" name="deskripsi" class="sm:col-span-2"><x-ui.textarea id="input-deskripsi" name="deskripsi" x-model="text" maxlength="1000" rows="3">{{ old('deskripsi', $tenant->deskripsi) }}</x-ui.textarea></x-ui.field>
            </div>
        </section>
        <section class="bq-rows overflow-clip" aria-label="Kontak dan lokasi">
            <x-ui.panel-head title="Kontak dan lokasi" description="Ke mana pelanggan bertanya dan datang" icon="whatsapp" />
            <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-5">
            <x-ui.field label="WhatsApp" for="input-nomorhp" name="nomorhp"><x-ui.input type="tel" id="input-nomorhp" name="nomorhp" x-model="phone" required maxlength="20" :value="old('nomorhp', $tenant->nomorhp)" autocomplete="tel" /></x-ui.field>
            <x-ui.field label="Email bisnis" for="input-business-email" name="business_email" hint="Boleh dikosongkan."><x-ui.input type="email" id="input-business-email" name="business_email" maxlength="150" :value="old('business_email', $tenant->business_email)" /></x-ui.field>
            <x-ui.field label="Alamat" for="input-alamat" name="alamat" class="sm:col-span-2"><x-ui.input id="input-alamat" name="alamat" x-model="address" required maxlength="255" :value="old('alamat', $tenant->alamat)" /></x-ui.field>
            <x-ui.field label="Link Google Maps" for="input-map-url" name="map_url"><x-ui.input type="url" id="input-map-url" name="map_url" maxlength="2048" placeholder="https://maps.app.goo.gl/…" :value="old('map_url', $tenant->map_url)" /></x-ui.field>
            <x-ui.field label="Zona waktu" for="input-zone"><x-ui.input id="input-zone" value="WIB, Asia/Jakarta" readonly class="bg-bq-background" /></x-ui.field>
            </div>
        </section>
        @include('owner.settings.save', ['save' => 'Simpan profil'])
    </form>

    <aside class="rounded-bq-panel bg-bq-primary-light p-4 sm:p-5" aria-label="Yang dilihat pelanggan">
        <p class="mb-3 font-semibold text-bq-text">Yang dilihat pelanggan</p>
        <div class="max-w-sm overflow-clip rounded-bq-control bg-bq-surface shadow-bq-card">
            <x-ui.service-image :src="$profileImage" :name="$tenant->jenisbisnis" class="aspect-video w-full" />
            <div class="p-4">
                @if ($tenant->logo_url)
                    <img src="{{ $tenant->logo_url }}" alt="" class="relative -mt-10 mb-2 size-14 rounded-bq-control border-3 border-bq-surface bg-bq-surface object-cover">
                @else
                    <span class="relative -mt-10 mb-2 grid size-14 place-items-center rounded-bq-control border-3 border-bq-surface bg-bq-primary-light text-bq-section font-bold text-bq-primary" aria-hidden="true" x-text="initials(name) || 'BQ'">{{ \App\Support\Initials::of($tenant->namabisnis) ?: 'BQ' }}</span>
                @endif
                <p class="text-bq-section break-words text-bq-ink" x-text="name || 'Nama bisnis'"></p>
                <p class="mt-1 line-clamp-4 break-words text-bq-text-muted" x-text="text || 'Deskripsi singkat bisnis Anda.'"></p>
                <p class="mt-3 flex gap-2"><x-owner.icon name="whatsapp" class="mt-0.5 size-4.5 shrink-0" /><span class="min-w-0 break-words" x-text="phone"></span></p>
                <p class="mt-1.5 flex gap-2"><svg class="mt-0.5 size-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-6.2 7-11.5a7 7 0 1 0-14 0C5 14.8 12 21 12 21Z" /><circle cx="12" cy="9.5" r="2.5" /></svg><span class="min-w-0 break-words" x-text="address"></span></p>
            </div>
        </div>
        @if ($storefrontUrl)<a class="bq-link mt-2 inline-flex min-h-11 items-center gap-2 font-semibold" href="{{ $storefrontUrl }}" target="_blank" rel="noopener">Buka halaman booking<x-owner.icon name="external" class="size-4.5" /></a>@endif
    </aside>

    <x-owner.dialog id="settings-rename" icon="link" title="Ubah alamat booking?">
        <div class="grid gap-2">
            <p class="rounded-bq-control bg-bq-background px-4 py-3 break-all text-bq-text-muted line-through"><span class="sr-only">Alamat lama: </span>{{ $prefix }}{{ $tenant->slug }}</p>
            <p class="rounded-bq-control bg-bq-primary-light px-4 py-3 font-bold break-all text-bq-ink"><span class="sr-only">Alamat baru: </span>{{ $prefix }}<span x-text="slug.trim()"></span></p>
            <p class="mt-2 flex gap-3 rounded-bq-control bg-bq-warning-bg px-4 py-3 text-bq-warning-copy"><x-owner.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>Link lama, kode QR, dan poster yang sudah tercetak <b>berhenti berfungsi</b>. Ganti juga di bio Instagram Anda.</span></p>
        </div>
        <x-slot:footer>
            <x-ui.button x-on:click="slug = {{ \Illuminate\Support\Js::from($tenant->slug) }}; $dispatch('close-dialog', { id: 'settings-rename' })">Pakai alamat lama</x-ui.button>
            <x-ui.button type="submit" form="settings-profile" variant="primary" data-rename-confirmed>Ubah alamat</x-ui.button>
        </x-slot:footer>
    </x-owner.dialog>
</div>
