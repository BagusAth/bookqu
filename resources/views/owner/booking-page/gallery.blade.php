{{-- Galeri (FR-ASSET-005, AC-HBK-05): every picture of the business, where it is used, and one place to add more. --}}
<div class="grid grid-cols-[minmax(0,1fr)] gap-4" x-data="ownerGalleryUpload(10 * 1024 * 1024)">
    <x-owner.inline-form id="unggah" icon="upload" title="Unggah gambar" reopen-for="gallery-upload" x-effect="uploading = open">
        <form id="gallery-upload-form" method="POST" action="{{ route('owner.booking-page.media.store') }}" enctype="multipart/form-data" x-on:submit="sending = true" class="grid grid-cols-[minmax(0,1fr)] items-start gap-5 @2xl/page:grid-cols-[minmax(0,18rem)_minmax(0,1fr)]">
            @csrf
            <input type="hidden" name="_form" value="gallery-upload">
            <label for="media-file" class="grid aspect-3/2 cursor-pointer place-items-center overflow-hidden rounded-bq-panel border border-dashed border-bq-selected-border bg-bq-primary-light text-center has-focus-visible:outline-2 has-focus-visible:outline-bq-primary" x-on:dragover.prevent x-on:drop.prevent="drop($event)">
                <template x-if="preview"><img x-bind:src="preview" alt="" class="size-full object-cover"></template>
                <span x-show="!preview" class="px-4"><x-owner.icon name="plus" class="mx-auto mb-1 size-6 text-bq-primary" /><b class="block text-bq-ink">Pilih gambar</b><span class="text-bq-small text-bq-text-muted">JPG, PNG, WEBP, atau GIF, paling besar 10 MB</span></span>
                <input id="media-file" x-ref="file" type="file" name="file" required accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" x-on:change="pick($event.target.files)">
            </label>
            <div class="grid content-start gap-4">
                <p x-show="file" x-cloak class="flex items-center gap-3"><span class="min-w-0"><b class="block truncate text-bq-ink" x-text="file?.name"></b><span class="text-bq-small text-bq-text-muted" x-text="size + ', siap diunggah'"></span></span><label for="media-file" class="bq-btn bq-btn-secondary ml-auto cursor-pointer">Ganti</label></p>
                <p x-show="problem" x-cloak class="font-semibold text-bq-danger" role="alert" x-text="problem"></p>
                <x-owner.field-error name="file" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field label="Judul (opsional)" for="media-title" name="title"><x-ui.input id="media-title" name="title" maxlength="150" :value="old('title')" /></x-ui.field>
                    <x-ui.field label="Jenis gambar" for="media-category" name="category" hint="Untuk merapikan galeri. Memasangnya di tab Tampilan atau di layanannya.">
                        <x-ui.select id="media-category" name="category">
                            @foreach ($categories as $key => $categoryLabel)<option value="{{ $key }}" @selected(old('category', 'gallery') === $key)>{{ $categoryLabel }}</option>@endforeach
                        </x-ui.select>
                    </x-ui.field>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <x-ui.button x-on:click="hide()">Batal</x-ui.button>
            <x-ui.button type="submit" variant="primary" form="gallery-upload-form" x-bind:disabled="sending || !file"><span x-text="sending ? 'Mengunggah…' : 'Unggah'">Unggah</span></x-ui.button>
        </x-slot:footer>
    </x-owner.inline-form>

    @error('asset')<x-ui.banner tone="warning" title="Gambar belum dihapus" :description="$message" />@enderror

    @if ($gallery === [])
        <x-owner.first-time title="Foto tempat Anda lebih meyakinkan" scene="foto" description="Sampai Anda mengunggah, BookQu memakai ilustrasi seperti ini. Mulai dari satu foto ruangan yang terang."
            :hints="[['globe', 'Sampul', 'Di atas halaman booking'], ['services', 'Gambar layanan', 'Dipakai di semua layar'], ['tag', 'Logo', 'Di halaman booking']]">
            <x-slot:action><x-ui.button variant="primary" icon="plus" x-on:click="$dispatch('open-dialog', { id: 'unggah', trigger: $el })">Unggah gambar</x-ui.button></x-slot:action>
        </x-owner.first-time>
    @else
        <ul class="grid grid-cols-2 gap-3 sm:gap-4 @2xl/page:grid-cols-3 @5xl/page:grid-cols-4" aria-label="Galeri media">
            <li class="grid max-md:hidden" x-show="!uploading">
                <button type="button" class="grid min-h-48 cursor-pointer place-content-center justify-items-center gap-1 rounded-bq-panel border-2 border-dashed border-bq-selected-border px-4 py-6 text-center hover:border-bq-primary hover:bg-bq-surface" x-bind:class="over && 'border-bq-primary bg-bq-surface'"
                    x-on:click="$dispatch('open-dialog', { id: 'unggah', trigger: $el })" x-on:dragover.prevent="over = true" x-on:dragleave="over = false" x-on:drop.prevent="drop($event)"><span class="mb-2 grid size-12 place-items-center rounded-full bg-bq-primary-light text-bq-primary"><x-owner.icon name="plus" class="size-6" /></span><b class="text-bq-form text-bq-ink">Unggah gambar</b><span class="text-bq-text-muted">Tarik ke sini, atau klik untuk memilih</span><span class="text-bq-small text-bq-text-muted">Paling besar 10 MB</span></button>
            </li>
            @foreach ($gallery as $image)
                <li class="bq-rows relative overflow-clip">
                    <img src="{{ $image['url'] }}" alt="{{ $image['title'] }}" class="aspect-3/2 w-full bg-bq-primary-light object-cover" loading="lazy">
                    <div class="p-3 sm:px-4">
                        <h2 class="truncate text-bq-body font-bold text-bq-ink" title="{{ $image['title'] }}">{{ $image['title'] }}</h2>
                        <p @class(['line-clamp-2 text-bq-small', 'text-bq-success' => $image['usage'] !== [], 'text-bq-text-muted' => $image['usage'] === []]) title="{{ implode(', ', $image['usage']) }}">{{ $image['usage'] !== [] ? 'Dipakai: '.implode(', ', $image['usage']) : 'Belum dipakai' }}</p>
                        <p class="text-bq-small text-bq-text-muted">{{ $image['category'] }}{{ $image['size'] ? ', '.$image['size'] : '' }}</p>
                    </div>
                    <x-ui.button icon="trash" icon-only class="absolute top-2 right-2 border-transparent text-bq-danger shadow-bq-card" :aria-label="'Hapus '.$image['title']" x-on:click="$dispatch('open-confirm', {{ \Illuminate\Support\Js::from([
                        'title' => 'Hapus '.$image['title'].'?',
                        'picture' => $image['url'],
                        'message' => $image['usage'] !== [] ? 'Gambar ini dipakai sebagai '.implode(', ', $image['usage']).'. Jika dihapus, pemakaiannya ikut dilepas.' : 'Gambar ini akan dihapus dari galeri.',
                        'actionUrl' => route('owner.booking-page.media.destroy', ['asset' => $image['id']] + ($image['usage'] !== [] ? ['confirm' => 1] : [])),
                        'method' => 'DELETE',
                    ]) }})" />
                </li>
            @endforeach
        </ul>
    @endif
</div>
