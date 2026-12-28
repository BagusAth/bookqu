{{-- ── Tab Kategori ── what customers can filter by, then a card per category with its services; the form opens in its place above the list. --}}
@php
    $isSearching = $filters['search'] !== '' || $filters['status'] !== 'all';
@endphp

<x-owner.inline-form id="category-form-dialog" icon="tag" title="Kategori" description="Pelanggan memakai ini untuk menyaring layanan." title-expr="category.id ? 'Ubah kategori' : 'Tambah kategori'">
    <form id="category-form" method="POST" enctype="multipart/form-data" class="grid gap-x-8 gap-y-4 lg:grid-cols-2"
          x-bind:action="category.id ? url(@js($categoryUpdateUrl), category.id) : @js(route('owner.categories.store'))">
        @csrf
        <input type="hidden" name="_method" value="PUT" x-bind:disabled="!category.id">
        <input type="hidden" name="_form" x-bind:value="category.id ? 'category-edit-' + category.id : 'category-create'">
        <input type="hidden" name="editing_id" x-bind:value="category.id || ''">

        <div class="grid content-start gap-4">
            <div class="grid gap-1.5">
                <label for="category-name" class="bq-label">Nama kategori</label>
                <x-ui.input id="category-name" name="name" required maxlength="100" x-model="category.name" placeholder="Misalnya Prewedding" />
                <x-owner.field-error name="name" :form="$oldForm" x-show="categoryError()" />
            </div>
            <div class="grid gap-1.5">
                <label for="category-description" class="bq-label">Keterangan (opsional)</label>
                <x-ui.textarea id="category-description" name="description" rows="2" maxlength="500" x-model="category.description" placeholder="Muncul di bawah nama kategori" />
                <x-owner.field-error name="description" :form="$oldForm" x-show="categoryError()" />
            </div>
            <fieldset>
                <legend class="bq-label mb-2">Warna kartu</legend>
                <div class="flex flex-wrap gap-2.5">
                    @foreach ($colors as $key => $color)
                        <label class="bq-swatch" title="{{ $color['label'] }}" style="background-color: {{ $color['hex'] }}">
                            <input type="radio" name="color" value="{{ $key }}" x-model="category.color" class="sr-only">
                            <span class="sr-only">{{ $color['label'] }}</span>
                        </label>
                    @endforeach
                </div>
                {{-- Customers do not see this colour: it marks the card of the category on this page. --}}
                <div class="mt-3 grid gap-1.5">
                    <p class="bq-hint">Hanya untuk Anda, di daftar kategori:</p>
                    <div class="bq-category-head rounded-bq-panel! pr-4!" x-bind:style="'--category: ' + (@js(array_column($colors, 'hex')) [@js(array_keys($colors)).indexOf(category.color)] ?? 'transparent')">
                        <b aria-hidden="true" class="bq-num bq-category-number" x-text="category.sort_order || 1"></b>
                        <b class="line-clamp-2 min-w-0 text-base leading-5.5 break-words text-bq-ink" x-text="(category.name || '').trim() || 'Nama kategori'"></b>
                    </div>
                </div>
                <x-owner.field-error name="color" :form="$oldForm" x-show="categoryError()" />
            </fieldset>
            <section aria-label="Yang dilihat pelanggan" class="rounded-bq-panel bg-bq-primary-light p-4">
                <p class="mb-2.5 font-semibold text-bq-ink">Yang dilihat pelanggan</p>
                <div class="flex min-w-0 flex-wrap gap-2" x-bind:class="category.is_active || 'opacity-60'">
                    <span class="bq-filter-pill bg-bq-ink text-white">Semua</span>
                    <span class="bq-filter-pill"><span class="truncate" x-text="(category.name || '').trim() || 'Nama kategori'"></span></span>
                </div>
                <p class="mt-2.5 text-bq-small text-bq-text-muted" x-text="category.is_active ? 'Tampil bila ada layanan yang bisa dipesan di dalamnya.' : 'Disembunyikan. Layanannya tetap bisa dipesan.'"></p>
            </section>
        </div>
        <div class="grid content-start gap-4">
            <div class="grid gap-1.5">
                <label for="category-order" class="bq-label">Urutan tampil</label>
                <x-ui.input id="category-order" class="sm:max-w-36" name="sort_order" type="number" inputmode="numeric" min="0" max="9999" step="1" x-model="category.sort_order" />
                <p class="bq-hint">Angka kecil tampil lebih dulu.</p>
                <x-owner.field-error name="sort_order" :form="$oldForm" x-show="categoryError()" />
            </div>
            <div class="grid gap-1.5">
                <p class="bq-label">Gambar (opsional)</p>
                <div class="flex items-center gap-3" x-data="{ file: '' }">
                    <template x-if="category.imageUrl && !category.remove_image && !file"><img x-bind:src="category.imageUrl" alt="" class="size-20 rounded-bq-control object-cover"></template>
                    <label class="bq-thumb-upload">
                        <x-owner.icon name="upload" class="size-5" />Unggah<span class="sr-only"> gambar kategori</span>
                        <input id="category-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" x-on:change="file = $event.target.files[0]?.name ?? ''">
                    </label>
                    <span x-show="file" x-cloak class="min-w-0 truncate text-bq-small text-bq-ink" x-text="file" x-bind:title="file" role="status"></span>
                </div>
                <p class="bq-hint">JPG, PNG, atau WEBP, paling besar 5 MB.</p>
                <x-owner.field-error name="image" :form="$oldForm" x-show="categoryError()" />
                <span x-show="category.imageUrl" x-cloak><x-ui.checkbox name="remove_image" value="1" label="Hapus gambar" x-model="category.remove_image" /></span>
            </div>
            <div class="border-t border-bq-border pt-2">
                <input type="hidden" name="is_active" value="0">
                <x-ui.switch end name="is_active" value="1" label="Tampil di halaman booking" x-model="category.is_active" />
                <x-owner.field-error name="is_active" :form="$oldForm" x-show="categoryError()" />
            </div>
        </div>
    </form>
    <x-slot:footer>
        <x-ui.button x-on:click="$dispatch('close-dialog', { id: 'category-form-dialog' })">Batal</x-ui.button>
        <x-ui.button type="submit" variant="primary" form="category-form">Simpan kategori</x-ui.button>
    </x-slot:footer>
