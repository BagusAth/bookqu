{{-- Open many slots at once: the result is counted while the form is filled; nothing is saved until the button is pressed. --}}
@php
    $isOld = old('_form') === 'slot-bulk';
    $value = fn (string $key, mixed $default = '') => $isOld ? old($key) : $default;
    $chosen = (int) $value('idlayanan', $board['serviceId']);
    $maxDate = $tenant->slot_open_days_ahead !== null ? now('Asia/Jakarta')->addDays($tenant->slot_open_days_ahead)->toDateString() : null;
    // Starts with two weeks from the next open day, so an owner with opening hours only has to press the button.
    $firstOffset = collect(range(1, 7))->first(fn (int $offset): bool => ! empty($openingHours[now('Asia/Jakarta')->addDays($offset)->dayOfWeekIso] ?? []));
    $from = $firstOffset ? now('Asia/Jakarta')->addDays($firstOffset)->toDateString() : '';
    $until = $firstOffset ? now('Asia/Jakarta')->addDays($firstOffset + 13)->toDateString() : '';
    if ($maxDate !== null && $from > $maxDate) { [$from, $until] = ['', '']; }
    if ($maxDate !== null && $until > $maxDate) { $until = $maxDate; }
@endphp
<x-owner.inline-form id="slot-bulk" title="Buka slot sekaligus" description="Pilih rentangnya, lihat hasilnya, baru simpan." reopen-for="slot-bulk" :initially-open="request()->boolean('buat')">
    <form id="slot-bulk-form" class="grid gap-5" method="POST" action="{{ route('owner.schedule.bulk-store', ['tab' => 'slots']) }}" data-preview-url="{{ route('owner.schedule.bulk-preview') }}"
        x-data="scheduleBulkPreview(@js($openingHours))" x-on:focusin="start($el)" x-init="if ($el.offsetParent) start($el)" x-on:input="changed($el)" x-on:change="changed($el)" x-on:submit="if (!canSave($el)) $event.preventDefault()">
        @csrf
        <input type="hidden" name="_form" value="slot-bulk">
        <input type="hidden" name="jenisslot" value="rentang">
        <fieldset>
            <legend class="bq-label mb-2">Layanan</legend>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(8.5rem,1fr))] gap-2">
                @foreach ($daftarlayanan as $service)
                    <label class="bq-service-choice">
                        <input type="radio" name="idlayanan" value="{{ $service->id }}" class="sr-only" required @checked($service->id === $chosen) x-on:change="$refs.interval.value = {{ (int) $service->durasi }}">
                        <x-ui.service-image :src="$service->picture_url" class="h-16 w-full rounded-bq-small" />
                        <span class="block truncate px-1 text-bq-small font-semibold" title="{{ $service->namalayanan }}">{{ $service->namalayanan }}</span>
                    </label>
                @endforeach
            </div>
            <x-owner.field-error name="idlayanan" form="slot-bulk" />
        </fieldset>
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
            <x-ui.field class="max-sm:col-span-2" label="Dari tanggal" for="bulk-from" name="tanggalmulai" form="slot-bulk">
                <x-ui.input id="bulk-from" type="date" name="tanggalmulai" required :min="now('Asia/Jakarta')->toDateString()" :max="$maxDate" :value="$value('tanggalmulai', $from)" x-on:change="if (!$refs.until.value || $refs.until.value < $el.value) $refs.until.value = $el.value; useOpeningHours($el.form)" />
            </x-ui.field>
            <x-ui.field class="max-sm:col-span-2" label="Sampai tanggal" for="bulk-to" name="tanggalselesai" form="slot-bulk">
                <x-ui.input id="bulk-to" type="date" name="tanggalselesai" required :min="now('Asia/Jakarta')->toDateString()" :max="$maxDate" :value="$value('tanggalselesai', $until)" x-ref="until" />
            </x-ui.field>
            <x-ui.field label="Jam mulai" for="bulk-start" name="jammulai" form="slot-bulk"><x-ui.input id="bulk-start" name="jammulai" inputmode="numeric" maxlength="5" placeholder="08.00" pattern="([01]?[0-9]|2[0-3])[.:][0-5][0-9]" title="Contoh: 08.00" required :value="str_replace(':', '.', (string) $value('jammulai'))" /></x-ui.field>
            <x-ui.field label="Jam selesai" for="bulk-end" name="jamselesai" form="slot-bulk"><x-ui.input id="bulk-end" name="jamselesai" inputmode="numeric" maxlength="5" placeholder="17.00" pattern="([01]?[0-9]|2[0-3])[.:][0-5][0-9]|24[.:]00" title="Contoh: 17.00 atau 24.00" aria-describedby="bulk-end-hint" required :value="str_replace(':', '.', (string) $value('jamselesai'))" /></x-ui.field>
            <x-ui.field label="Jarak (menit)" for="bulk-interval" name="intervalslot" form="slot-bulk"><x-ui.input id="bulk-interval" type="number" name="intervalslot" x-ref="interval" min="5" max="480" step="5" required inputmode="numeric" :value="$value('intervalslot', $daftarlayanan->firstWhere('id', $chosen)?->durasi)" /></x-ui.field>
        </div>
        <p id="bulk-end-hint" class="bq-hint">Isi 24.00 untuk tengah malam. Tutup lewat tengah malam, misalnya 02.00, dihitung hari berikutnya.</p>
        <p x-show="openingWarning" x-cloak class="text-bq-warning" x-text="openingWarning" role="status"></p>
        <div x-show="openingChoices.length > 1" x-cloak class="flex flex-wrap items-center gap-2">
            <span>Hari itu punya istirahat. Isi satu rentang dulu:</span>
            <template x-for="interval in openingChoices" :key="interval.opens_at">
                <button type="button" class="bq-chip border border-bq-border-strong" x-bind:class="{ 'bq-chip-on': chosen === interval.opens_at }" x-bind:aria-pressed="chosen === interval.opens_at" x-on:click="applyOpeningHours($el.form, interval)" x-text="shownTime(interval.opens_at) + ' sampai ' + shownTime(interval.closes_at)"></button>
            </template>
        </div>
        <section class="grid gap-3 rounded-bq-panel bg-bq-primary-light p-4" aria-label="Pratinjau" aria-live="polite">
            <div class="flex flex-wrap items-baseline justify-between gap-x-4">
                <b class="text-bq-ink" x-text="preview ? (preview.to_create ? preview.to_create + ' slot baru akan dibuka' : 'Tidak ada slot baru') : (busy ? 'Menghitung…' : 'Pratinjau')">Pratinjau</b>
                <span class="text-bq-small text-bq-text-muted" x-text="preview ? (preview.already_exist ? preview.already_exist + ' sudah ada, tidak digandakan' : '') : 'Isi tanggal dan jam untuk melihat jumlah slot.'">Isi tanggal dan jam untuk melihat jumlah slot.</span>
            </div>
            <ul x-show="preview?.days?.length" x-cloak class="grid grid-cols-[repeat(auto-fill,minmax(4.5rem,1fr))] gap-2">
                <template x-for="day in preview?.days?.slice(0, 14) ?? []" :key="day.date">
                    <li class="rounded-bq-control py-2 text-center" x-bind:class="day.new && 'bg-bq-surface'"><b class="block font-bq-display text-bq-figure-small leading-tight" x-bind:class="day.new ? 'text-bq-ink' : 'font-normal text-bq-text-muted'" x-text="day.new"></b><span class="text-bq-small text-bq-text-muted" x-text="day.label"></span></li>
                </template>
                <li x-show="preview?.days?.length > 14" class="grid place-content-center text-bq-small text-bq-text-muted" x-text="'+' + (preview?.days?.length - 14) + ' hari'"></li>
            </ul>
        </section>
        <p class="text-bq-danger" role="alert" x-show="error" x-cloak x-text="error"></p>
        <div class="flex flex-wrap justify-end gap-2">
            <x-ui.button x-on:click="$dispatch('close-dialog', { id: 'slot-bulk' })">Batal</x-ui.button>
            <button disabled :disabled="!preview || !preview.to_create || busy" class="bq-btn bq-btn-primary" x-text="preview && preview.to_create ? 'Buka ' + preview.to_create + ' slot' : 'Buka slot'">Buka slot</button>
        </div>
    </form>
</x-owner.inline-form>
