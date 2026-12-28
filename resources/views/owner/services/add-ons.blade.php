@extends('owner.layouts.app')

@section('title', 'Tambahan')

@section('content')
{{-- ── Tab Tambahan ── small goods and extras a customer can add while booking; the form opens in its place. --}}
@php
    $oldForm = $errors->any() && is_string(old('_form')) ? old('_form') : '';
    $editingId = preg_match('/^addon-edit-([1-9][0-9]*)$/', $oldForm, $match) ? (int) $match[1] : null;
    $restore = ($oldForm === 'addon-create' || $editingId !== null)
        ? \Illuminate\Support\Arr::only(old(), ['name', 'description', 'price', 'stock', 'is_active', 'service_ids']) + ['id' => $editingId]
        : null;
    $never = $counts[''] === 0 && $search === '';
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
    refill(data, trigger) {
        this.edit(data, trigger);
        setTimeout(() => { const field = document.getElementById('addon-stock'); field.focus(); field.select(); }, 60);
    },
    refused() { return this.formKey === @js($oldForm); },
    init() {
        const old = @js($restore);
        if (old) this.$nextTick(() => this.edit(old));
    }
}">
    <x-owner.page-header lift title="Tambahan" :purpose="$never ? 'Barang atau jasa kecil yang bisa dipilih saat memesan.' : 'Dipilih pelanggan saat memesan. '.($monthSales > 0 ? 'Bulan ini menambah '.\App\Support\Rupiah::format($monthSales).'.' : 'Belum terjual bulan ini.')">
        @unless ($never)
            <x-slot:action><x-ui.button id="btn-add-addon" variant="primary" icon="plus" x-on:click="edit(null, $el)">Buat tambahan</x-ui.button></x-slot:action>
        @endunless
    </x-owner.page-header>

    @include('owner.services.tabs', ['active' => 'add-ons', 'showAddOns' => true])

    <x-owner.inline-form id="addon-form" icon="sparkle" title="Buat tambahan" title-expr="item.id ? 'Ubah tambahan' : 'Buat tambahan'" description="Muncul saat pelanggan memesan layanan yang dipilih di sini.">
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
                <section aria-label="Yang dilihat pelanggan" class="rounded-bq-panel bg-bq-primary-light p-4">
                    <p class="mb-2.5 font-semibold text-bq-ink">Yang dilihat pelanggan</p>
                    <div class="flex items-center gap-3 rounded-bq-control bg-bq-surface p-3 shadow-bq-card" x-bind:class="(!item.is_active || String(item.stock) === '0') && 'opacity-60'">
                        <span class="min-w-0 flex-1"><b class="block break-words text-bq-ink" x-text="(item.name || '').trim() || 'Nama tambahan'"></b><span class="line-clamp-2 text-bq-small text-bq-text-muted" x-show="item.description" x-text="item.description"></span></span>
                        <b class="bq-num shrink-0 text-bq-ink" x-text="'+Rp' + new Intl.NumberFormat('id-ID').format(Math.max(0, Number(item.price) || 0))"></b>
                        <span aria-hidden="true" class="grid size-9 shrink-0 place-items-center rounded-bq-small bg-bq-primary-light text-bq-primary"><x-owner.icon name="plus" class="size-4" /></span>
                    </div>
                    <p class="mt-2.5 text-bq-small text-bq-text-muted" x-text="!item.is_active ? 'Belum tampil karena tidak bisa dipilih.' : (String(item.stock) === '0' ? 'Tidak bisa dipilih karena stoknya habis.' : ((item.service_ids || []).length === 0 ? 'Belum tampil. Pilih dulu layanannya.' : 'Tampil di ' + item.service_ids.length + ' layanan.'))"></p>
                </section>
            </div>
            <div class="grid content-start gap-4">
                <fieldset class="grid gap-2">
                    <legend class="bq-label mb-2">Ditawarkan di</legend>
                    @include('owner.partials.service-choices', ['model' => 'item.service_ids'])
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
            <x-slot:action><x-ui.button id="btn-add-addon" variant="primary" icon="plus" x-on:click="edit(null, $el)">Buat tambahan</x-ui.button></x-slot:action>
        </x-owner.first-time>
    @else
        <div class="flex flex-wrap items-center gap-2">
            @if ($counts['hampir'] + $counts['habis'] > 0 || $stock !== '')
                <nav aria-label="Saring menurut stok" class="flex flex-wrap gap-2">
                    @foreach (['' => 'Semua', 'hampir' => 'Hampir habis', 'habis' => 'Habis'] as $key => $label)
                        <a href="{{ route('owner.services', array_filter(['tab' => 'add-ons', 'stok' => $key, 'search' => $search])) }}" @if ($stock === $key) aria-current="true" @endif
                            @class(['bq-chip min-h-11 shadow-bq-card max-sm:px-3', 'bq-chip-on' => $stock === $key])>{{ $label }} <b class="bq-num">{{ $counts[$key] }}</b></a>
                    @endforeach
                </nav>
            @endif
            @if ($search !== '' || $counts[''] > 5)
                <form method="GET" action="{{ route('owner.services') }}" role="search" class="min-w-0 flex-1 basis-56">
                    <input type="hidden" name="tab" value="add-ons">
                    @if ($stock !== '')<input type="hidden" name="stok" value="{{ $stock }}">@endif
                    <x-ui.search wide class="border-transparent shadow-bq-card" name="search" label="Cari tambahan" :value="$search" />
                </form>
            @endif
        </div>

        @if ($items->isEmpty())
            <section class="bq-panel">
                @if ($search !== '')
                    <x-ui.empty icon="search" title="Tambahan tidak ditemukan" description="Coba kata kunci lain.">
                        <x-slot:action><x-ui.button :href="route('owner.services', ['tab' => 'add-ons'])">Tampilkan semua</x-ui.button></x-slot:action>
                    </x-ui.empty>
                @else
                    <x-ui.empty icon="check" tone="success" :title="$stock === 'habis' ? 'Tidak ada yang habis' : 'Tidak ada yang hampir habis'" :description="$stock === 'habis' ? 'Semua tambahan masih bisa dipilih pelanggan.' : 'Tambahan dengan sisa '.\App\Domain\Booking\AddOnStock::LOW.' atau kurang muncul di sini.'" />
                @endif
            </section>
        @else
            <ul class="grid grid-cols-[minmax(0,1fr)] gap-4 @3xl/page:grid-cols-2" aria-label="Daftar tambahan">
                @foreach ($items as $item)
                    @include('owner.services.partials.add-on')
                @endforeach
            </ul>
            @if ($items->hasPages())<x-ui.pager :paginator="$items" noun="tambahan" class="border-0 px-0" />@endif
            <p class="flex items-start gap-2 text-bq-text-muted"><x-owner.icon name="info" class="mt-px size-4.5" />Stok berkurang saat booking dibayar. Tambahan yang habis tidak bisa dipilih pelanggan.</p>
        @endif
    @endif
</div>
@endsection