</x-owner.inline-form>

@if (count($categories) === 0 && ! $isSearching)
    <x-owner.first-time title="Kelompokkan layanan Anda" scene="wisuda"
        description="Kategori membantu pelanggan menemukan layanan, misalnya Wisuda, Keluarga, atau Prewedding. Cocok bila layanan Anda lebih dari lima.">
        <x-slot:action><x-ui.button variant="primary" icon="plus" x-on:click="openCategory(null, $el)">Tambah kategori</x-ui.button></x-slot:action>
    </x-owner.first-time>
@else
    <section class="rounded-bq-panel bg-bq-primary-light p-4 sm:p-5" aria-labelledby="category-filter-title">
        <h2 id="category-filter-title" class="mb-3 text-base font-semibold text-bq-ink">Saringan di halaman booking</h2>
        @if ($filterNames === [])
            <p class="text-bq-text-muted">Belum ada. Kategori muncul di sini bila tampil dan punya layanan yang bisa dipesan.</p>
        @else
            <ul class="flex max-h-72 min-w-0 flex-wrap gap-2 overflow-y-auto">
                @foreach (['Semua', ...$filterNames] as $name)
                    <li @class(['bq-filter-pill', 'bg-bq-ink text-white' => $loop->first]) title="{{ $name }}"><span class="truncate">{{ $name }}</span></li>
                @endforeach
            </ul>
        @endif
    </section>

    @if (count($categories) > 5 || $isSearching)
        <form method="GET" action="{{ route('owner.categories') }}" class="flex flex-wrap items-center gap-2" role="search">
            <x-ui.search class="min-w-0 flex-1 basis-full sm:basis-56" name="search" label="Cari kategori" placeholder="Cari nama atau keterangan" :value="$filters['search']" />
            <x-ui.select name="status" aria-label="Status" class="min-w-0 flex-1 basis-36 sm:max-w-44" onchange="this.form.requestSubmit()">
                <option value="all" @selected($filters['status'] === 'all')>Semua status</option>
                <option value="active" @selected($filters['status'] === 'active')>Tampil</option>
                <option value="inactive" @selected($filters['status'] === 'inactive')>Disembunyikan</option>
            </x-ui.select>
            <x-ui.select name="sort" aria-label="Urutkan" class="min-w-0 flex-1 basis-36 sm:max-w-48" onchange="this.form.requestSubmit()">
                <option value="order" @selected($filters['sort'] === 'order')>Urutan tampil</option>
                <option value="newest" @selected($filters['sort'] === 'newest')>Terbaru</option>
                <option value="name_asc" @selected($filters['sort'] === 'name_asc')>Nama A sampai Z</option>
                <option value="name_desc" @selected($filters['sort'] === 'name_desc')>Nama Z sampai A</option>
                <option value="services" @selected($filters['sort'] === 'services')>Layanan terbanyak</option>
            </x-ui.select>
        </form>
    @endif

    @if (count($categories) === 0)
        <section class="bq-panel">
        <x-ui.empty icon="search" title="Tidak ada kategori yang cocok" description="Ubah pencarian atau status untuk melihat kategori lain.">
            <x-slot:action><x-ui.button :href="route('owner.categories')">Tampilkan semua</x-ui.button></x-slot:action>
        </x-ui.empty>
        </section>
    @else
        <ul class="grid grid-cols-[minmax(0,1fr)] gap-4" aria-label="Daftar kategori">
            @foreach ($categories as $row)
                @php $servicesUrl = route('owner.services', ['tab' => 'layanan', 'category' => $row['id']]); @endphp
                <li class="bq-panel bq-category" style="--category: {{ $row['colorHex'] }}">
                    <div class="bq-category-head">
                        <b aria-hidden="true" class="bq-num bq-category-number">{{ $loop->iteration }}</b>
                        <div class="min-w-0">
                            <h2 class="line-clamp-2 text-base leading-5.5 font-bold text-bq-ink" title="{{ $row['name'] }}">{{ $row['name'] }}</h2>
                            <p class="text-bq-small text-bq-text">{{ $row['serviceCount'] }} layanan, {{ $row['isActive'] ? 'tampil' : 'disembunyikan' }}</p>
                            @if ($row['description'])<p class="line-clamp-2 text-bq-small text-bq-text-muted max-md:hidden" title="{{ $row['description'] }}">{{ $row['description'] }}</p>@endif
                        </div>
                    </div>
                    <div class="bq-category-services">
                        @forelse ($row['services'] as $service)
                            <a href="{{ route('owner.services.edit', $service['id']) }}" title="Ubah {{ $service['name'] }}" class="flex min-w-0 items-center gap-2.5 rounded-bq-control bg-bq-background p-2 hover:bg-bq-surface-2">
                                <x-ui.service-image :src="$service['picture']" class="size-11 rounded-bq-small" />
                                <span class="min-w-0"><b class="line-clamp-2 leading-tight break-words text-bq-ink">{{ $service['name'] }}</b><span class="bq-num block text-bq-small text-bq-text-muted">{{ $service['note'] }}</span></span>
                            </a>
                        @empty
                            <p class="col-span-full self-center text-bq-text-muted">Belum ada layanan. Pilih kategori ini saat mengubah layanan.</p>
                        @endforelse
                        @if ($row['serviceCount'] > count($row['services']))
                            <a class="bq-link col-span-full inline-flex min-h-11 items-center" href="{{ $servicesUrl }}">Lihat {{ $row['serviceCount'] - count($row['services']) }} layanan lainnya</a>
                        @endif
                    </div>
                    <x-ui.menu :id="'category-actions-'.$row['id']" :label="'Tindakan '.$row['name']" class="self-center @max-3xl/page:absolute! @max-3xl/page:top-2.5 @max-3xl/page:right-1.5 [&>.bq-btn]:text-bq-text-muted">
                        <button role="menuitem" tabindex="-1" type="button" x-on:click="openCategory(@js([
                            'id' => $row['id'], 'name' => $row['name'], 'description' => $row['description'], 'color' => $row['color'],
                            'sort_order' => $row['sortOrder'], 'is_active' => $row['isActive'], 'imageUrl' => $row['imageUrl'],
                        ]), $el)">Ubah</button>
                        <a role="menuitem" tabindex="-1" href="{{ $servicesUrl }}">Lihat layanan</a>
                        <form method="POST" action="{{ route('owner.categories.toggle', ['id' => $row['id']]) }}" class="grid">
                            @csrf
                            <input type="hidden" name="_method" value="PATCH">
                            <button role="menuitem" tabindex="-1" type="submit">{{ $row['isActive'] ? 'Sembunyikan' : 'Tampilkan' }}</button>
                        </form>
                        @if ($row['canDelete'])
                            <button role="menuitem" tabindex="-1" type="button" class="text-bq-danger" data-category-delete="{{ $row['id'] }}"
                                x-on:click="$dispatch('open-confirm', {
                                    title: @js('Hapus kategori '.$row['name'].'?'),
                                    icon: 'trash',
                                    detail: 'Belum ada layanan di dalamnya',
                                    message: @js('Pelanggan tidak bisa menyaring dengan kategori ini lagi.'),
                                    actionUrl: url(@js($categoryDestroyUrl), @js($row['id'])),
                                    method: 'DELETE',
                                    trigger: $el,
                                })">Hapus</button>
                        @endif
                    </x-ui.menu>
                </li>
            @endforeach
        </ul>
        <p class="text-bq-text-muted">Kategori yang masih punya layanan tidak bisa dihapus, tapi bisa disembunyikan.</p>
    @endif
@endif
