{{-- Step 1: picture, name, category and description. The picture is changed in a tray. --}}
@php $pictureError = $isOld && ($errors->has('image_asset_id') || $errors->has('cover_image')); @endphp

<section class="bq-panel overflow-clip" x-data="{ choosing: @js($pictureError) }">
    <x-ui.panel-head number="1" title="Yang dijual" description="Nama dan gambar inilah yang pertama dilihat pelanggan" />
    <div class="grid grid-cols-[minmax(0,1fr)] gap-5 p-4 sm:p-5 @2xl/page:grid-cols-[12.5rem_minmax(0,1fr)]">
        <div class="grid content-start gap-2">
            <img src="{{ $values['imageUrl'] ?? $defaultPicture }}" x-bind:src="picture" alt="Gambar layanan sekarang" class="h-44 w-full rounded-bq-panel bg-bq-primary-light object-cover object-[50%_32%] @2xl/page:aspect-square @2xl/page:h-auto">
            <x-ui.button icon="upload" x-on:click="choosing = !choosing" x-bind:aria-expanded="choosing" aria-controls="service-picture-tray">Ganti gambar</x-ui.button>
        </div>
        {{-- Right under its button on a phone; under the whole step where the fields stand beside the picture. --}}
        {{-- BQ-142 (FR-ASSET-005): pick from the gallery, or upload a new image into it. --}}
        <fieldset id="service-picture-tray" x-show="choosing" @unless ($pictureError) x-cloak @endunless class="col-span-full min-w-0 rounded-bq-panel @2xl/page:order-last bg-bq-primary-light p-4">
            <legend class="sr-only">Gambar</legend>
            <p class="font-bold text-bq-ink">Pilih gambar</p>
            <p class="mb-3 text-bq-small text-bq-text-muted">Tanpa foto, BookQu memakai gambar yang cocok dengan nama layanan.</p>
            <input type="hidden" name="image_asset_id" value="{{ $preview['image'] }}" x-bind:value="image">
            <div class="-m-2 flex max-h-64 flex-wrap gap-2.5 overflow-y-auto p-2 [&>*]:bg-bq-surface">
                <label class="bq-thumb-upload">
                    <x-owner.icon name="upload" class="size-5" />Unggah
                    <input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" class="sr-only" x-ref="file" x-on:change="useUpload($event.target.files[0])">
                </label>
                <button type="button" x-show="upload" x-cloak class="bq-thumb" aria-pressed="true" aria-label="Gambar baru"><img x-bind:src="upload" alt=""></button>
                <button type="button" class="bq-thumb" x-on:click="useDefault()" x-bind:aria-pressed="picked === 'default'" aria-label="Gambar bawaan">
                    <img src="{{ $defaultPicture }}" x-bind:src="scene" alt="">
                </button>
                @if ($values['imageUrl'] && $values['image_asset_id'] === '')
                    <button type="button" class="bq-thumb" x-on:click="useSaved()" x-bind:aria-pressed="picked === 'saved'" aria-label="Gambar sekarang"><img src="{{ $values['imageUrl'] }}" alt=""></button>
                @endif
                @foreach ($pickerImages as $image)
                    <button type="button" class="bq-thumb" x-on:click="useImage(@js((string) $image['id']))" x-bind:aria-pressed="picked === @js((string) $image['id'])"
                        aria-label="{{ $image['alt'] !== '' ? $image['alt'] : 'Gambar '.$loop->iteration }}"><img src="{{ $image['url'] }}" alt="" loading="lazy"></button>
                @endforeach
            </div>
            <p x-show="uploadProblem" x-cloak x-text="uploadProblem" role="alert" class="mt-2 text-bq-body text-bq-danger"></p>
            <p class="mt-3 text-bq-small text-bq-text-muted">JPG, PNG, atau WEBP, paling besar 10 MB. @if ($galleryUrl)<a class="bq-link" href="{{ $galleryUrl }}">Buka galeri</a>@endif</p>
            <input type="hidden" name="remove_image" value="1" x-bind:disabled="picked !== 'default' || !saved" @disabled(! $preview['removed'])>
            <x-owner.field-error name="image_asset_id" :form="$formKey" />
            <x-owner.field-error name="cover_image" :form="$formKey" />
        </fieldset>
        <div class="grid grid-cols-[minmax(0,1fr)] content-start gap-4">
            <x-ui.field label="Nama layanan" for="service-name" name="namalayanan">
                <x-ui.input id="service-name" name="namalayanan" required maxlength="255" :value="$value('namalayanan')" x-model="name" placeholder="Misalnya Foto keluarga" />
            </x-ui.field>
            <x-ui.field label="Kategori" for="service-category" name="idcategory">
                <x-ui.select id="service-category" name="idcategory">
                    <option value="">Tanpa kategori</option>
                    @foreach ($categoryOptions as $id => $name)
                        <option value="{{ $id }}" @selected((string) $value('idcategory') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </x-ui.select>
            </x-ui.field>
            <x-ui.field label="Deskripsi (opsional)" for="service-description" name="deskripsi">
                <x-ui.textarea id="service-description" name="deskripsi" rows="2" maxlength="1000" placeholder="Apa saja yang didapat pelanggan" class="field-sizing-content min-h-18">{{ $value('deskripsi') }}</x-ui.textarea>
            </x-ui.field>
        </div>
    </div>
</section>
