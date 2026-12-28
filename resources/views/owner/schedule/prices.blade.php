{{-- Harga: what a customer pays on the coming seven days, and under it the three kinds of rules that make those prices. --}}
@php
    $weekendType = old('weekend_price_type', $weekendRule['type']);
    $weekendValue = old('weekend_price_value', $weekendRule['value']);
    $example = $priceWeek['service'] ?? null;
    $clock = fn (int $hour): string => sprintf('%02d.00', $hour);
@endphp
@if ($priceWeek)
    <section class="bq-rows overflow-clip" aria-labelledby="price-week-title">
        <div class="flex flex-wrap items-center gap-3 border-b border-bq-border px-4 py-3.5 sm:px-5">
            <x-ui.service-image :src="$example->picture_url" class="size-11 rounded-bq-control" />
            <div class="min-w-0 flex-1 basis-40"><h2 id="price-week-title" class="text-bq-section text-bq-ink">Harga 7 hari ke depan</h2><p class="text-bq-small text-bq-text-muted">Yang dibayar pelanggan. Pilih harinya untuk melihat tiap jam.</p></div>
            @if ($daftarlayanan->count() > 1)
                <form method="GET" action="{{ route('owner.schedule') }}" class="flex min-w-0 items-center gap-2 max-sm:w-full">
                    <input type="hidden" name="tab" value="prices">
                    <x-ui.select name="layanan" aria-label="Layanan" x-on:change="$el.form.requestSubmit()" class="min-w-0 max-sm:flex-1 sm:w-72">
                        @foreach ($daftarlayanan as $service)<option value="{{ $service->id }}" @selected($service->id === $example->id)>{{ $service->namalayanan }}{{ $service->is_active ? '' : ' (tidak aktif)' }}</option>@endforeach
                    </x-ui.select>
                    <noscript><button class="bq-btn bq-btn-secondary">Tampilkan</button></noscript>
                </form>
            @else
                <b class="truncate text-bq-ink" title="{{ $example->namalayanan }}">{{ $example->namalayanan }}</b>
            @endif
        </div>
        <ol class="grid grid-cols-7 gap-1.5 px-3 pt-4 pb-2 @2xl/page:gap-3.5 @2xl/page:px-5">
            @foreach ($priceWeek['days'] as $day)
                @php $about = $day['full'].', '.($day['closed'] !== null ? 'tutup: '.$day['closed'] : $day['priceLabel'].($day['change'] ? ', '.$day['change'].', '.$day['reason'] : '').($day['highest'] ? ', jam ramai sampai '.$day['highestLabel'] : '')); @endphp
                <li class="min-w-0">
                    <button type="button" class="group flex h-full w-full cursor-pointer flex-col rounded-bq-control text-center" title="{{ $about }}" aria-label="{{ $about }}. Lihat harga tiap jam"
                        x-on:click="$dispatch('open-dialog', { id: 'price-check', date: '{{ $day['date'] }}', trigger: $el })">
                        <span class="flex h-46 w-full flex-col justify-end">
                            @if ($day['closed'] !== null)
                                <span class="mb-1.5 text-bq-small text-bq-text-muted">Tutup</span>
                                <span class="bq-price-closed block h-1/3 rounded-t-bq-control"></span>
                            @else
                                {{-- The amount on top is what the top of the bar stands for; in busy hours the usual price stands in its own part. --}}
                                <b @class(['font-bq-display text-bq-small leading-5 tabular-nums @2xl/page:text-[1.125rem] @2xl/page:leading-6', 'text-bq-primary' => $day['raised'] || $day['highest'], 'text-bq-ink' => ! $day['raised'] && ! $day['highest']])><span class="@max-2xl/page:hidden">{{ substr($day['highestLabel'] ?? $day['priceLabel'], 2) }}</span><span class="@2xl/page:hidden">{{ $day['highest'] ? $day['highestShort'] : $day['short'] }}</span></b>
                                <span class="mt-1.5 flex flex-col overflow-clip rounded-t-bq-control bg-bq-data-bg group-hover:brightness-97" style="height: {{ round($day['height'] * 1.4) }}px">
                                    @if ($day['highest'])<span class="bq-price-peak block shrink-0 rounded-t-bq-control" style="height: {{ max(12, round($day['peakPart'] * 1.4)) }}px"></span>@endif
                                    @if ($day['change'])<span @class(['grid shrink-0 place-items-center overflow-clip text-[12px] font-bold whitespace-nowrap @2xl/page:text-bq-small', 'bg-bq-primary text-white' => $day['raised'], 'text-bq-ink' => ! $day['raised']]) style="height: {{ max(24, round($day['risePart'] * 1.4)) }}px">{{ $day['change'] }}</span>@endif
                                    @if ($day['highest'])<b class="py-1 text-[12px] leading-4 whitespace-nowrap text-bq-ink tabular-nums @2xl/page:text-bq-body"><span class="@max-2xl/page:hidden">{{ substr($day['priceLabel'], 2) }}</span><span class="@2xl/page:hidden">{{ $day['short'] }}</span></b>@endif
                                </span>
                            @endif
                        </span>
                        <span class="block w-full border-t-2 border-bq-ink py-2 leading-tight group-hover:text-bq-primary"><b @class(['text-bq-body', 'text-bq-primary' => $day['today'], 'text-bq-ink' => ! $day['today']])>{{ $day['weekday'] }}</b> <span class="text-bq-text-muted @max-2xl/page:block">{{ $day['number'] }}</span></span>
                    </button>
                </li>
            @endforeach
        </ol>
        @if (collect($priceWeek['days'])->contains(fn (array $day): bool => $day['highest'] !== null && $day['closed'] === null))
            <p class="flex items-center gap-2 px-4 pb-3 text-bq-small text-bq-text-muted sm:px-5"><span aria-hidden="true" class="bq-price-peak size-5 shrink-0 rounded-bq-tiny"></span>Tambahan di jam ramai. Angka di atas batang adalah harga tertingginya.</p>
        @endif
        <form method="POST" action="{{ route('owner.schedule.apply-base-price') }}" id="apply-base-price" class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1 bg-bq-surface-2 px-4 py-2 sm:px-5">
            @csrf
            <input type="hidden" name="idlayanan" value="{{ $example->id }}">
            <p class="min-w-0 flex-1 basis-72 py-1.5 text-bq-ink">{{ $priceWeek['own']['text'] ?? 'Semua slot kosong 7 hari ini mengikuti aturan harga.' }}</p>
            <button type="button" class="bq-link min-h-11 cursor-pointer text-left font-semibold" x-on:click="$dispatch('open-confirm', { title: 'Terapkan harga dasar?', message: 'Harga khusus per slot dihapus dari semua slot kosong layanan ini. Slot yang sudah dipesan dan aturan harga lain tidak berubah.', detail: {{ \Illuminate\Support\Js::from($example->namalayanan.', '.\App\Support\Rupiah::format($example->harga)) }}, formId: 'apply-base-price', icon: 'tag', tone: 'primary', confirmText: 'Terapkan', trigger: $el })">Terapkan harga dasar ke slot kosong</button>
        </form>
    </section>

    <x-owner.inline-form id="price-check" icon="search" title="Coba lihat harganya" description="Harga yang dibayar pelanggan di hari itu, jam demi jam.">
        <form id="price-simulator" action="{{ route('owner.schedule.price-simulator') }}" method="GET" x-data="schedulePriceSimulator(@js((string) $example->id))"
            x-init="open && $nextTick(() => simulate($el))" x-on:open-dialog.window="opened($el, $event.detail)" @change="simulate($el)" @submit.prevent="simulate($el)" class="grid items-start gap-x-8 gap-y-4 @3xl/page:grid-cols-[17rem_minmax(0,1fr)]">
            <div class="grid gap-4">
                <x-ui.field label="Tanggal" for="simulator-date">
                    <x-ui.input id="simulator-date" type="date" name="tanggal" required :value="$exampleDate->toDateString()" />
                </x-ui.field>
                <x-ui.field label="Layanan" for="simulator-service">
                    <x-ui.select id="simulator-service" name="idlayanan" required x-model="serviceId">
                        @foreach ($daftarlayanan as $service)<option value="{{ $service->id }}">{{ $service->namalayanan }}</option>@endforeach
                    </x-ui.select>
                </x-ui.field>
            </div>
            <div class="grid content-start gap-3">
                <p x-show="error" x-cloak x-text="error" role="alert" class="text-bq-danger"></p>
                <x-owner.price-day-note role="status" />
                <ul class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,15rem),1fr))] gap-2" aria-label="Harga tiap jam" aria-live="polite" x-bind:class="busy && 'opacity-60'">
                    <template x-for="range in ranges" :key="range.from">
                        <li class="flex items-center gap-3 rounded-bq-control px-3.5 py-3" x-bind:class="range.raised ? 'bg-bq-primary-light' : 'bg-bq-data-bg'">
                            <span class="min-w-0 flex-1"><b class="block text-bq-ink tabular-nums" x-text="range.from === range.to ? 'Mulai ' + range.from : 'Mulai ' + range.from + ' sampai ' + range.to"></b><span class="block text-bq-small text-bq-ink" x-text="range.label"></span></span>
                            <span class="shrink-0 font-bq-display text-bq-section font-bold tabular-nums" x-bind:class="range.raised ? 'text-bq-primary' : 'text-bq-ink'" x-text="rupiah(range.price)"></span>
                        </li>
                    </template>
                </ul>
            </div>
        </form>
    </x-owner.inline-form>
