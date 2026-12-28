{{-- Add or change one unit, open under the row of its card. --}}
@php
    $formKey = $unit ? 'unit-edit-'.$unit['id'] : 'unit-create';
    $isOld = old('_form') === $formKey;
    $value = fn ($key, $default = null) => $isOld ? old($key, $unit[$key] ?? $default) : ($unit[$key] ?? $default);
    $chosen = array_map(intval(...), array_filter((array) ($isOld ? old('service_ids', []) : ($unit['service_ids'] ?? [])), is_scalar(...)));
@endphp
<x-owner.inline-form :id="$formKey" icon="units" :as="$as ?? 'section'" :title="$unit ? 'Ubah unit' : 'Tambah unit'" :description="$unit ? $unit['name'] : 'Ruangan atau alat yang dipakai layanan.'" :reopen-for="$formKey" :class="$unit ? 'col-span-full' : ''">
    <form id="{{ $formKey }}-form" method="POST" action="{{ $unit ? route('owner.units.update', $unit['id']) : route('owner.units.store') }}" class="grid grid-cols-[minmax(0,1fr)] gap-x-8 gap-y-4 lg:grid-cols-2">
        @csrf
        <input type="hidden" name="_form" value="{{ $formKey }}">
        @if ($unit) @method('PUT') @endif
        <div class="grid content-start gap-4">
            <x-ui.field label="Nama" :for="$formKey.'-name'">
                <x-ui.input :id="$formKey.'-name'" name="name" required maxlength="100" :value="$value('name')" placeholder="Misalnya Studio A" />
                <x-owner.field-error name="name" :form="$formKey" :id="$formKey.'-name-error'" />
            </x-ui.field>
            <div class="grid grid-cols-2 gap-4">
                <x-ui.field label="Jenis" :for="$formKey.'-type'">
                    <x-ui.input :id="$formKey.'-type'" name="type" required maxlength="100" list="unit-types" :value="$value('type')" placeholder="Ruangan" />
                    <x-owner.field-error name="type" :form="$formKey" :id="$formKey.'-type-error'" />
                </x-ui.field>
                <x-ui.field label="Kapasitas (orang)" :for="$formKey.'-kapasitas'">
                    <x-ui.input :id="$formKey.'-kapasitas'" name="kapasitas" type="number" inputmode="numeric" min="1" max="9999" required :value="$value('kapasitas', 1)" />
                    <x-owner.field-error name="kapasitas" :form="$formKey" :id="$formKey.'-kapasitas-error'" />
                </x-ui.field>
            </div>
            <x-ui.field label="Lokasi (opsional)" :for="$formKey.'-lokasi'">
                <x-ui.input :id="$formKey.'-lokasi'" name="lokasi" maxlength="255" :value="$value('lokasi')" placeholder="Misalnya Lantai 2" />
                <x-owner.field-error name="lokasi" :form="$formKey" :id="$formKey.'-lokasi-error'" />
            </x-ui.field>
            <div class="grid gap-2">
                <p class="bq-label">Gambar (opsional)</p>
                <x-owner.gallery-picker name="image_asset_id" :images="$images" :selected="$value('image_asset_id')" :gallery-url="$galleryUrl" label="Gambar unit" />
                <x-owner.field-error name="image_asset_id" :form="$formKey" />
            </div>
        </div>
        <div class="grid content-start gap-4">
            <fieldset class="grid gap-2">
                <legend class="bq-label">Dipakai layanan</legend>
                <p class="bq-hint mb-1">Saat satu layanan memakai unit ini, layanan lain ikut tertutup di jam yang sama.</p>
                @include('owner.partials.service-choices')
                <x-owner.field-error name="service_ids" :form="$formKey" />
                <x-owner.field-error name="service_ids.*" :form="$formKey" />
            </fieldset>
            <div class="border-t border-bq-border pt-1">
                <input type="hidden" name="is_active" value="0">
                <x-ui.switch end name="is_active" value="1" label="Aktif" description="Unit nonaktif tidak lagi menutup jam layanan lain." :checked="(bool) $value('is_active', true)" />
                <x-owner.field-error name="is_active" :form="$formKey" />
            </div>
        </div>
    </form>
    <x-slot:footer>
        @if ($unit)
            <form method="POST" id="delete-unit-{{ $unit['id'] }}" action="{{ route('owner.units.destroy', $unit['id']) }}" class="mr-auto">
                @csrf
                @method('DELETE')
                <x-ui.button variant="danger" x-on:click="$dispatch('open-confirm', { title: {{ \Illuminate\Support\Js::from('Hapus '.$unit['name'].'?') }}, icon: 'trash', tone: 'danger', detail: {{ \Illuminate\Support\Js::from(count($unit['service_ids']) > 0 ? 'Dipakai '.count($unit['service_ids']).' layanan' : 'Belum dipakai layanan') }}, message: {{ \Illuminate\Support\Js::from('Unit '.$unit['name'].' dihapus permanen. Layanan dan booking tetap ada, tetapi jamnya tidak lagi dijaga supaya tidak bentrok.') }}, formId: $el.form.id, trigger: $el })">Hapus unit</x-ui.button>
            </form>
        @endif
        <x-ui.button x-on:click="hide()">Batal</x-ui.button>
        <x-ui.button type="submit" variant="primary" form="{{ $formKey }}-form">Simpan unit</x-ui.button>
    </x-slot:footer>
</x-owner.inline-form>
