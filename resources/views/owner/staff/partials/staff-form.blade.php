{{-- Add or change one staff member, open in its place in the list (Variation 4). --}}
@php
    $formKey = $member ? 'staff-edit-'.$member['id'] : 'staff-create';
    $isOld = old('_form') === $formKey;
    $value = fn ($key, $default = null) => $isOld ? old($key) : ($member[$key] ?? $default);
    $chosenServices = array_map('intval', (array) $value('service_ids', []));
    $hours = $isOld ? (array) old('hours', []) : array_map(fn ($day) => $day + ['on' => true], $member['working_hours'] ?? []);
    $wrong = fn (string $field): bool => $isOld && $errors->has($field);
    $customHours = $isOld ? (bool) old('custom_hours') : ($member['working_hours'] ?? null) !== null;
@endphp
<x-owner.inline-form :id="$formKey" icon="user" :title="$member ? 'Ubah staf' : 'Tambah staf'" :description="$member ? $member['name'] : 'Orang yang melayani pelanggan.'" :reopen-for="$formKey" :class="$member ? 'bq-row-form' : ''">
    <form id="{{ $formKey }}-form" method="POST" action="{{ $member ? route('owner.services.staff.update', $member['id']) : route('owner.services.staff.store') }}" class="grid grid-cols-[minmax(0,1fr)] gap-x-8 gap-y-5 lg:grid-cols-2">
        @csrf
        @if ($member) @method('PUT') @endif
        <input type="hidden" name="_form" value="{{ $formKey }}">

        <div class="grid content-start gap-5">
            <x-ui.field label="Nama" :for="$formKey.'-name'" name="name" :form="$formKey">
                <x-ui.input :id="$formKey.'-name'" name="name" required maxlength="100" :value="$value('name')" placeholder="Nama yang dilihat pelanggan" />
            </x-ui.field>
            <fieldset class="grid gap-2">
                <legend class="bq-label mb-2">Layanan yang dikerjakan</legend>
                @include('owner.partials.service-choices', ['chosen' => $chosenServices])
                <p class="bq-hint">Layanan yang punya staf hanya bisa dipesan saat salah satu stafnya kosong. Untuk kelas dengan banyak peserta, jangan pilih staf.</p>
                <x-owner.field-error name="service_ids" :form="$formKey" />
            </fieldset>
        </div>

        <div class="grid content-start gap-3">
            <div class="grid gap-2 border-b border-bq-border pb-4">
                <p class="bq-label">Foto (opsional)</p>
                <x-owner.gallery-picker name="image_asset_id" :images="$images" :selected="$value('image_asset_id')" :gallery-url="$galleryUrl" label="Foto staf" />
                <x-owner.field-error name="image_asset_id" :form="$formKey" />
            </div>
            <fieldset class="grid gap-2" x-data="{ custom: @js($customHours) }">
                <legend class="sr-only">Jam kerja</legend>
                <input type="hidden" name="custom_hours" value="0">
                <x-ui.switch end name="custom_hours" value="1" label="Atur jam kerja sendiri" description="Bila mati, mengikuti semua jam buka." :checked="$customHours" x-model="custom" />
                <div x-show="custom" @if (! $customHours) x-cloak @endif class="grid gap-2">
                    <x-owner.field-error name="hours" :form="$formKey" />
                    @foreach ($days as $day => $label)
                        @php $works = (bool) ($hours[$day]['on'] ?? false); @endphp
                        <div class="flex min-h-11 items-center gap-2" x-data="{ on: @js($works) }">
                            <label class="bq-choice w-16 shrink-0 justify-center px-0" title="{{ $label }}">
                                <input type="checkbox" class="sr-only" name="hours[{{ $day }}][on]" value="1" aria-label="{{ $label }}" @if ($wrong('hours')) aria-invalid="true" @endif @checked($works) x-model="on">{{ mb_substr($label, 0, 3) }}
                            </label>
                            <span x-show="!on" @if ($works) x-cloak @endif class="flex-1 rounded-bq-control bg-bq-background px-3.5 py-2.5 text-bq-text-muted">Tidak bekerja</span>
                            <span x-show="on" @unless ($works) x-cloak @endunless class="flex min-w-0 flex-1 items-center gap-2 max-sm:gap-1">
                                <x-ui.input inputmode="numeric" maxlength="5" placeholder="09.00" :name="'hours['.$day.'][start]'" :value="str_replace(':', '.', (string) ($hours[$day]['start'] ?? '09.00'))" :aria-label="$label.' mulai'" :aria-invalid="$wrong('hours.'.$day.'.start') ? 'true' : null" class="min-w-0 flex-1 max-sm:px-2" />
                                <span aria-hidden="true" class="text-bq-text-muted max-sm:hidden">sampai</span>
                                <x-ui.input inputmode="numeric" maxlength="5" placeholder="17.00" :name="'hours['.$day.'][end]'" :value="str_replace(':', '.', (string) ($hours[$day]['end'] ?? '17.00'))" :aria-label="$label.' selesai'" :aria-invalid="$wrong('hours.'.$day.'.end') ? 'true' : null" class="min-w-0 flex-1 max-sm:px-2" />
                            </span>
                        </div>
                        @foreach (['start', 'end'] as $side)<x-owner.field-error :name="'hours.'.$day.'.'.$side" :form="$formKey" />@endforeach
                    @endforeach
                    <p class="bq-hint">Isi 24.00 untuk tengah malam. Selesai lewat tengah malam, misalnya 02.00, dihitung hari berikutnya.</p>
                </div>
            </fieldset>
            <div class="border-t border-bq-border pt-1">
                <input type="hidden" name="is_active" value="0">
                <x-ui.switch end name="is_active" value="1" label="Aktif" description="Staf nonaktif tidak bisa dipesan. Booking yang sudah ada tetap berjalan." :checked="(bool) $value('is_active', true)" />
                <x-owner.field-error name="is_active" :form="$formKey" />
            </div>
        </div>
    </form>
    <x-slot:footer>
        @if ($member && $member['deletable'])
            <form id="delete-staff-{{ $member['id'] }}" method="POST" action="{{ route('owner.services.staff.destroy', $member['id']) }}" class="mr-auto">
                @csrf
                @method('DELETE')
                <x-ui.button variant="danger" x-on:click="$dispatch('open-confirm', { title: {{ \Illuminate\Support\Js::from('Hapus '.$member['name'].'?') }}, icon: 'user', detail: {{ \Illuminate\Support\Js::from(count($member['service_ids']) > 0 ? 'Mengerjakan '.count($member['service_ids']).' layanan' : 'Belum mengerjakan layanan') }}, message: {{ \Illuminate\Support\Js::from('Dihapus dari daftar staf dan tidak bisa dipilih pelanggan lagi.') }}, formId: $el.form.id, tone: 'danger', trigger: $el })">Hapus staf</x-ui.button>
            </form>
        @endif
        <x-ui.button x-on:click="hide()">Batal</x-ui.button>
        <x-ui.button type="submit" variant="primary" form="{{ $formKey }}-form">Simpan staf</x-ui.button>
    </x-slot:footer>
</x-owner.inline-form>
