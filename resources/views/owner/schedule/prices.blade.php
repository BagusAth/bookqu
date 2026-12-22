{{-- Harga: rules on the left, what they do to a real day on the right. Forms open in their place. --}}
@php
    $weekendType = old('weekend_price_type', $tenant->weekend_price_type ?? 'none');
    $weekendValue = old('weekend_price_value', $tenant->weekend_price_value);
    $example = $daftarlayanan->firstWhere('is_active', true) ?? $daftarlayanan->first();
@endphp
<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,1fr)_21rem]">
    <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
        <form method="POST" action="{{ route('owner.schedule.availability', ['tab' => 'prices']) }}" class="bq-rows grid gap-4 p-4 sm:p-5"
            x-data="scheduleWeekendPrice(@js(['type' => $weekendType, 'percent' => $weekendType === 'multiplier' && $weekendValue !== null ? (int) round(((float) $weekendValue - 1) * 100) : 10, 'fixed' => $weekendType === 'fixed' && $weekendValue !== null ? (string) (int) $weekendValue : '', 'base' => (int) ($example->harga ?? 0)]))">
            @csrf
            <div class="flex flex-wrap items-baseline justify-between gap-x-4"><h2 class="text-bq-section text-bq-ink">Akhir pekan</h2><p class="text-bq-small text-bq-text-muted">Sabtu dan Minggu</p></div>
            <x-ui.segmented label="Harga akhir pekan" name="weekend_price_type" @change="type = $event.target.value"
                :options="['none' => 'Sama saja', 'multiplier' => 'Naik persen', 'fixed' => 'Harga tetap']" :selected="$weekendType" />
            <input type="hidden" name="weekend_price_value" x-bind:value="value" x-bind:disabled="type === 'none'">
            <div x-show="type !== 'none'" @if ($weekendType === 'none') x-cloak @endif class="grid items-end gap-x-4 gap-y-3 sm:grid-cols-[10rem_minmax(0,1fr)]">
                <x-ui.field label="Naik (%)" for="weekend-percent" x-show="type === 'multiplier'">
                    <x-ui.input id="weekend-percent" type="number" min="-100" max="900" step="1" inputmode="numeric" x-model="percent" x-bind:required="type === 'multiplier'" x-bind:disabled="type !== 'multiplier'" />
                </x-ui.field>
                <x-ui.field label="Harga per slot (Rp)" for="weekend-fixed" x-show="type === 'fixed'">
                    <x-ui.input id="weekend-fixed" type="number" min="0" max="100000000" step="1" inputmode="numeric" x-model="fixed" x-bind:required="type === 'fixed'" x-bind:disabled="type !== 'fixed'" />
                </x-ui.field>
                @if ($example)
                    <p class="text-bq-text-muted sm:pb-2.5" aria-live="polite">{{ $example->namalayanan }} menjadi <b class="text-bq-ink tabular-nums" x-text="result"></b>, dari {{ \App\Support\Rupiah::format($example->harga) }}.</p>
                @endif
            </div>
            <p x-show="type === 'fixed'" x-cloak class="bq-hint">Harga ini berlaku sama untuk semua layanan.</p>
            <x-owner.field-error name="weekend_price_value" />
            <div class="flex justify-end"><x-ui.button type="submit" variant="primary">Simpan</x-ui.button></div>
        </form>

        <section class="bq-rows overflow-clip" aria-labelledby="peak-title">
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-5">
                <div><h2 id="peak-title" class="text-bq-section text-bq-ink">Jam ramai</h2><p class="text-bq-small text-bq-text-muted">Tambahan harga di jam tertentu</p></div>
                <x-ui.button icon="plus" x-on:click="$dispatch('open-dialog', { id: 'peak-new', trigger: $el })">Tambah jam ramai</x-ui.button>
            </div>
            @include('owner.schedule.peak-rule', ['rule' => null])
            <ul>
                @forelse ($peakRows as $row)
                    <li class="border-t border-bq-border">
                        <div class="flex items-center gap-3 px-4 py-3 sm:gap-4 sm:px-5">
                            <span class="min-w-0 flex-1">
                                <b class="block truncate text-bq-ink" title="{{ $row['rule']->name }}">{{ $row['rule']->name }}</b>
                                <span class="block text-bq-small text-bq-text-muted">{{ $row['days'] }}, {{ $row['time'] }}</span>
                                <span class="block truncate text-bq-small text-bq-text-muted" title="{{ $row['services_title'] }}">{{ $row['services'] }}</span>
                            </span>
                            <b class="shrink-0 text-bq-ink tabular-nums">{{ $row['extra'] }}</b>
                            <x-ui.button :aria-label="'Ubah '.$row['rule']->name" x-on:click="$dispatch('open-dialog', { id: 'peak-{{ $row['rule']->id }}', trigger: $el })">Ubah</x-ui.button>
                        </div>
                        @include('owner.schedule.peak-rule', ['rule' => $row['rule']])
                    </li>
                @empty
                    <li class="border-t border-bq-border px-4 py-4 text-bq-text-muted sm:px-5">Belum ada. Semua jam memakai harga yang sama.</li>
                @endforelse
            </ul>
        </section>

        <section class="bq-rows overflow-clip" aria-labelledby="special-title">
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-5">
                <div><h2 id="special-title" class="text-bq-section text-bq-ink">Tanggal khusus</h2><p class="text-bq-small text-bq-text-muted">Mengganti harga di tanggal itu saja</p></div>
                @if ($daftarlayanan->isNotEmpty())
                    <x-ui.button icon="plus" x-on:click="$dispatch('open-dialog', { id: 'special-date', trigger: $el })">Tambah tanggal</x-ui.button>
                @endif
            </div>
            @if ($daftarlayanan->isNotEmpty())
                <x-owner.inline-form id="special-date" class="bq-row-form" title="Tambah tanggal khusus" description="Mengganti semua aturan lain di tanggal itu." reopen-for="special-date">
                    @php $isOld = old('_form') === 'special-date'; @endphp
                    <form id="special-date-form" method="POST" action="{{ route('owner.schedule.special-dates.store') }}" class="grid gap-x-8 gap-y-5 lg:grid-cols-2">
                        @csrf
                        <input type="hidden" name="_form" value="special-date">
                        <div class="grid content-start gap-5">
                            <x-ui.field label="Tanggal" for="special-day" name="tanggal" form="special-date"><x-ui.input id="special-day" type="date" name="tanggal" required :min="now('Asia/Jakarta')->toDateString()" :value="$isOld ? old('tanggal') : ''" /></x-ui.field>
                            <x-ui.field label="Harga per slot (Rp)" for="special-price" name="price" form="special-date"><x-ui.input id="special-price" type="number" name="price" required min="0" max="100000000" inputmode="numeric" :value="$isOld ? old('price') : ''" /></x-ui.field>
                        </div>
                        <fieldset class="grid content-start gap-2">
                            <legend class="bq-label mb-2">Layanan</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($daftarlayanan as $service)
                                    <x-ui.choice-chip name="service_ids[]" :value="$service->id" :label="$service->namalayanan" :checked="$isOld && in_array((string) $service->id, array_map('strval', (array) old('service_ids', [])), true)" />
                                @endforeach
                            </div>
                            <x-owner.field-error name="service_ids" form="special-date" />
                            <x-owner.field-error name="service_ids.*" form="special-date" />
                        </fieldset>
                    </form>
                    <x-slot:footer>
                        <x-ui.button x-on:click="hide()">Batal</x-ui.button>
                        <x-ui.button type="submit" form="special-date-form" variant="primary">Simpan tanggal khusus</x-ui.button>
                    </x-slot:footer>
                </x-owner.inline-form>
            @endif
            <ul>
                @forelse ($specialDates as $special)
                    @php $day = $special->tanggal->locale('id'); @endphp
                    <li class="bq-row !border-t border-bq-border">
                        <x-ui.date-tile :day="$day->format('j')" :month="$day->translatedFormat('M')" />
                        <span class="min-w-0 flex-1"><b class="block truncate text-bq-ink" title="{{ $special->service?->namalayanan }}">{{ $special->service?->namalayanan }}</b><span class="block text-bq-small text-bq-text-muted">{{ $day->translatedFormat('l, j F Y') }}</span></span>
                        <b class="shrink-0 text-bq-ink tabular-nums">{{ \App\Support\Rupiah::format($special->price) }}</b>
                        <form method="POST" id="delete-special-{{ $special->id }}" action="{{ route('owner.schedule.special-dates.destroy', $special) }}">
                            @csrf
                            @method('DELETE')
                            <x-ui.button icon="trash" icon-only class="text-bq-danger" :aria-label="'Hapus harga khusus '.$day->translatedFormat('j F').', '.$special->service?->namalayanan"
                                x-on:click="$dispatch('open-confirm', { title: 'Hapus harga khusus?', message: {{ \Illuminate\Support\Js::from($day->translatedFormat('l, j F').' kembali mengikuti aturan harga yang lain.') }}, formId: $el.form.id, trigger: $el })" />
                        </form>
                    </li>
                @empty
                    <li class="border-t border-bq-border px-4 py-4 text-bq-text-muted sm:px-5">Belum ada. Cocok untuk malam tahun baru atau hari wisuda.</li>
                @endforelse
            </ul>
        </section>
    </div>

    @if ($daftarlayanan->isNotEmpty())
        <section class="bq-rows grid gap-4 p-4 sm:p-5 @4xl/page:sticky @4xl/page:top-20" aria-labelledby="simulator-title">
            <div><h2 id="simulator-title" class="text-bq-section text-bq-ink">Coba lihat harganya</h2><p class="text-bq-small text-bq-text-muted">Harga yang dibayar pelanggan di hari itu</p></div>
            <form id="price-simulator" action="{{ route('owner.schedule.price-simulator') }}" method="GET" x-data="schedulePriceSimulator(@js((string) $example->id))"
                x-init="$nextTick(() => simulate($el))" @change="simulate($el)" @submit.prevent="simulate($el)" class="grid gap-4">
                <x-ui.field label="Layanan" for="simulator-service">
                    <x-ui.select id="simulator-service" name="idlayanan" required x-model="serviceId">
                        @foreach ($daftarlayanan as $service)<option value="{{ $service->id }}">{{ $service->namalayanan }}</option>@endforeach
                    </x-ui.select>
                </x-ui.field>
                <x-ui.field label="Tanggal" for="simulator-date">
                    <x-ui.input id="simulator-date" type="date" name="tanggal" required :value="$exampleDate->toDateString()" />
                </x-ui.field>
                <p x-show="error" x-cloak x-text="error" role="alert" class="text-bq-danger"></p>
                <ul class="grid max-h-96 divide-y divide-bq-border overflow-y-auto" tabindex="0" aria-label="Harga tiap jam" aria-live="polite" x-bind:class="busy && 'opacity-60'">
                    <template x-for="hour in hours" :key="hour.time">
                        <li class="flex items-center gap-3 py-2">
                            <b class="w-11 shrink-0 text-bq-ink tabular-nums" x-text="hour.time.replace(':', '.')"></b>
                            <span class="min-w-0 flex-1 text-bq-small text-bq-text-muted" x-text="hour.rule_label"></span>
                            <span class="shrink-0 rounded-lg px-2.5 py-1 font-bold tabular-nums" x-bind:class="hour.peak.length || hour.source === 'override' || hour.source === 'special_date' ? 'bg-bq-primary text-white' : 'bg-bq-primary-light text-bq-primary'" x-text="rupiah(hour.price)"></span>
                        </li>
                    </template>
                </ul>
                <p x-show="!busy && !error && hours.length === 0" x-cloak class="text-bq-text-muted">Tidak ada jam buka di tanggal ini.</p>
                <input type="hidden" name="idlayanan" form="apply-base-price" :value="serviceId">
            </form>
            <form method="POST" action="{{ route('owner.schedule.apply-base-price') }}" id="apply-base-price">
                @csrf
                <x-ui.button class="w-full" x-on:click="$dispatch('open-confirm', { title: 'Terapkan harga dasar?', message: 'Harga khusus per slot dihapus untuk slot kosong layanan yang dipilih. Slot yang sudah dipesan dan aturan harga lain tidak berubah.', formId: 'apply-base-price', tone: 'primary', confirmText: 'Terapkan', trigger: $el })">Terapkan harga dasar ke slot kosong</x-ui.button>
            </form>
        </section>
    @endif
</div>
