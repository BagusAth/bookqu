@php
    $formKey = $member ? 'staff-edit-'.$member['id'] : 'staff-create';
    $isOld = old('_form') === $formKey;
    $value = fn ($key, $default = null) => $isOld ? old($key) : ($member[$key] ?? $default);
    $chosenServices = array_map('intval', (array) $value('service_ids', []));
    $hours = $isOld ? (array) old('hours', []) : array_map(fn ($day) => $day + ['on' => true], $member['working_hours'] ?? []);
    $customHours = $isOld ? (bool) old('custom_hours') : ($member['working_hours'] ?? null) !== null;
@endphp
<form method="POST" action="{{ $member ? route('owner.services.staff.update', $member['id']) : route('owner.services.staff.store') }}" class="space-y-5">
    @csrf
    @if ($member) @method('PUT') @endif
    <input type="hidden" name="_form" value="{{ $formKey }}">

    <x-ui.field label="Nama" :for="$formKey.'-name'" name="name" :form="$formKey" required>
        <x-ui.input :id="$formKey.'-name'" name="name" required maxlength="100" :value="$value('name')" class="w-full" />
    </x-ui.field>

    <fieldset class="space-y-2">
        <legend class="bq-label">Layanan yang dikerjakan</legend>
        @forelse ($services as $service)
            <div><x-ui.checkbox name="service_ids[]" :value="$service['id']" :label="$service['name']" :checked="in_array($service['id'], $chosenServices, true)" /></div>
        @empty
            <p class="text-bq-small text-bq-text-muted">Tambahkan layanan dulu di tab Layanan.</p>
        @endforelse
        <p class="bq-hint">Layanan yang punya staf hanya bisa dibooking saat salah satu stafnya kosong. Untuk kelas dengan banyak peserta, jangan pilih staf.</p>
        <x-owner.field-error name="service_ids" :form="$formKey" />
    </fieldset>

    <fieldset class="space-y-2" x-data="{ custom: @js($customHours) }">
        <legend class="bq-label">Jam kerja</legend>
        <input type="hidden" name="custom_hours" value="0">
        <x-ui.switch name="custom_hours" value="1" label="Atur jam kerja sendiri" description="Jika mati, staf ini mengikuti semua jam buka." :checked="$customHours" x-model="custom" />
        <div x-show="custom" @if (! $customHours) x-cloak @endif class="space-y-2">
            @foreach ($days as $day => $label)
                <div class="grid grid-cols-3 items-center gap-2">
                    <x-ui.checkbox :name="'hours['.$day.'][on]'" value="1" :label="$label" :checked="(bool) ($hours[$day]['on'] ?? false)" />
                    <x-ui.input inputmode="numeric" maxlength="5" placeholder="09.00" :name="'hours['.$day.'][start]'" :value="str_replace(':', '.', (string) ($hours[$day]['start'] ?? '09.00'))" :aria-label="$label.' mulai'" class="w-full" />
                    <x-ui.input inputmode="numeric" maxlength="5" placeholder="17.00" :name="'hours['.$day.'][end]'" :value="str_replace(':', '.', (string) ($hours[$day]['end'] ?? '17.00'))" :aria-label="$label.' selesai'" class="w-full" />
                </div>
            @endforeach
            <p class="bq-hint">Isi 24.00 untuk tengah malam. Selesai lewat tengah malam, misalnya 02.00, dihitung hari berikutnya.</p>
        </div>
        @foreach (['hours', 'hours.*.start', 'hours.*.end'] as $field)
            <x-owner.field-error :name="$field" :form="$formKey" />
        @endforeach
    </fieldset>

    <div class="space-y-2">
        <p class="bq-label">Foto (opsional)</p>
        <x-owner.gallery-picker name="image_asset_id" :images="$images" :selected="$value('image_asset_id')" :gallery-url="$galleryUrl" label="Foto staf" />
        <x-owner.field-error name="image_asset_id" :form="$formKey" />
    </div>

    <div>
        <input type="hidden" name="is_active" value="0">
        <x-ui.switch name="is_active" value="1" label="Aktif" description="Staf nonaktif tidak bisa dibooking. Booking yang sudah ada tetap berjalan." :checked="(bool) $value('is_active', true)" />
        <x-owner.field-error name="is_active" :form="$formKey" />
    </div>

    <x-ui.button type="submit" variant="primary">Simpan staf</x-ui.button>
</form>
