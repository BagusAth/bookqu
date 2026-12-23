@extends('layouts.owner-layout')

@section('title', $promo ? 'Ubah promo' : 'Buat promo')

{{-- Create or change one promo on a page of its own (Variation 4). The ticket is what customers get and follows the fields. --}}
@php
    $formKey = $promo ? 'promo-edit-'.$promo->id : 'promo-create';
    $isOld = $errors->any() && old('_form') === $formKey;
    $value = fn (string $key) => $isOld ? old($key, is_array($values[$key]) ? [] : '') : $values[$key];
    $ids = fn (string $key): array => array_values(array_map(strval(...), array_filter((array) $value($key), is_scalar(...))));
    $state = [
        'code' => (string) $value('code'), 'type' => $value('discount_type') === 'fixed' ? 'fixed' : 'percentage', 'amount' => (string) $value('discount_value'),
        'minimum' => (string) $value('min_order_amount'), 'maximum' => (string) $value('max_discount_amount'),
        'days' => array_values(array_filter($ids('valid_days'))), 'from' => (string) $value('valid_from_time'), 'until' => (string) $value('valid_until_time'),
        'services' => array_values(array_filter($ids('applicable_services'))), 'prices' => $services,
    ];
@endphp

@section('content')
<div class="mx-auto grid max-w-5xl grid-cols-[minmax(0,1fr)] gap-5" x-data="ownerPromoForm({{ \Illuminate\Support\Js::from($state) }})">
    <x-owner.page-header lift :title="$promo ? 'Ubah promo' : 'Buat promo'" :back="route('owner.promos')" back-label="Promo"
        :purpose="$promo ? 'Perubahan berlaku untuk booking berikutnya.' : 'Tiket berubah selagi Anda mengisi.'" />

    <div class="bq-rows overflow-clip">
        <div class="p-4 sm:p-6">
            <div class="bq-ticket" aria-live="polite">
                <div class="min-w-0 p-4 sm:p-5">
                    <p class="truncate font-bq-display text-3xl leading-tight font-bold text-bq-primary uppercase sm:text-4xl" x-text="code || 'KODE'">{{ $state['code'] ?: 'KODE' }}</p>
                    <p class="font-bold text-bq-ink" x-text="discount"></p>
                </div>
                <div class="grid content-center gap-1 p-4 sm:p-5">
                    <p x-text="when"></p>
                    <p x-show="example" x-cloak><span x-text="example?.name"></span> <s class="text-bq-text-muted" x-text="example?.before"></s> menjadi <b class="text-bq-ink" x-text="example?.after"></b></p>
                </div>
            </div>
            @if ($quiet)
                <p class="mt-3 flex items-start gap-2.5 rounded-bq-control bg-bq-accent-bg px-4 py-3"><x-owner.icon name="clock" class="mt-0.5 size-4.5 shrink-0 text-bq-warning" />Hari dan jam sudah diisi dengan waktu paling sepi 30 hari terakhir: {{ $quiet['dayName'] }}, sekitar pukul {{ $quiet['hour'] }}.</p>
            @endif

            <form id="{{ $promo ? 'form-edit-voucher' : 'form-add-voucher' }}" method="POST" action="{{ $promo ? route('owner.promos.update', $promo->id) : route('owner.promos.store') }}" class="mt-6 grid grid-cols-[minmax(0,1fr)] gap-x-8 gap-y-5 lg:grid-cols-2">
                @csrf
                @if ($promo) @method('PUT') @endif
                <input type="hidden" name="_form" value="{{ $formKey }}">
                @if ($promo)<input type="hidden" name="is_active" value="{{ $values['is_active'] }}">@endif
                <div class="grid content-start gap-5">
                    <x-ui.field label="Kode promo" for="promo-code" name="code" hint="Huruf, angka, dan tanda hubung, tanpa spasi.">
                        <x-ui.input id="promo-code" name="code" :value="$state['code']" x-model="code" required maxlength="50" autocomplete="off" autocapitalize="characters" class="font-semibold uppercase placeholder:font-normal placeholder:normal-case" placeholder="Misalnya: SEPI20" />
                    </x-ui.field>
                    <div class="grid gap-2">
                        <span class="bq-label" id="promo-type-label">Jenis potongan</span>
                        <div class="flex flex-wrap gap-2" role="radiogroup" aria-labelledby="promo-type-label">
                            <x-ui.choice-chip type="radio" name="discount_type" value="percentage" label="Persen" x-model="type" :checked="$state['type'] === 'percentage'" />
                            <x-ui.choice-chip type="radio" name="discount_type" value="fixed" label="Nominal" x-model="type" :checked="$state['type'] === 'fixed'" />
                        </div>
                        <x-owner.field-error name="discount_type" />
                    </div>
                    <div class="grid gap-x-4 gap-y-5 sm:grid-cols-2">
                        <div class="grid content-start gap-1.5">
                            <label for="promo-value" class="bq-label" x-text="type === 'percentage' ? 'Nilai (%)' : 'Nilai (Rp)'">Nilai</label>
                            <x-ui.input id="promo-value" type="number" name="discount_value" inputmode="decimal" :value="$state['amount']" x-model="amount" required min="1" step="0.01" x-bind:max="type === 'percentage' ? 100 : 100000000" />
                            <x-owner.field-error name="discount_value" />
                        </div>
                        <x-ui.field label="Potongan paling besar (Rp)" for="promo-max" name="max_discount_amount" x-show="type === 'percentage'">
                            <x-ui.input id="promo-max" type="number" name="max_discount_amount" inputmode="numeric" :value="$state['maximum']" x-model="maximum" min="0" step="1" placeholder="Tanpa batas" />
                        </x-ui.field>
                        <x-ui.field label="Minimal belanja (Rp)" for="promo-min" name="min_order_amount">
                            <x-ui.input id="promo-min" type="number" name="min_order_amount" inputmode="numeric" :value="$state['minimum']" x-model="minimum" min="0" step="1" placeholder="Tanpa minimal" />
                        </x-ui.field>
                        <x-ui.field label="Kuota" for="promo-limit" name="usage_limit">
                            <x-ui.input id="promo-limit" type="number" name="usage_limit" inputmode="numeric" :value="$value('usage_limit')" min="1" placeholder="Tanpa batas" />
                        </x-ui.field>
                        <x-ui.field class="max-sm:col-span-2" label="Mulai" for="promo-start" name="start_date"><x-ui.input id="promo-start" type="date" name="start_date" :value="$value('start_date')" /></x-ui.field>
                        <x-ui.field class="max-sm:col-span-2" label="Berakhir" for="promo-end" name="end_date"><x-ui.input id="promo-end" type="date" name="end_date" :value="$value('end_date')" /></x-ui.field>
                    </div>
                </div>
                <div class="grid content-start gap-5">
                    {{-- FR-VOUCHER-006 (D-026) --}}
                    <fieldset class="grid gap-2">
                        <legend class="bq-label mb-2">Hanya di hari</legend>
                        <input type="hidden" name="valid_days" value="">
                        <div class="flex flex-wrap gap-2">
                            @foreach ([1 => 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $day => $label)
                                <x-ui.choice-chip name="valid_days[]" :value="$day" :label="$label" x-model="days" :checked="in_array((string) $day, $state['days'], true)" />
                            @endforeach
                        </div>
                        <p class="bq-hint">Tidak memilih apa pun berarti setiap hari.</p>
                        <x-owner.field-error name="valid_days.*" />
                    </fieldset>
                    <div class="grid grid-cols-2 gap-4">
                        <x-ui.field label="Dari jam" for="promo-from" name="valid_from_time"><x-ui.input id="promo-from" type="time" step="300" name="valid_from_time" :value="$state['from']" x-model="from" /></x-ui.field>
                        <x-ui.field label="Sampai jam" for="promo-until" name="valid_until_time"><x-ui.input id="promo-until" type="time" step="300" name="valid_until_time" :value="$state['until']" x-model="until" /></x-ui.field>
                    </div>
                    <p class="bq-hint -mt-3">Berlaku bila semua jam yang dipesan dimulai di rentang ini.</p>
                    <fieldset class="grid gap-2">
                        <legend class="bq-label mb-2">Layanan</legend>
                        <input type="hidden" name="applicable_services" value="">
                        <div class="flex flex-wrap gap-2">
                            @foreach ($services as $service)
                                <x-ui.choice-chip name="applicable_services[]" :value="$service['id']" :label="$service['name']" x-model="services" :checked="in_array((string) $service['id'], $state['services'], true)" />
                            @endforeach
                        </div>
                        <p class="bq-hint">Tidak memilih apa pun berarti semua layanan.</p>
                        <x-owner.field-error name="applicable_services" />
                        <x-owner.field-error name="applicable_services.*" />
                    </fieldset>
                </div>
            </form>
        </div>
        <div class="bq-inline-footer">
            @if ($promo)
                <div class="mr-auto flex flex-wrap gap-2">
                    <form id="delete-promo" method="POST" action="{{ route('owner.promos.destroy', $promo->id) }}">
                        @csrf
                        @method('DELETE')
                        <x-ui.button variant="danger" x-on:click="$dispatch('open-confirm', { title: {{ \Illuminate\Support\Js::from('Hapus promo '.$promo->code.'?') }}, message: 'Kode ini tidak bisa dipakai lagi. Booking yang sudah memakainya tidak berubah.', formId: 'delete-promo', trigger: $el })">Hapus promo</x-ui.button>
                    </form>
                    <form method="POST" action="{{ route('owner.promos.toggle', $promo->id) }}">
                        @csrf
                        @method('PATCH')
                        <x-ui.button type="submit">{{ $promo->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-ui.button>
                    </form>
                </div>
            @endif
            <x-ui.button :href="route('owner.promos')">Batal</x-ui.button>
            <x-ui.button type="submit" variant="primary" :form="$promo ? 'form-edit-voucher' : 'form-add-voucher'">{{ $promo ? 'Simpan perubahan' : 'Buat promo' }}</x-ui.button>
        </div>
    </div>
</div>
@endsection
