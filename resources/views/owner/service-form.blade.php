@extends('layouts.owner-layout')

@section('title', $service ? 'Ubah layanan' : 'Tambah layanan')

{{--
    Add or change one service on a page of its own (Variation 4). The card on the right is what customers see and
    changes while typing. Data comes from App\Actions\Service\GetServiceForm.
--}}

@php
    $formKey = $service ? 'service-edit-'.$service->id : 'service-create';
    $isOld = $errors->any() && old('_form') === $formKey;
    $value = fn (string $key) => $isOld ? old($key, is_array($values[$key]) ? [] : '') : $values[$key];
    $ids = fn (string $key): array => array_map(strval(...), array_filter((array) $value($key), is_scalar(...)));
    $duration = $value('durasi');
    $durationPresets = [30, 60, 90, 120];
    $preview = [
        'name' => (string) $value('namalayanan'),
        'price' => (string) $value('harga'),
        'unit' => (string) $value('satuan_harga'),
        'capacity' => (string) $value('kapasitas'),
        'duration' => (string) $duration,
        'durationUnit' => (string) $value('satuan_durasi'),
        'custom' => ! in_array((int) $duration, $durationPresets, true),
        'image' => (string) $value('image_asset_id'),
        'removed' => (bool) ($isOld && old('remove_image')),
        'popular' => (bool) $value('is_popular'),
        'active' => (bool) $value('is_active'),
        'images' => array_column($pickerImages, 'url', 'id'),
        'saved' => $values['imageUrl'],
        'scenes' => \App\Support\ServiceArtwork::SCENES,
        'scenePath' => asset('images/layanan').'/',
    ];
    $locked = $service === null && ! $usage['allowed'];
@endphp

