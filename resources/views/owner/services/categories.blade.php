{{-- ── Tab Kategori ── rows in the order customers see them; the form opens in its place above the list. --}}
@php
    $isSearching = $filters['search'] !== '' || $filters['status'] !== 'all';
    $shown = collect($categories)->filter(fn (array $row): bool => $row['isActive'] && $row['serviceCount'] > 0);
@endphp

<x-owner.inline-form id="category-form-dialog" title="Kategori" description="Pelanggan memakai ini untuk menyaring layanan." title-expr="category.id ? 'Ubah kategori' : 'Tambah kategori'">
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
                <legend class="bq-label mb-2">Warna label</legend>
                <div class="flex flex-wrap gap-2.5">
                    @foreach ($colors as $key => $color)
                        <label class="bq-swatch" title="{{ $color['label'] }}" style="background-color: {{ $color['hex'] }}">
                            <input type="radio" name="color" value="{{ $key }}" x-model="category.color" class="sr-only">
                            <span class="sr-only">{{ $color['label'] }}</span>
                        </label>
                    @endforeach
                </div>
                <x-owner.field-error name="color" :form="$oldForm" x-show="categoryError()" />
            </fieldset>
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
    @if (! $isSearching && $shown->isNotEmpty())
        <p class="flex min-w-0 items-center gap-2.5 text-bq-small text-bq-text-muted" title="{{ $shown->pluck('name')->join(', ') }}">
            <x-owner.icon name="globe" class="size-4.5 shrink-0" /><span class="truncate">Saringan di halaman booking: Semua, {{ $shown->pluck('name')->join(', ') }}</span>
        </p>
    @endif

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
        <x-ui.empty title="Tidak ada kategori yang cocok" description="Ubah pencarian atau status untuk melihat kategori lain.">
            <x-slot:action><x-ui.button :href="route('owner.categories')">Tampilkan semua</x-ui.button></x-slot:action>
        </x-ui.empty>
    @else
        <ul class="bq-rows" aria-label="Daftar kategori">
            @foreach ($categories as $row)
                <li class="bq-row">
                    <span class="relative grid size-10 shrink-0 place-items-center rounded-bq-control bg-bq-surface-2 font-bq-heading text-lg font-bold text-bq-ink tabular-nums">{{ $loop->iteration }}<span aria-hidden="true" class="absolute -right-0.5 -bottom-0.5 size-3.5 rounded-full ring-2 ring-bq-surface" style="background-color: {{ $row['colorHex'] }}"></span></span>
                    <span class="min-w-0 flex-1">
                        <b class="block truncate text-bq-ink" title="{{ $row['name'] }}">{{ $row['name'] }}</b>
                        @if ($row['description'])<span class="block truncate text-bq-small text-bq-text-muted" title="{{ $row['description'] }}">{{ $row['description'] }}</span>@endif
                        <span class="block text-bq-small text-bq-text-muted sm:hidden">{{ $row['serviceCount'] }} layanan{{ $row['isActive'] ? '' : ', disembunyikan' }}</span>
                    </span>
                    <span class="flex -space-x-2.5 max-md:hidden" title="{{ $row['serviceNames'] }}">
                        @foreach ($row['pictures'] as $picture)<x-ui.service-image :src="$picture" class="size-9 rounded-bq-small ring-2 ring-bq-surface" />@endforeach
                    </span>
                    <a class="bq-link inline-flex min-h-11 w-24 items-center justify-end max-sm:hidden" href="{{ route('owner.services', ['tab' => 'layanan', 'category' => $row['id']]) }}">{{ $row['serviceCount'] }} layanan</a>
                    <span class="w-32 max-sm:hidden"><x-ui.status-dot :tone="$row['isActive'] ? 'success' : 'neutral'">{{ $row['isActive'] ? 'Tampil' : 'Disembunyikan' }}</x-ui.status-dot></span>
                    <x-ui.menu framed :id="'category-actions-'.$row['id']" :label="'Tindakan '.$row['name']">
                        <button role="menuitem" tabindex="-1" type="button" x-on:click="openCategory(@js([
                            'id' => $row['id'], 'name' => $row['name'], 'description' => $row['description'], 'color' => $row['color'],
                            'sort_order' => $row['sortOrder'], 'is_active' => $row['isActive'], 'imageUrl' => $row['imageUrl'],
                        ]), $el)">Ubah</button>
                        <a role="menuitem" tabindex="-1" href="{{ route('owner.services', ['tab' => 'layanan', 'category' => $row['id']]) }}">Lihat layanan</a>
                        <form method="POST" action="{{ route('owner.categories.toggle', ['id' => $row['id']]) }}" class="grid">
                            @csrf
                            <input type="hidden" name="_method" value="PATCH">
                            <button role="menuitem" tabindex="-1" type="submit">{{ $row['isActive'] ? 'Sembunyikan' : 'Tampilkan' }}</button>
                        </form>
                        @if ($row['canDelete'])
                            <button role="menuitem" tabindex="-1" type="button" class="text-bq-danger" data-category-delete="{{ $row['id'] }}"
                                x-on:click="$dispatch('open-confirm', {
                                    title: 'Hapus kategori?',
                                    message: @js('Kategori "'.$row['name'].'" akan dihapus permanen.'),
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
