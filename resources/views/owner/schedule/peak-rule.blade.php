{{-- Add or change one peak-hour rule, open above the rule cards. --}}
@php
    $formKey = $rule ? 'peak-'.$rule->id : 'peak-new';
    $isOld = old('_form') === $formKey;
    $value = fn (string $key, mixed $default = null) => $isOld ? old($key) : ($rule ? $rule->{$key} : $default);
    $chosenDays = array_map('intval', (array) $value('days', []));
    $chosenServices = $isOld ? array_map('intval', (array) old('service_ids', [])) : ($rule?->services->modelKeys() ?? []);
@endphp
<x-owner.inline-form :id="$formKey" icon="clock" :title="$rule ? 'Ubah jam ramai' : 'Tambah jam ramai'" description="Ditambahkan ke harga slot yang mulai di jam ini." :reopen-for="$formKey">
    <form id="{{ $formKey }}-form" method="POST" class="grid gap-x-8 gap-y-5 lg:grid-cols-2" action="{{ $rule ? route('owner.schedule.peak-rules.update', $rule) : route('owner.schedule.peak-rules.store') }}">
        @csrf
        @if ($rule) @method('PUT') @endif
        <input type="hidden" name="_form" value="{{ $formKey }}">
        <div class="grid content-start gap-5">
            <x-ui.field label="Nama aturan" :for="$formKey.'-name'" name="name" :form="$formKey">
                <x-ui.input :id="$formKey.'-name'" name="name" :value="$value('name')" required maxlength="100" placeholder="Misalnya: Malam kerja" />
            </x-ui.field>
            <fieldset class="grid gap-2">
                <legend class="bq-label mb-2">Hari</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach ([1 => 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $day => $label)
                        <x-ui.choice-chip name="days[]" :value="$day" :label="$label" :checked="in_array($day, $chosenDays, true)" />
                    @endforeach
                </div>
                <x-owner.field-error name="days" :form="$formKey" />
            </fieldset>
            <div class="grid grid-cols-2 gap-4">
                <x-ui.field label="Dari jam" :for="$formKey.'-from'" name="starts_at" :form="$formKey"><x-ui.input :id="$formKey.'-from'" name="starts_at" inputmode="numeric" maxlength="5" placeholder="17.00" pattern="([01]?[0-9]|2[0-3])[.:][0-5][0-9]" title="Contoh: 17.00" :value="str_replace(':', '.', substr((string) $value('starts_at'), 0, 5))" required /></x-ui.field>
                <x-ui.field label="Sampai jam" :for="$formKey.'-to'" name="ends_at" :form="$formKey"><x-ui.input :id="$formKey.'-to'" name="ends_at" inputmode="numeric" maxlength="5" placeholder="21.00" pattern="([01]?[0-9]|2[0-3])[.:][0-5][0-9]" title="Contoh: 21.00" :value="str_replace(':', '.', substr((string) $value('ends_at'), 0, 5))" required /></x-ui.field>
            </div>
            <x-ui.field label="Tambahan harga (Rp)" :for="$formKey.'-extra'" name="extra_amount" :form="$formKey">
                <x-ui.input :id="$formKey.'-extra'" type="number" name="extra_amount" :value="$isOld ? old('extra_amount') : ($rule ? (int) $rule->extra_amount : '')" required min="0" max="100000000" step="1" inputmode="numeric" />
            </x-ui.field>
        </div>
        <fieldset class="grid content-start gap-2">
            <legend class="bq-label mb-2">Berlaku untuk</legend>
            @include('owner.partials.service-choices', ['services' => $daftarlayanan, 'chosen' => $chosenServices])
            <p class="bq-hint">Tidak memilih apa pun berarti semua layanan.</p>
            <x-owner.field-error name="service_ids" :form="$formKey" />
        </fieldset>
    </form>
    <x-slot:footer>
        @if ($rule)
            <form id="delete-peak-{{ $rule->id }}" method="POST" action="{{ route('owner.schedule.peak-rules.destroy', $rule) }}" class="mr-auto">
                @csrf
                @method('DELETE')
                <x-ui.button variant="danger" x-on:click="$dispatch('open-confirm', { title: 'Hapus aturan jam ramai?', message: 'Tambahan harganya berhenti berlaku. Booking yang sudah dibuat tidak berubah.', detail: {{ \Illuminate\Support\Js::from($rule->name) }}, icon: 'clock', formId: $el.form.id, trigger: $el })">Hapus aturan</x-ui.button>
            </form>
        @endif
        <x-ui.button x-on:click="hide()">Batal</x-ui.button>
        <x-ui.button type="submit" :form="$formKey.'-form'" variant="primary">{{ $rule ? 'Simpan perubahan' : 'Simpan aturan' }}</x-ui.button>
    </x-slot:footer>
</x-owner.inline-form>