@else
    <x-owner.first-time title="Buat layanan dulu" scene="foto" description="Harga dasar diisi saat layanan dibuat. Aturan di bawah menambah atau menggantinya.">
        <x-slot:action><x-ui.button variant="primary" icon="plus" :href="route('owner.services.create')">Tambah layanan</x-ui.button></x-slot:action>
    </x-owner.first-time>
@endif

{{-- The forms of the rules open here, over the full width, above the cards their buttons stand in. --}}
@include('owner.schedule.peak-rule', ['rule' => null])
@foreach ($peakRules as $rule)
    @include('owner.schedule.peak-rule', ['rule' => $rule])
@endforeach
@if ($daftarlayanan->isNotEmpty())
    <x-owner.inline-form id="special-date" icon="star" title="Tambah tanggal khusus" description="Mengganti semua aturan lain di tanggal itu." reopen-for="special-date">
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
                @include('owner.partials.service-choices', ['services' => $daftarlayanan, 'chosen' => $isOld ? array_map('intval', array_filter((array) old('service_ids', []), is_scalar(...))) : []])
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

<div class="grid grid-cols-[minmax(0,1fr)] gap-4 @4xl/page:grid-cols-3">
    <form method="POST" action="{{ route('owner.schedule.availability', array_filter(['tab' => 'prices', 'layanan' => request()->integer('layanan')])) }}" class="bq-rows flex flex-col overflow-clip"
        x-data="scheduleWeekendPrice(@js(['type' => $weekendType, 'percent' => $weekendType === 'multiplier' && $weekendValue !== null ? (int) round(((float) $weekendValue - 1) * 100) : 10, 'fixed' => $weekendType === 'fixed' && $weekendValue !== null ? (string) (int) $weekendValue : '', 'base' => (int) ($example->harga ?? 0)]))">
        @csrf
        <x-ui.panel-head title="Akhir pekan" :description="$weekendLabel" icon="calendar" tone="brand" />
        <div class="flex flex-1 flex-col gap-4 p-4 sm:p-5">
                <x-ui.segmented label="Harga akhir pekan" class="flex-wrap self-start" name="weekend_price_type" @change="type = $event.target.value"
                    :options="['none' => 'Sama', 'multiplier' => 'Persen', 'fixed' => 'Harga tetap']" :selected="$weekendType" />
                <input type="hidden" name="weekend_price_value" x-bind:value="value" x-bind:disabled="type === 'none'">
                <div x-show="type !== 'none'" @if ($weekendType === 'none') x-cloak @endif class="grid gap-3">
                    <x-ui.field label="Naik (%)" for="weekend-percent" x-show="type === 'multiplier'" hint="Untuk potongan pakai minus, misalnya -20. Paling banyak -99.">
                        <x-ui.input id="weekend-percent" type="number" min="-99" max="900" step="1" inputmode="numeric" x-model="percent" x-bind:required="type === 'multiplier'" x-bind:disabled="type !== 'multiplier'" />
                    </x-ui.field>
                    <x-ui.field label="Harga per slot (Rp)" for="weekend-fixed" x-show="type === 'fixed'">
                        <x-ui.input id="weekend-fixed" type="number" min="1" max="100000000" step="1" inputmode="numeric" x-model="fixed" x-bind:required="type === 'fixed'" x-bind:disabled="type !== 'fixed'" />
                    </x-ui.field>
                    @if ($example)
                        <p x-show="problem" x-cloak class="text-bq-body text-bq-danger" role="status" x-text="problem"></p>
                        <p x-show="!problem" class="text-bq-small" aria-live="polite">{{ $example->namalayanan }}: {{ \App\Support\Rupiah::format($example->harga) }} menjadi <b class="text-bq-ink tabular-nums" x-text="result"></b></p>
                    @endif
                </div>
                <p x-show="type === 'fixed'" x-cloak class="bq-hint">Harga ini berlaku sama untuk semua layanan.</p>
                <x-owner.field-error name="weekend_price_value" />
            <div class="mt-auto flex justify-end"><x-ui.button type="submit" variant="primary">Simpan</x-ui.button></div>
        </div>
    </form>

    <section class="bq-rows flex flex-col overflow-clip" aria-label="Jam ramai">
        <x-ui.panel-head title="Jam ramai" description="Tambahan harga di jam tertentu" icon="clock" tone="soft" />
        <div class="flex flex-1 flex-col gap-4 p-4 sm:p-5">
            <div role="img" aria-label="{{ $peakHours['example'] ? 'Contoh jam ramai: 16.00 sampai 19.00' : 'Jam ramai Anda antara '.$clock($peakHours['from']).' dan '.$clock($peakHours['from'] + count($peakHours['hours'])) }}">
                <div class="flex h-10 items-end gap-1">@foreach ($peakHours['hours'] as $busy)<span @class(['flex-1 rounded-t-bq-tiny', 'h-9' => $busy, 'h-3 bg-bq-border-strong/60' => ! $busy, 'bg-bq-primary' => $busy && ! $peakHours['example'], 'bg-bq-selected-border' => $busy && $peakHours['example']])></span>@endforeach</div>
                <div class="mt-1 flex justify-between gap-2 text-bq-small text-bq-text-muted tabular-nums"><span>{{ $clock($peakHours['from']) }}</span>@if ($peakHours['example'])<span>Contoh: 16.00 sampai 19.00</span>@endif<span>{{ $clock($peakHours['from'] + count($peakHours['hours'])) }}</span></div>
            </div>
            @if ($peakRows === [])
                <p class="text-bq-ink">Belum ada. Semua jam memakai harga yang sama.</p>
            @else
                <ul class="-mx-4 max-h-80 divide-y divide-bq-border overflow-y-auto border-y border-bq-border sm:-mx-5">
                    @foreach ($peakRows as $row)
                        <li class="flex items-center gap-3 px-4 py-3 sm:px-5">
                            <span class="min-w-0 flex-1">
                                <b class="block truncate text-bq-ink" title="{{ $row['rule']->name }}">{{ $row['rule']->name }}</b>
                                <b class="block text-bq-primary tabular-nums">{{ $row['extra'] }}</b>
                                <span class="block text-bq-small text-bq-text-muted">{{ $row['days'] }}, {{ $row['time'] }}</span>
                                <span class="block truncate text-bq-small text-bq-text-muted" title="{{ $row['services_title'] }}">{{ $row['services'] }}</span>
                            </span>
                            <x-ui.button :aria-label="'Ubah '.$row['rule']->name" x-on:click="$dispatch('open-dialog', { id: 'peak-{{ $row['rule']->id }}', trigger: $el })">Ubah</x-ui.button>
                        </li>
                    @endforeach
                </ul>
            @endif
            <x-ui.button icon="plus" class="mt-auto w-full" x-on:click="$dispatch('open-dialog', { id: 'peak-new', trigger: $el })">Tambah jam ramai</x-ui.button>
        </div>
    </section>

    <section class="bq-rows flex flex-col overflow-clip" aria-label="Tanggal khusus">
        <x-ui.panel-head title="Tanggal khusus" description="Mengganti harga di tanggal itu saja" icon="star" tone="data" />
        <div class="flex flex-1 flex-col gap-4 p-4 sm:p-5">
            @if ($specialDates->isEmpty())
                <div class="flex items-center gap-3">
                    <span aria-hidden="true" class="w-14 shrink-0 overflow-clip rounded-bq-control text-center outline -outline-offset-1 outline-bq-border"><span class="block bg-bq-ink text-bq-small font-bold text-white">Des</span><b class="block py-0.5 font-bq-display text-bq-figure-medium text-bq-ink">31</b></span>
                    <p><b class="block text-bq-ink">Malam tahun baru</b><span class="block text-bq-small text-bq-text-muted">Contoh tanggal yang sering dinaikkan</span></p>
                </div>
                <p class="text-bq-ink">Belum ada. Harganya mengganti harga hari itu saja.</p>
            @else
                <ul class="-mx-4 -mt-4 max-h-96 divide-y divide-bq-border overflow-y-auto border-b border-bq-border sm:-mx-5 sm:-mt-5">
                    @foreach ($specialDates as $special)
                        @php $day = $special->tanggal->locale('id'); @endphp
                        <li class="flex items-center gap-3 px-4 py-3 sm:px-5">
                            <span aria-hidden="true" class="w-12 shrink-0 overflow-clip rounded-bq-control text-center outline -outline-offset-1 outline-bq-border"><span class="block bg-bq-ink text-[12px] font-bold text-white">{{ $day->translatedFormat('M') }}</span><b class="block py-0.5 font-bq-display text-bq-figure-small leading-7 text-bq-ink">{{ $day->format('j') }}</b></span>
                            <span class="min-w-0 flex-1">
                                <b class="block truncate text-bq-ink" title="{{ $special->service?->namalayanan }}">{{ $special->service?->namalayanan }}</b>
                                <b class="block text-bq-ink tabular-nums">{{ \App\Support\Rupiah::format($special->price) }}</b>
                                <span class="block text-bq-small text-bq-text-muted">{{ $day->translatedFormat('l, j F Y') }}</span>
                            </span>
                            <form method="POST" id="delete-special-{{ $special->id }}" action="{{ route('owner.schedule.special-dates.destroy', $special) }}">
                                @csrf
                                @method('DELETE')
                                <x-ui.button icon="trash" icon-only class="text-bq-danger" :aria-label="'Hapus harga khusus '.$day->translatedFormat('j F').', '.$special->service?->namalayanan"
                                    x-on:click="$dispatch('open-confirm', { title: 'Hapus harga khusus?', message: 'Tanggal ini kembali mengikuti aturan harga yang lain.', detail: {{ \Illuminate\Support\Js::from($day->translatedFormat('l, j F Y').', '.$special->service?->namalayanan) }}, icon: 'calendar', formId: $el.form.id, trigger: $el })" />
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($daftarlayanan->isNotEmpty())
                <x-ui.button icon="plus" class="mt-auto w-full" x-on:click="$dispatch('open-dialog', { id: 'special-date', trigger: $el })">Tambah tanggal</x-ui.button>
            @endif
        </div>
    </section>
</div>