@section('content')
<div class="mx-auto grid max-w-5xl grid-cols-[minmax(0,1fr)] gap-5">
    <x-owner.page-header lift :title="$service ? 'Ubah layanan' : 'Tambah layanan'" :back="route('owner.services')" back-label="Layanan"
        :purpose="$service ? 'Perubahan harga dan durasi hanya berlaku untuk booking baru.' : 'Pratinjau berubah selagi Anda mengisi.'" />

    @if ($locked)
        <x-owner.upgrade-prompt feature="Layanan tambahan" plan="Basic+" :description="$usage['message']" />
    @else
    <form method="POST" enctype="multipart/form-data" data-guard="{{ $errors->any() ? 'edited' : '' }}" class="bq-panel overflow-clip" x-data="ownerServiceForm(@js($preview))"
        {{-- The background of the built-in picture follows the name, as in App\Support\ServiceArtwork::variantFor. --}}
        x-effect="scenePath = @js($preview['scenePath']) + ['', '2/', '3/'][[...name.trim().toLowerCase()].reduce((sum, letter) => sum + letter.codePointAt(0), 0) % 3]"
        action="{{ $service ? route('owner.services.update', $service->id) : route('owner.services.store') }}">
        @csrf
        @if ($service) @method('PUT') @endif
        <input type="hidden" name="_form" value="{{ $formKey }}">

        <div class="grid grid-cols-[minmax(0,1fr)] gap-6 p-4 sm:p-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-8">
            <div class="grid grid-cols-[minmax(0,1fr)] content-start gap-5">
                <div class="grid gap-4 sm:grid-cols-2">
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
                </div>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                    <x-ui.field class="max-sm:col-span-2" label="Harga (Rp)" for="service-price" name="harga">
                        <x-ui.input id="service-price" name="harga" type="number" inputmode="numeric" min="0" step="1" required :value="$value('harga')" x-model="price" />
                    </x-ui.field>
                    <x-ui.field label="Dihitung per" for="service-price-unit" name="satuan_harga">
                        <x-ui.input id="service-price-unit" name="satuan_harga" maxlength="20" list="service-price-units" :value="$value('satuan_harga')" x-model="unit" />
                        <datalist id="service-price-units"><option value="sesi"><option value="orang"><option value="jam"><option value="paket"></datalist>
                    </x-ui.field>
                    {{-- AC-LYN-03 --}}
                    <x-ui.field label="Peserta per slot" for="service-capacity" name="kapasitas">
                        <x-ui.input id="service-capacity" name="kapasitas" type="number" inputmode="numeric" min="1" max="9999" required :value="$value('kapasitas')" x-model="capacity" />
                    </x-ui.field>
                </div>

                <fieldset class="grid gap-2">
                    <legend class="bq-label mb-2">Durasi</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($durationPresets as $minutes)
                            <x-ui.choice-chip type="radio" name="_durasi" :value="$minutes" :label="$minutes.' menit'" x-bind:checked="!custom && Number(duration) === {{ $minutes }}" x-on:change="custom = false; duration = '{{ $minutes }}'" />
                        @endforeach
                        <x-ui.choice-chip type="radio" name="_durasi" value="lainnya" label="Lainnya" x-bind:checked="custom" x-on:change="custom = true; $nextTick(() => $refs.duration.select())" />
                    </div>
                    <div x-show="custom" @unless ($preview['custom']) x-cloak @endunless class="grid gap-4 sm:grid-cols-2">
                        <x-ui.field label="Durasi dalam menit" for="service-duration" hint="Kelipatan 5, paling lama 480 menit.">
                            <x-ui.input id="service-duration" name="durasi" type="number" inputmode="numeric" min="5" max="480" step="5" required :value="$duration" x-model="duration" x-ref="duration" />
                        </x-ui.field>
                        <x-ui.field label="Label durasi" for="service-duration-unit" name="satuan_durasi" hint="Kata yang tampil sesudah angkanya.">
                            <x-ui.input id="service-duration-unit" name="satuan_durasi" maxlength="20" list="service-duration-units" :value="$value('satuan_durasi')" x-model="durationUnit" />
                            <datalist id="service-duration-units"><option value="menit"><option value="sesi"></datalist>
                        </x-ui.field>
                    </div>
                    <x-owner.field-error name="durasi" :form="$formKey" />
                    <p x-cloak x-show="['jam', 'hari'].includes(durationUnit.trim().toLowerCase())" class="rounded-bq-control bg-bq-warning-bg px-3 py-2 text-bq-small text-bq-warning" role="status">
                        Pelanggan akan membaca "<span x-text="duration + ' ' + durationUnit.trim()"></span>", padahal durasi dihitung dalam menit. Pakai label "menit".
                    </p>
                </fieldset>

                <x-ui.field label="Deskripsi (opsional)" for="service-description" name="deskripsi">
                    <x-ui.textarea id="service-description" name="deskripsi" rows="3" maxlength="1000" placeholder="Apa saja yang didapat pelanggan">{{ $value('deskripsi') }}</x-ui.textarea>
                </x-ui.field>

                @if ($unitOptions !== null)
                    <fieldset class="grid gap-2">
                        <legend class="bq-label">Memakai unit</legend>
                        <p class="bq-hint mb-1">Dua layanan di unit yang sama tidak akan bentrok.</p>
                        <input type="hidden" name="unit_ids" value="">
                        <div class="flex flex-wrap gap-2">
                            @forelse ($unitOptions as $id => $name)
                                <x-ui.choice-chip name="unit_ids[]" :value="$id" :label="$name" :checked="in_array((string) $id, $ids('unit_ids'), true)" />
                            @empty
                                <p class="text-bq-text-muted">Belum ada unit. <a class="bq-link" href="{{ route('owner.units') }}">Tambah unit</a></p>
                            @endforelse
                        </div>
                        <x-owner.field-error name="unit_ids" :form="$formKey" />
                        <x-owner.field-error name="unit_ids.*" :form="$formKey" />
                    </fieldset>
                @endif

                @if ($addOnOptions !== null)
                    <fieldset class="grid gap-2">
                        <legend class="bq-label mb-2">Tambahan yang ditawarkan</legend>
                        <input type="hidden" name="additional_item_ids" value="">
                        <div class="flex flex-wrap gap-2">
                            @forelse ($addOnOptions as $id => $name)
                                <x-ui.choice-chip name="additional_item_ids[]" :value="$id" :label="$name" :checked="in_array((string) $id, $ids('additional_item_ids'), true)" />
                            @empty
                                <p class="text-bq-text-muted">Belum ada tambahan. <a class="bq-link" href="{{ route('owner.services', ['tab' => 'add-ons']) }}">Kelola tambahan</a></p>
                            @endforelse
                        </div>
                        <x-owner.field-error name="additional_item_ids" :form="$formKey" />
                        <x-owner.field-error name="additional_item_ids.*" :form="$formKey" />
                    </fieldset>
                @endif

                {{-- BQ-142 (FR-ASSET-005): pick from the gallery, or upload a new image into it. --}}
                <fieldset class="grid gap-2">
                    <legend class="bq-label">Gambar (opsional)</legend>
                    <p class="bq-hint mb-1">Tanpa foto, BookQu memakai gambar yang cocok dengan nama layanan.</p>
                    <input type="hidden" name="image_asset_id" value="{{ $preview['image'] }}" x-bind:value="image">
                    <div class="flex flex-wrap gap-2.5">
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
                        <button type="button" x-show="upload" x-cloak class="bq-thumb" aria-pressed="true" aria-label="Gambar baru"><img x-bind:src="upload" alt=""></button>
                        <label class="bq-thumb-upload">
                            <x-owner.icon name="upload" class="size-5" />Unggah
                            <input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" class="sr-only" x-ref="file" x-on:change="useUpload($event.target.files[0])">
                        </label>
                    </div>
                    <p class="bq-hint">JPG, PNG, atau WEBP, paling besar 10 MB. @if ($galleryUrl)<a class="bq-link" href="{{ $galleryUrl }}">Buka galeri</a>@endif</p>
                    <input type="hidden" name="remove_image" value="1" x-bind:disabled="picked !== 'default' || !saved" @disabled(! $preview['removed'])>
                    <x-owner.field-error name="image_asset_id" :form="$formKey" />
                    <x-owner.field-error name="cover_image" :form="$formKey" />
                </fieldset>
            </div>

            <div class="grid grid-cols-[minmax(0,1fr)] content-start gap-4 lg:sticky lg:top-24 lg:self-start">
                <section class="bq-ringed rounded-bq-panel bg-bq-primary-light p-4 sm:p-5" aria-label="Yang dilihat pelanggan">
                    <p class="mb-3 text-bq-text-muted">Yang dilihat pelanggan</p>
                    <div class="overflow-clip rounded-bq-panel bg-bq-surface shadow-bq" x-bind:class="active ? '' : 'opacity-60'">
                        <div class="relative">
                            <img src="{{ $values['imageUrl'] ?? $defaultPicture }}" x-bind:src="picture" alt="" class="h-36 w-full object-cover">
                            <span x-show="popular" @unless ($preview['popular']) x-cloak @endunless class="bq-picture-badge">Favorit</span>
                        </div>
                        <div class="grid gap-1 p-4">
                            <b class="text-bq-section break-words" x-text="name.trim() || 'Nama layanan'">{{ $preview['name'] ?: 'Nama layanan' }}</b>
                            <span class="text-bq-text-muted" data-duration-preview x-text="summary">{{ $duration }} {{ $preview['durationUnit'] }}</span>
                            <span class="mt-2 flex items-center justify-between gap-3">
                                <span><b class="bq-num text-bq-section" x-text="priceLabel"></b> <span class="text-bq-small text-bq-text-muted" x-text="'/ ' + (unit.trim() || 'sesi')"></span></span>
                                <span class="inline-flex min-h-9 items-center rounded-bq-control bg-bq-primary-light px-4 font-semibold text-bq-primary" aria-hidden="true">Pilih</span>
                            </span>
                        </div>
                    </div>
                </section>
                <div class="grid divide-y divide-bq-border">
                    <div><input type="hidden" name="is_active" value="0"><x-ui.switch end name="is_active" value="1" label="Bisa dipesan" description="Tampil di halaman booking" :checked="$preview['active']" x-model="active" /></div>
                    <div><input type="hidden" name="auto_open_slots" value="0"><x-ui.switch end name="auto_open_slots" value="1" label="Buka slot otomatis" description="Saat disimpan, lalu tiap malam, mengikuti jam buka" :checked="(bool) $value('auto_open_slots')" /></div>
                    <div><input type="hidden" name="is_popular" value="0"><x-ui.switch end name="is_popular" value="1" label="Tandai favorit" description="Muncul paling atas" :checked="$preview['popular']" x-model="popular" /></div>
                </div>
                @foreach (['is_active', 'auto_open_slots', 'is_popular'] as $name)<x-owner.field-error :name="$name" :form="$formKey" />@endforeach
            </div>
        </div>

        <footer class="bq-inline-footer">
            <x-ui.button :href="route('owner.services')">Batal</x-ui.button>
            <x-ui.button type="submit" variant="primary">{{ $service ? 'Simpan perubahan' : 'Tambah layanan' }}</x-ui.button>
        </footer>
    </form>
    @endif
</div>
@endsection
