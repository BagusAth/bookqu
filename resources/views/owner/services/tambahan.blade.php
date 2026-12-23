{{-- ── Tab Tambahan ── small goods and extras a customer can add while booking; the form opens in its place. --}}
@php
    $oldForm = $errors->any() && is_string(old('_form')) ? old('_form') : '';
    $editingId = preg_match('/^addon-edit-([1-9][0-9]*)$/', $oldForm, $match) ? (int) $match[1] : null;
    $restore = ($oldForm === 'addon-create' || $editingId !== null)
        ? \Illuminate\Support\Arr::only(old(), ['name', 'description', 'price', 'stock', 'is_active', 'service_ids']) + ['id' => $editingId]
        : null;
    $never = $items->isEmpty() && $search === '';
@endphp
<div class="bq-page" x-data="{
    item: {},
    formKey: '',
    edit(data, trigger) {
        this.item = { name: '', price: '', description: '', stock: '', is_active: '1', service_ids: [], ...data };
        this.item.service_ids = Array.isArray(this.item.service_ids) ? this.item.service_ids.map(String) : [];
        this.item.is_active = String(this.item.is_active) === '1';
        this.formKey = this.item.id ? 'addon-edit-' + this.item.id : 'addon-create';
        $dispatch('open-dialog', { id: 'addon-form', trigger });
    },
    refused() { return this.formKey === @js($oldForm); },
    init() {
        const old = @js($restore);
        if (old) this.$nextTick(() => this.edit(old));
    }
}">
    <x-owner.page-header lift title="Tambahan" :purpose="$never ? 'Barang atau jasa kecil yang bisa dipilih saat memesan.' : 'Dipilih pelanggan saat memesan. '.($monthSales > 0 ? 'Bulan ini menambah '.\App\Support\Rupiah::format($monthSales).'.' : 'Belum terjual bulan ini.')">
        @unless ($never)
            <x-slot:action><x-ui.button id="btn-add-addon" variant="primary" icon="plus" x-on:click="edit(null, $el)">Tambah tambahan</x-ui.button></x-slot:action>
        @endunless
    </x-owner.page-header>

    @include('owner.services.tabs', ['active' => 'add-ons', 'showAddOns' => true])

    <x-owner.inline-form id="addon-form" title="Tambah tambahan" title-expr="item.id ? 'Ubah tambahan' : 'Tambah tambahan'" description="Muncul saat pelanggan memesan layanan yang dipilih di sini.">
        <form id="addon-form-fields" method="POST" class="grid grid-cols-[minmax(0,1fr)] gap-x-8 gap-y-4 lg:grid-cols-2"
            x-bind:action="item.id ? @js(route($itemRoute.'.update', ['id' => '__ID__'])).replace('__ID__', encodeURIComponent(item.id)) : @js(route($itemRoute.'.store'))">
            @csrf
            <input type="hidden" name="_method" value="PUT" x-bind:disabled="!item.id">
            <input type="hidden" name="_form" x-bind:value="formKey">
            <div class="grid content-start gap-4">
                <div class="grid gap-1.5">
                    <label for="addon-name" class="bq-label">Nama</label>
                    <x-ui.input id="addon-name" name="name" x-model="item.name" required maxlength="150" placeholder="Misalnya Cetak foto 4R" />
                    <x-owner.field-error name="name" x-show="refused()" />
                </div>
                <div class="grid gap-1.5">
                    <label for="addon-description" class="bq-label">Keterangan (opsional)</label>
                    <x-ui.textarea id="addon-description" name="description" x-model="item.description" maxlength="500" rows="2" />
                    <x-owner.field-error name="description" x-show="refused()" />
                </div>
                <div class="grid grid-cols-2 items-start gap-4">
                    <div class="grid gap-1.5">
                        <label for="addon-price" class="bq-label">Harga (Rp)</label>
                        <x-ui.input id="addon-price" name="price" type="number" inputmode="numeric" x-model="item.price" step="0.01" min="0" required />
                        <x-owner.field-error name="price" x-show="refused()" />
                    </div>
                    <div class="grid gap-1.5">
                        <label for="addon-stock" class="bq-label">Stok</label>
                        <x-ui.input id="addon-stock" name="stock" type="number" inputmode="numeric" x-model="item.stock" min="0" placeholder="Tanpa batas" />
                        <p class="bq-hint">Kosongkan bila tidak terbatas.</p>
                        <x-owner.field-error name="stock" x-show="refused()" />
                    </div>
                </div>
            </div>
            <div class="grid content-start gap-4">
                <fieldset class="grid gap-2">
                    <legend class="bq-label mb-2">Ditawarkan di</legend>
                    <div class="flex flex-wrap gap-2">
                        @forelse ($services as $service)
                            <x-ui.choice-chip name="service_ids[]" :value="$service->id" :label="$service->namalayanan" x-model="item.service_ids" />
                        @empty
                            <p class="text-bq-text-muted">Belum ada layanan. <a class="bq-link" href="{{ route('owner.services.create') }}">Tambah layanan</a></p>
                        @endforelse
                    </div>
                    <p x-show="(item.service_ids || []).length === 0" x-cloak class="bq-hint">Tanpa layanan, tambahan ini belum terlihat pelanggan.</p>
                    <x-owner.field-error name="service_ids" x-show="refused()" />
                    <x-owner.field-error name="service_ids.*" x-show="refused()" />
                </fieldset>
                <div class="border-t border-bq-border pt-1">
                    <input type="hidden" name="is_active" value="0">
                    <x-ui.switch end name="is_active" value="1" label="Bisa dipilih pelanggan" x-model="item.is_active" />
                    <x-owner.field-error name="is_active" x-show="refused()" />
                </div>
            </div>
        </form>
        <x-slot:footer>
            <x-ui.button x-on:click="hide()">Batal</x-ui.button>
            <x-ui.button type="submit" variant="primary" form="addon-form-fields">Simpan tambahan</x-ui.button>
        </x-slot:footer>
    </x-owner.inline-form>

    @if ($never)
        <x-owner.first-time title="Tambah penghasilan dari tiap booking" scene="podcast"
            description="Tawarkan cetak foto, sewa properti, atau minuman. Pelanggan memilihnya saat memesan dan harganya langsung masuk total.">
            <x-slot:action><x-ui.button id="btn-add-addon" variant="primary" icon="plus" x-on:click="edit(null, $el)">Tambah tambahan</x-ui.button></x-slot:action>
        </x-owner.first-time>
    @else
        @if ($search !== '' || $items->count() > 5)
            <form method="GET" action="{{ route('owner.services') }}" role="search">
                <input type="hidden" name="tab" value="add-ons">
                <x-ui.search wide class="border-transparent shadow-bq-card" name="search" label="Cari tambahan" :value="$search" />
            </form>
        @endif

        @if ($items->isEmpty())
            <x-ui.empty title="Tambahan tidak ditemukan" description="Coba kata kunci lain.">
                <x-slot:action><x-ui.button :href="route('owner.services', ['tab' => 'add-ons'])">Tampilkan semua</x-ui.button></x-slot:action>
            </x-ui.empty>
        @else
            <ul class="bq-rows" aria-label="Daftar tambahan">
                <li class="flex items-center gap-3 px-4 py-3 text-bq-small text-bq-text-muted max-md:hidden sm:px-5" aria-hidden="true"><span class="flex-1">Tambahan</span><span class="w-28 text-right">Harga</span><span class="w-28">Sisa stok</span><span class="w-28 max-lg:hidden">Ditawarkan di</span><span class="w-16 text-right">Terjual</span><span class="w-11"></span></li>
                @foreach ($items as $item)
                    @php
                        $payload = ['price' => (float) $item->price] + $item->only(['id', 'name', 'description', 'stock']) + ['is_active' => $item->is_active ? '1' : '0', 'service_ids' => $item->services->modelKeys()];
                        $offered = $item->services->pluck('namalayanan')->join(', ');
                        $stock = $item->stock === null ? 'Tanpa batas' : ((int) $item->stock === 0 ? 'Habis' : $item->stock.' tersisa');
                    @endphp
                    <li class="bq-row flex-wrap">
                        <span class="min-w-0 flex-1">
                            <b class="line-clamp-2 text-bq-ink" title="{{ $item->name }}">{{ $item->name }}</b>
                            <span class="block truncate text-bq-small text-bq-text-muted" title="{{ $item->description }}">{{ $item->is_active ? $item->description : 'Tidak bisa dipilih pelanggan' }}</span>
                            <span class="block text-bq-small text-bq-text-muted md:hidden">{{ $stock }}, {{ $sales[$item->id] ?? 0 }} terjual</span>
                        </span>
                        <strong class="bq-num text-right md:w-28">{{ \App\Support\Rupiah::format($item->price) }}</strong>
                        <span @class(['w-28 max-md:hidden', 'font-semibold text-bq-danger' => $stock === 'Habis', 'text-bq-text-muted' => $item->stock === null])>{{ $stock }}</span>
                        <span class="flex w-28 -space-x-2.5 max-lg:hidden" title="{{ $offered }}">
                            @forelse ($item->services->take(3) as $service)<x-ui.service-image :src="$service->picture_url" class="size-9 rounded-lg ring-2 ring-bq-surface" />@empty<span class="text-bq-small text-bq-text-muted">Belum ditawarkan</span>@endforelse
                            @if ($item->services->count() > 3)<span class="grid size-9 place-items-center rounded-lg bg-bq-primary-light text-bq-small font-bold text-bq-primary ring-2 ring-bq-surface">+{{ $item->services->count() - 3 }}</span>@endif
                        </span>
                        <b class="w-16 text-right text-bq-ink tabular-nums max-md:hidden">{{ $sales[$item->id] ?? 0 }}</b>
                        <x-ui.menu framed :id="'addon-actions-'.$item->id" :label="'Tindakan '.$item->name">
                            <button role="menuitem" tabindex="-1" type="button" x-on:click="edit(@js($payload), $el)">Ubah</button>
                            <form method="POST" action="{{ route($itemRoute.'.toggle', $item->id) }}" class="grid">
                                @csrf
                                @method('PATCH')
                                <button role="menuitem" tabindex="-1" type="submit">{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                            <form id="delete-addon-{{ $item->id }}" method="POST" action="{{ route($itemRoute.'.destroy', $item->id) }}" class="grid">
                                @csrf
                                @method('DELETE')
                                <button role="menuitem" tabindex="-1" type="button" class="text-bq-danger"
                                    x-on:click="$dispatch('open-confirm', { title: 'Hapus tambahan?', message: 'Yakin ingin menghapus ' + @js($item->name) + '?', formId: $el.form.id, tone: 'danger' })">Hapus</button>
                            </form>
                        </x-ui.menu>
                    </li>
                @endforeach
            </ul>
            <p class="flex items-start gap-2.5 rounded-bq-panel bg-bq-primary-light px-4 py-3.5 sm:px-5"><x-owner.icon name="info" class="mt-0.5 size-4.5 text-bq-primary" />Stok berkurang saat booking dibayar. Tambahan yang habis tidak bisa dipilih pelanggan.</p>
        @endif
    @endif
</div>
