{{-- Step 2: price, duration and how a slot is sold (AC-LYN-03, BQ-194: only the owner decides that). --}}
@php
    $ways = [
        'private' => ['Disewa satu pihak', 'Satu booking menutup slot. Harga dihitung per slot, berapa pun orangnya.', 4],
        'shared' => ['Dipakai bersama per orang', 'Beberapa pelanggan bisa memesan slot yang sama. Harga dihitung per orang.', 1],
    ];
@endphp

<section class="bq-panel overflow-clip">
    <x-ui.panel-head number="2" title="Harga dan waktu" description="Satu booking memakai satu slot" />
    <div class="grid grid-cols-[minmax(0,1fr)] gap-5 p-4 sm:p-5">
        <div class="grid grid-cols-2 gap-x-3.5 gap-y-4 @2xl/page:grid-cols-[1.2fr_1fr_1fr]">
            {{-- The field shows "500.000"; the plain number goes along in the hidden field. The cursor keeps its place while the dots move. --}}
            <x-ui.field label="Harga" for="service-price" name="harga" class="@max-2xl/page:col-span-full" x-data="{
                get priceText() { return this.price === '' ? '' : new Intl.NumberFormat('id-ID').format(Number(this.price) || 0) },
                typePrice(field) {
                    let after = field.value.slice(field.selectionStart).replace(/\D/g, '').length;
                    this.price = field.value.replace(/\D/g, '');
                    field.value = this.priceText;
                    let place = field.value.length;
                    while (after > 0 && place > 0) { if (/\d/.test(field.value[--place])) after--; }
                    field.setSelectionRange(place, place);
                },
            }">
                <input type="hidden" name="harga" value="{{ $value('harga') }}" x-bind:value="price">
                <span class="relative block">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-bq-text-muted" aria-hidden="true">Rp</span>
                    <input id="service-price" type="text" inputmode="numeric" autocomplete="off" required maxlength="14" value="{{ $value('harga') === '' ? '' : number_format((float) $value('harga'), 0, ',', '.') }}"
                        x-bind:value="priceText" x-on:input="typePrice($el)" @if ($isOld && $errors->has('harga')) aria-invalid="true" @endif
                        class="bq-input bq-num w-full pl-10 font-bq-display py-0 text-2xl! leading-7 font-bold">
                </span>
            </x-ui.field>
            <x-ui.field label="Dihitung per" for="service-price-unit" name="satuan_harga">
                <x-ui.input id="service-price-unit" name="satuan_harga" maxlength="20" list="service-price-units" :value="$value('satuan_harga')" x-model="unit" />
                <datalist id="service-price-units"><option value="sesi"><option value="orang"><option value="jam"><option value="paket"></datalist>
            </x-ui.field>
            <x-ui.field x-show="mode === 'private'" x-cloak label="Maksimal orang" for="service-max-people" name="max_people" hint="Opsional, info untuk pelanggan.">
                <x-ui.input id="service-max-people" name="max_people" type="number" inputmode="numeric" min="1" max="9999" :value="$value('max_people')" x-model="maxPeople" x-bind:disabled="mode !== 'private'" />
            </x-ui.field>
            <div x-show="usesCapacity" x-cloak class="grid content-start gap-1.5" x-bind:class="mode === 'private' && 'col-span-full'">
                <label for="service-capacity" class="bq-label" x-text="mode === 'private' ? 'Booking bersamaan' : 'Kuota peserta'">Kuota peserta</label>
                <x-ui.input id="service-capacity" name="kapasitas" type="number" inputmode="numeric" min="1" max="9999" required :value="$value('kapasitas')" x-model="capacity" x-bind:disabled="!usesCapacity" x-bind:class="mode === 'private' && '@2xl/page:max-w-52'" />
                <p class="bq-hint" x-text="mode === 'private' ? 'Jumlah pelanggan yang bisa dilayani di jam yang sama. Isi sesuai jumlah staf.' : 'Orang dalam satu slot.'"></p>
                <x-owner.field-error name="kapasitas" :form="$formKey" />
            </div>
        </div>

        <fieldset class="grid gap-2">
            <legend class="bq-label mb-2">Durasi</legend>
            <div class="flex flex-wrap gap-2">
                @foreach ($durationPresets as $minutes)
                    <x-ui.choice-chip type="radio" name="_durasi" :value="$minutes" :label="$minutes.' menit'" x-bind:checked="!custom && Number(duration) === {{ $minutes }}" x-on:change="custom = false; duration = '{{ $minutes }}'" />
                @endforeach
                <x-ui.choice-chip type="radio" name="_durasi" value="lainnya" label="Lainnya" x-bind:checked="custom" x-on:change="custom = true; $nextTick(() => $refs.duration.select())" />
            </div>
            <div x-show="custom" @unless ($preview['custom']) x-cloak @endunless class="mt-1 grid gap-4 rounded-bq-panel bg-bq-background p-4 sm:grid-cols-2">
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

        <fieldset class="grid gap-2">
            <legend class="bq-label mb-2">Cara dijual</legend>
            <input type="hidden" name="booking_mode" value="">
            <div class="grid grid-cols-[minmax(0,1fr)] gap-3 sm:grid-cols-2">
                @foreach ($ways as $way => [$label, $note, $people])
                    <label class="group relative block min-w-0 cursor-pointer rounded-bq-panel border border-bq-border-strong bg-bq-surface p-4 hover:bg-bq-background has-checked:border-transparent has-checked:bq-selected has-checked:hover:bg-bq-primary-light has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-bq-primary">
                        <input type="radio" name="booking_mode" value="{{ $way }}" x-model="mode" x-on:change="useUnitOf('{{ $way }}')" required class="sr-only" @checked($preview['mode'] === $way)>
                        <span class="flex items-center justify-between gap-3">
                            <span aria-hidden="true" class="flex h-8.5 items-center gap-1.5 rounded-bq-small bg-bq-surface-2 px-2.5 group-has-checked:bg-bq-surface">
                                @for ($seat = 1; $seat <= 4; $seat++)<span @class(['size-4 rounded-full border-2', 'border-bq-primary bg-bq-primary' => $seat <= $people, 'border-bq-border-strong bg-bq-surface' => $seat > $people])></span>@endfor
                            </span>
                            <x-owner.icon name="check" class="size-5 opacity-0 group-has-checked:opacity-100" />
                        </span>
                        <span class="mt-3 block font-bold text-bq-ink">{{ $label }}</span>
                        <span class="block text-bq-small text-bq-text-muted">{{ $note }}</span>
                    </label>
                @endforeach
            </div>
            <x-owner.field-error name="booking_mode" :form="$formKey" />
        </fieldset>
    </div>
</section>
