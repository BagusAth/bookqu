{{-- Open many slots at once: the result is counted while the form is filled; nothing is saved until the button is pressed. --}}
@php
    $isOld = old('_form') === 'slot-bulk';
    $value = fn (string $key, mixed $default = '') => $isOld ? old($key) : $default;
    $picked = (int) $value('idlayanan', $chosen?->id ?? collect($matrix['rows'] ?? [])->value('id') ?? 0);
    $maxDate = $tenant->slot_open_days_ahead !== null ? now('Asia/Jakarta')->addDays($tenant->slot_open_days_ahead)->toDateString() : null;
    // Starts with two weeks from the next open day, so an owner with opening hours only has to press the button.
    $firstOffset = collect(range(1, 7))->first(fn (int $offset): bool => ! empty($openingHours[now('Asia/Jakarta')->addDays($offset)->dayOfWeekIso] ?? []));
    $from = $firstOffset ? now('Asia/Jakarta')->addDays($firstOffset)->toDateString() : '';
    $until = $firstOffset ? now('Asia/Jakarta')->addDays($firstOffset + 13)->toDateString() : '';
    if ($maxDate !== null && $from > $maxDate) { [$from, $until] = ['', '']; }
    if ($maxDate !== null && $until > $maxDate) { $until = $maxDate; }
