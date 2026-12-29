@extends('owner.layouts.app')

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
        // A service that is gone has no box to untick.
        'services' => array_values(array_intersect(array_map(strval(...), array_column($services, 'id')), $ids('applicable_services'))), 'prices' => $services,
        'picking' => ($isOld ? old('service_scope') : $scope) === 'some',
    ];
@endphp

@section('content')
<div class="mx-auto grid max-w-5xl grid-cols-[minmax(0,1fr)] gap-5" x-data="ownerPromoForm({{ \Illuminate\Support\Js::from($state) }})">
    <x-owner.page-header lift :title="$promo ? 'Ubah promo' : 'Buat promo'" :back="route('owner.promos')" back-label="Promo"
        :purpose="$promo ? 'Perubahan berlaku untuk booking berikutnya.' : 'Tiket berubah selagi Anda mengisi.'" />

    <section aria-labelledby="promo-preview-title" class="rounded-bq-panel bg-bq-primary-light p-4 sm:p-5">
        <h2 id="promo-preview-title" class="mb-3 font-bold text-bq-ink">Yang didapat pelanggan</h2>
            <div class="bq-promo bq-ticket" aria-live="polite">
                <div class="bq-promo-stub">
                    <span class="bq-promo-mark" x-show="type === 'percentage'" aria-hidden="true">%</span>
                    <p class="text-bq-small font-semibold text-bq-text-muted" x-text="type === 'percentage' ? 'Diskon' : 'Potongan'"></p>
                    <p class="font-bq-display leading-none font-bold wrap-anywhere text-bq-primary" x-bind:class="type === 'fixed' && Number(amount) >= 1000000 ? 'text-2xl' : 'text-4xl'" x-text="Number(amount) ? discount.replace(/^\S+ /, '') : (type === 'percentage' ? '0%' : 'Rp0')"></p>
                </div>
                <div class="grid min-w-0 content-center gap-0.5 px-4 pb-4 sm:px-6 @2xl/page:py-4">
                    <p class="font-bq-display text-2xl leading-tight font-bold break-all text-bq-ink uppercase" x-text="code || 'KODE'">{{ $state['code'] ?: 'KODE' }}</p>
                    <p class="font-semibold text-bq-ink first-letter:uppercase" x-show="Number(minimum) || (type === 'percentage' && Number(maximum))" x-text="[Number(minimum) ? 'minimal belanja ' + rupiah(minimum) : '', type === 'percentage' && Number(maximum) ? 'potongan maksimal ' + rupiah(maximum) : ''].filter(Boolean).join(', ')"></p>
                    <p class="text-bq-text-muted"><span x-text="when"></span>, <span x-text="services.length ? services.length + ' layanan' : (picking ? 'belum memilih layanan' : 'semua layanan')"></span></p>
                    <p x-show="example" x-cloak class="text-bq-text-muted"><span x-text="example?.name"></span> <s x-text="example?.before"></s> menjadi <b class="text-bq-ink" x-text="example?.after"></b></p>
                </div>
            </div>
            @if ($quiet)
                <p class="mt-3 flex items-start gap-2.5 rounded-bq-control bg-bq-surface px-4 py-3"><x-owner.icon name="clock" class="mt-0.5 size-4.5 shrink-0 text-bq-primary" />Hari dan jam sudah diisi dengan waktu paling sepi 30 hari terakhir: {{ $quiet['dayName'] }}, sekitar pukul {{ $quiet['hour'] }}.</p>
            @endif
    </section>

            <form id="{{ $promo ? 'form-edit-voucher' : 'form-add-voucher' }}" method="POST" action="{{ $promo ? route('owner.promos.update', $promo->id) : route('owner.promos.store') }}" data-guard="{{ $errors->any() ? 'edited' : '' }}" class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 lg:grid-cols-2">
                @csrf
                @if ($promo) @method('PUT') @endif
                <input type="hidden" name="_form" value="{{ $formKey }}">
                <section class="bq-panel min-w-0 overflow-clip">
                    <x-ui.panel-head number="1" title="Kode dan potongan" description="Kode diketik pelanggan saat memesan" />
                    <div class="grid content-start gap-5 p-4 sm:p-5">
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
                        {{-- A fixed cut has no largest cut: an old value must not lower it without being seen. --}}
                        <x-ui.field label="Maks. potongan (Rp)" for="promo-max" name="max_discount_amount" x-show="type === 'percentage'">
                            <x-ui.input id="promo-max" x-bind:disabled="type !== 'percentage'" type="number" name="max_discount_amount" inputmode="numeric" :value="$state['maximum']" x-model="maximum" min="0" step="1" placeholder="Tanpa batas" />
                            <input type="hidden" name="max_discount_amount" value="" @disabled($state['type'] === 'percentage') x-bind:disabled="type === 'percentage'">
                        </x-ui.field>
                        <x-ui.field label="Minimal belanja (Rp)" for="promo-min" name="min_order_amount">
                            <x-ui.input id="promo-min" type="number" name="min_order_amount" inputmode="numeric" :value="$state['minimum']" x-model="minimum" min="0" step="1" placeholder="Tanpa minimal" />
                        </x-ui.field>
                        <x-ui.field label="Kuota" for="promo-limit" name="usage_limit">
                            <x-ui.input id="promo-limit" type="number" name="usage_limit" inputmode="numeric" :value="$value('usage_limit')" min="1" placeholder="Tanpa batas" />
                        </x-ui.field>
                    </div>
                    </div>
                </section>
                <section class="bq-panel min-w-0 overflow-clip">
                    <x-ui.panel-head number="2" title="Kapan berlaku" description="Kosongkan bila berlaku kapan saja" />
                    <div class="grid content-start gap-5 p-4 sm:p-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.field label="Mulai" for="promo-start" name="start_date"><x-ui.input id="promo-start" type="date" name="start_date" :value="$value('start_date')" /></x-ui.field>
                        <x-ui.field label="Berakhir" for="promo-end" name="end_date"><x-ui.input id="promo-end" type="date" name="end_date" :value="$value('end_date')" /></x-ui.field>
                    </div>
                    {{-- FR-VOUCHER-006 (D-026) --}}
                    <fieldset class="grid gap-2">
                        <legend class="bq-label mb-2">Hanya di hari</legend>
                        <input type="hidden" name="valid_days" value="">
                        <div class="grid grid-cols-7 gap-1.5 [&_.bq-choice]:justify-center [&_.bq-choice]:px-0">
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
                    @if ($promo)
                        <div class="border-t border-bq-border pt-3">
                            <input type="hidden" name="is_active" value="0">
                            <x-ui.switch end name="is_active" value="1" :checked="(string) $value('is_active') === '1'" label="Promo aktif" description="Matikan untuk menghentikan kode ini sementara." />
                        </div>
                    @endif
                    </div>
                </section>
                <fieldset class="bq-panel min-w-0 overflow-clip lg:col-span-2">
                    <legend class="sr-only">Layanan</legend>
                    <x-ui.panel-head number="3" title="Berlaku untuk" description="Semua layanan, atau hanya yang Anda pilih" />
                    <div class="grid gap-2 p-4 sm:p-5">
                    <input type="hidden" name="applicable_services" value="">
                    <div class="flex flex-wrap gap-2">
                        <label class="bq-choice"><input type="radio" class="sr-only" name="service_scope" value="all" @checked(! $state['picking']) x-bind:checked="!picking" x-on:change="picking = false; services = []">Semua layanan</label>
                        <label class="bq-choice"><input type="radio" class="sr-only" name="service_scope" value="some" @checked($state['picking']) x-bind:checked="picking" x-on:change="picking = true">Pilih layanan</label>
                    </div>
                    <div x-show="picking" @if (! $state['picking']) x-cloak @endif class="mt-1 grid gap-2">
                        <div class="grid grid-cols-[minmax(0,1fr)] gap-2 @xl/page:grid-cols-2 @3xl/page:grid-cols-3">
                            @foreach ($services as $service)
                                <label class="bq-choice font-normal"><input type="checkbox" name="applicable_services[]" value="{{ $service['id'] }}" class="size-4 shrink-0" x-model="services" @checked(in_array((string) $service['id'], $state['services'], true))><span class="min-w-0 flex-1 truncate" title="{{ $service['name'] }}">{{ $service['name'] }}</span></label>
                            @endforeach
                        </div>
                        <p class="bq-hint" aria-live="polite" x-text="services.length ? services.length + ' layanan dipilih.' : 'Pilih minimal satu layanan.'"></p>
                    </div>
                    <x-owner.field-error name="applicable_services" />
                    <x-owner.field-error name="service_scope" />
                    <x-owner.field-error name="applicable_services.*" />
                    </div>
                </fieldset>
            </form>
        <div class="bq-panel flex flex-wrap items-center justify-end gap-2 px-4 py-3.5 sm:px-5">
            @if ($promo)
                <div class="mr-auto flex flex-wrap gap-2">
                    <form id="delete-promo" method="POST" action="{{ route('owner.promos.destroy', $promo->id) }}">
                        @csrf
                        @method('DELETE')
                        <x-ui.button variant="danger" x-on:click="$dispatch('open-confirm', { title: {{ \Illuminate\Support\Js::from('Hapus promo '.$promo->code.'?') }}, message: 'Kode ini tidak bisa dipakai lagi. Booking yang sudah memakainya tidak berubah.', detail: {{ \Illuminate\Support\Js::from(((int) $promo->used_count).' kali dipakai') }}, formId: 'delete-promo', icon: 'tag', tone: 'danger', trigger: $el })">Hapus promo</x-ui.button>
                    </form>
                </div>
            @endif
            <x-ui.button :href="route('owner.promos')">Batal</x-ui.button>
            <x-ui.button type="submit" variant="primary" :form="$promo ? 'form-edit-voucher' : 'form-add-voucher'">{{ $promo ? 'Simpan perubahan' : 'Buat promo' }}</x-ui.button>
        </div>
</div>
@endsection