@endphp
<x-owner.inline-form id="slot-bulk" icon="clock" title="Buka slot sekaligus" description="Pilih rentangnya, lihat hasilnya, baru simpan." reopen-for="slot-bulk" :initially-open="request()->boolean('buat')">
    <form id="slot-bulk-form" class="grid gap-5" method="POST" action="{{ route('owner.schedule.bulk-store', ['tab' => 'slots']) }}" data-preview-url="{{ route('owner.schedule.bulk-preview') }}"
        x-data="scheduleBulkPreview(@js($openingHours))" x-on:open-dialog.window="prefill($el, $event.detail)" x-on:focusin="start($el)" x-init="if ($el.offsetParent) start($el)" x-on:input="changed($el)" x-on:change="changed($el, true)" x-on:submit="if (!canSave($el)) $event.preventDefault()">
        @csrf
        <input type="hidden" name="_form" value="slot-bulk">
        <input type="hidden" name="jenisslot" value="rentang">
        <fieldset>
            <legend class="mb-2.5 flex items-center gap-2.5 font-bold text-bq-ink"><span aria-hidden="true" class="grid size-6.5 shrink-0 place-items-center rounded-bq-tiny bg-bq-ink font-bq-display text-bq-form font-bold text-white">1</span>Layanan apa?</legend>
            <div class="-m-1 grid max-h-72 grid-cols-[repeat(auto-fill,minmax(8.5rem,1fr))] gap-2 overflow-y-auto p-1">
                @foreach ($daftarlayanan as $service)
                    <label class="bq-service-choice">
                        <input type="radio" name="idlayanan" value="{{ $service->id }}" class="sr-only" required @checked($service->id === $picked) x-on:change="$refs.interval.value = {{ (int) $service->durasi }}">
                        <x-ui.service-image :src="$service->picture_url" class="h-16 w-full rounded-bq-small" />
                        <span class="block truncate px-1 text-bq-small font-semibold" title="{{ $service->namalayanan }}">{{ $service->namalayanan }}</span>
                    </label>
                @endforeach
            </div>
            <x-owner.field-error name="idlayanan" form="slot-bulk" />
        </fieldset>
        <fieldset class="grid gap-3">
            <legend class="mb-2.5 flex items-center gap-2.5 font-bold text-bq-ink"><span aria-hidden="true" class="grid size-6.5 shrink-0 place-items-center rounded-bq-tiny bg-bq-ink font-bq-display text-bq-form font-bold text-white">2</span>Tanggal dan jam berapa?</legend>
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                <x-ui.field class="max-sm:col-span-2" label="Dari tanggal" for="bulk-from" name="tanggalmulai" form="slot-bulk">
                    <x-ui.input id="bulk-from" x-bind:aria-invalid="problems.tanggalmulai ? 'true' : null" type="date" name="tanggalmulai" required :min="now('Asia/Jakarta')->toDateString()" :max="$maxDate" :value="$value('tanggalmulai', $from)" x-on:change="if (!$refs.until.value || $refs.until.value < $el.value) $refs.until.value = $el.value; useOpeningHours($el.form)" /><p x-show="problems.tanggalmulai" x-cloak x-text="problems.tanggalmulai" data-field-error role="status" class="text-bq-body text-bq-danger"></p></x-ui.field>
                <x-ui.field class="max-sm:col-span-2" label="Sampai tanggal" for="bulk-to" name="tanggalselesai" form="slot-bulk">
                    <x-ui.input id="bulk-to" x-bind:aria-invalid="problems.tanggalselesai ? 'true' : null" type="date" name="tanggalselesai" required :min="now('Asia/Jakarta')->toDateString()" :max="$maxDate" :value="$value('tanggalselesai', $until)" x-ref="until" /><p x-show="problems.tanggalselesai" x-cloak x-text="problems.tanggalselesai" data-field-error role="status" class="text-bq-body text-bq-danger"></p></x-ui.field>
                <x-ui.field label="Jam mulai" for="bulk-start" name="jammulai" form="slot-bulk"><x-ui.input id="bulk-start" x-bind:aria-invalid="problems.jammulai ? 'true' : null" name="jammulai" inputmode="numeric" maxlength="5" placeholder="08.00" pattern="([01]?[0-9]|2[0-3])[.:][0-5][0-9]" title="Contoh: 08.00" required :value="str_replace(':', '.', (string) $value('jammulai'))" /><p x-show="problems.jammulai" x-cloak x-text="problems.jammulai" data-field-error role="status" class="text-bq-body text-bq-danger"></p></x-ui.field>
                <x-ui.field label="Jam selesai" for="bulk-end" name="jamselesai" form="slot-bulk"><x-ui.input id="bulk-end" x-bind:aria-invalid="problems.jamselesai ? 'true' : null" name="jamselesai" inputmode="numeric" maxlength="5" placeholder="17.00" pattern="([01]?[0-9]|2[0-3])[.:][0-5][0-9]|24[.:]00" title="Contoh: 17.00 atau 24.00" aria-describedby="bulk-end-hint" required :value="str_replace(':', '.', (string) $value('jamselesai'))" /><p x-show="problems.jamselesai" x-cloak x-text="problems.jamselesai" data-field-error role="status" class="text-bq-body text-bq-danger"></p></x-ui.field>
                <x-ui.field label="Jarak (menit)" for="bulk-interval" name="intervalslot" form="slot-bulk"><x-ui.input id="bulk-interval" x-bind:aria-invalid="problems.intervalslot ? 'true' : null" type="number" name="intervalslot" x-ref="interval" min="5" max="480" step="5" required inputmode="numeric" :value="$value('intervalslot', $daftarlayanan->firstWhere('id', $picked)?->durasi)" /><p x-show="problems.intervalslot" x-cloak x-text="problems.intervalslot" data-field-error role="status" class="text-bq-body text-bq-danger"></p></x-ui.field>
            </div>
            <p id="bulk-end-hint" class="bq-hint">Isi 24.00 untuk tengah malam. Tutup lewat tengah malam, misalnya 02.00, dihitung hari berikutnya.</p>
            <p x-show="openingWarning" x-cloak class="rounded-bq-control bg-bq-warning-bg px-4 py-3 text-bq-warning" x-text="openingWarning" role="status"></p>
            <div x-show="openingChoices.length > 1" x-cloak class="flex flex-wrap items-center gap-2">
                <span>Hari itu punya istirahat. Isi satu rentang dulu:</span>
                <template x-for="interval in openingChoices" :key="interval.opens_at">
                    <button type="button" class="bq-chip border border-bq-border-strong" x-bind:class="{ 'bq-chip-on': chosen === interval.opens_at }" x-bind:aria-pressed="chosen === interval.opens_at" x-on:click="applyOpeningHours($el.form, interval)" x-text="shownTime(interval.opens_at) + ' sampai ' + shownTime(interval.closes_at)"></button>
                </template>
            </div>
        </fieldset>
        <section aria-labelledby="bulk-result-title">
            <h3 id="bulk-result-title" class="mb-2.5 flex items-center gap-2.5 text-bq-body font-bold text-bq-ink"><span aria-hidden="true" class="grid size-6.5 shrink-0 place-items-center rounded-bq-tiny bg-bq-ink font-bq-display text-bq-form font-bold text-white">3</span>Hasilnya</h3>
            <div class="grid gap-4 rounded-bq-panel bg-bq-background p-4 sm:p-5">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
                    <b class="font-bq-display text-bq-figure text-bq-ink tabular-nums" aria-hidden="true" x-text="preview ? preview.to_create : '–'">–</b>
                    <p class="min-w-0 flex-1 basis-44" aria-live="polite">
                        <b class="block text-bq-ink" x-text="headline">Pratinjau</b>
                        <span class="block text-bq-small text-bq-text-muted" x-text="note">Isi tanggal dan jam untuk melihat jumlah slot.</span>
                    </p>
                    <div class="flex flex-wrap gap-2 max-sm:w-full max-sm:*:flex-1">
                        <x-ui.button x-on:click="$dispatch('close-dialog', { id: 'slot-bulk' })">Batal</x-ui.button>
                        <button disabled :disabled="!preview || !preview.to_create || busy" class="bq-btn bq-btn-primary" x-text="preview && preview.to_create ? 'Buka ' + preview.to_create + ' slot' : 'Buka slot'">Buka slot</button>
                    </div>
                </div>
                <ul x-show="preview?.days?.length" x-cloak class="grid grid-cols-[repeat(auto-fill,minmax(4.5rem,1fr))] gap-2" aria-label="Slot baru tiap hari">
                    <template x-for="day in preview?.days?.slice(0, 14) ?? []" :key="day.date">
                        <li class="rounded-bq-control py-2 text-center outline -outline-offset-1" x-bind:class="day.new ? 'bg-bq-surface outline-bq-border-strong' : 'outline-transparent'"><b class="block font-bq-display text-bq-figure-small leading-tight" x-bind:class="day.new ? 'text-bq-ink' : 'font-normal text-bq-text-muted'" x-text="day.new"></b><span class="text-bq-small text-bq-text-muted" x-text="day.label"></span></li>
                    </template>
                    <li x-show="preview?.days?.length > 14" class="grid place-content-center text-bq-small text-bq-text-muted" x-text="'+' + (preview?.days?.length - 14) + ' hari'"></li>
                </ul>
                <p class="text-bq-danger" role="alert" x-show="error" x-cloak x-text="error"></p>
            </div>
        </section>
    </form>
</x-owner.inline-form>
