{{--
    Catat booking form (BQ-128, FR-BOOKING walk-in). `prefill` may name slot, layanan, tanggal and the customer.
    The slots of the chosen day come from `slotsUrl`; a slot taken meanwhile keeps everything that was typed.
    Behaviour: ownerWalkInForm in resources/js/owner/ui.js.
--}}
@props(['slotsUrl', 'searchUrl' => null, 'idPrefix' => 'walkin', 'prefill' => [], 'backUrl' => null])

@php
    $isOld = old('_form') === $idPrefix;
    $formValue = fn ($key, $fallback = null) => $isOld ? old($key, $fallback) : $fallback;
    $methods = ['cash' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'manual' => 'Lainnya'];
    $config = [
        'searchUrl' => $searchUrl, 'today' => today()->toDateString(),
        'date' => $formValue('walkin_date', $prefill['tanggal'] ?? null), 'slots' => array_values(array_filter((array) $formValue('schedule_ids', $formValue('idschedule', $prefill['slot'] ?? null)))),
        'service' => $prefill['layanan'] ?? null, 'participants' => (int) $formValue('peserta', 1),
        'addOns' => $formValue('selected_addons', []), 'doneUrl' => $backUrl ?? route('owner.bookings'),
        'previewUrl' => route('owner.bookings.recurring.preview'), 'recurringUrl' => route('owner.bookings.recurring.store'),
    ];
    $days = collect(range(0, 2))->map(fn ($offset) => today()->addDays($offset))
        ->map(fn ($day, $offset) => ['value' => $day->toDateString(), 'label' => ['Hari ini', 'Besok'][$offset] ?? $day->locale('id')->translatedFormat('D j')]);
@endphp

<form method="POST" action="{{ route('owner.bookings.walkin') }}" x-data="ownerWalkInForm(@js($slotsUrl), @js($config))"
    x-on:submit="save($event)" x-on:input="changed($event)" x-on:change="changed($event)" data-focus-form {{ $attributes->class('grid grid-cols-[minmax(0,1fr)] gap-4') }}>
    @csrf
    <input type="hidden" name="_form" value="{{ $idPrefix }}">

    <div class="contents">
        <div x-show="conflict" x-cloak role="alert" class="grid gap-2 rounded-bq-panel bg-bq-accent-bg px-5 py-4">
            <p class="font-bold text-bq-ink" x-text="conflict?.title"></p>
            <p x-text="'Booking ini belum tersimpan dan isian Anda tidak hilang. ' + (conflict?.alternatives.length ? 'Jam terdekat yang masih kosong:' : (conflict?.several ? 'Pilih ulang jam yang berurutan.' : 'Pilih tanggal lain untuk melihat jam kosong.'))"></p>
            <div class="flex flex-wrap gap-2">
                <template x-for="alternative in conflict?.alternatives || []" :key="alternative.id">
                    <button type="button" class="bq-btn bq-btn-secondary bq-num" x-on:click="pick(alternative.id)" x-text="dotted(alternative.start)"></button>
                </template>
            </div>
        </div>
        <div x-show="errors.quota" x-cloak>
            <x-ui.error-block title="Kuota booking bulan ini habis" description="Booking yang ada tetap bisa diurus." />
        </div>
        <p x-show="errors.error" x-cloak x-text="errors.error?.[0]" class="text-bq-danger" role="alert"></p>
        <x-owner.field-error name="error" :form="$idPrefix" />

        <fieldset class="bq-panel min-w-0 overflow-clip">
            <legend class="sr-only">Layanan</legend>
            <x-ui.panel-head number="1" title="Layanan" description="Apa yang dipesan pelanggan" />
            <div class="p-4 sm:p-5">
            <div x-show="loading && !services.length" class="grid grid-cols-3 gap-2.5 sm:grid-cols-5" aria-hidden="true">
                @for ($i = 0; $i < 3; $i++)<span class="h-28 rounded-bq-control bg-bq-surface-2"></span>@endfor
            </div>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(7rem,1fr))] gap-2.5 sm:grid-cols-[repeat(auto-fill,minmax(9.5rem,1fr))]">
                <template x-for="item in shownServices" :key="item.id">
                    <label class="cursor-pointer overflow-hidden rounded-bq-control border-2 border-bq-border bg-bq-surface has-checked:border-bq-primary has-checked:bg-bq-primary-light has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-bq-primary">
                        <input type="radio" name="_layanan" :value="item.id" :checked="String(item.id) === String(service)" x-on:change="chooseService(item.id)" :disabled="saving" class="sr-only">
                        <img x-bind:src="item.picture" alt="" class="h-16 w-full bg-bq-primary-light object-cover object-[50%_32%]">
                        <span class="block px-2 py-2 text-center text-bq-small font-bold break-words text-bq-ink" x-text="item.name"></span>
                    </label>
                </template>
            </div>
            <button type="button" x-show="services.length > shownServices.length" x-cloak x-on:click="allServices = true" class="bq-link mt-2 min-h-11" x-text="'Lihat ' + (services.length - shownServices.length) + ' layanan lain'"></button>
            <p x-show="!loading && failed && !services.length" x-cloak role="alert" class="text-bq-danger">Layanan dan jam tidak dapat dimuat. <button type="button" x-on:click="load()" class="bq-link">Coba lagi</button></p>
            <p x-show="!loading && !failed && !services.length" x-cloak class="text-bq-text-muted">Belum ada layanan aktif. Tambah layanan dulu di menu Layanan.</p>
            </div>
        </fieldset>

        <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 lg:grid-cols-2">
            <section class="bq-panel min-w-0 overflow-clip">
                <x-ui.panel-head number="2" title="Waktu" description="Hanya jam yang benar-benar kosong bisa dipilih" />
                <div class="grid content-start gap-5 p-4 sm:p-5">
                <div>
                    <label for="{{ $idPrefix }}-date" class="bq-label">Tanggal</label>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($days as $day)
                            <button type="button" x-on:click="chooseDate(@js($day['value']))" x-bind:aria-pressed="(date === @js($day['value'])).toString()" x-bind:disabled="saving"
                                class="bq-btn bq-btn-secondary" x-bind:class="date === @js($day['value']) && 'bq-date-on'">{{ $day['label'] }}</button>
                        @endforeach
                        <span class="w-42"><x-ui.input type="date" id="{{ $idPrefix }}-date" name="walkin_date" x-model="date" x-on:change="chooseDate(date)" min="{{ $config['today'] }}" x-bind:disabled="saving" required aria-label="Tanggal lain" class="w-full" /></span>
                    </div>
                </div>
                <fieldset>
                    <legend class="bq-label">Jam</legend>
                    <p id="{{ $idPrefix }}-hours-hint" class="text-bq-small text-bq-text-muted">Pilih jam mulai, lalu jam berikutnya bila lebih dari satu sesi.</p>
                    <p x-show="!loading && refusals && hasFree" x-cloak class="text-bq-small text-bq-text-muted" x-text="'Yang dicoret tidak bisa dipilih: ' + refusals + '.'"></p>
                    <p x-show="loading" role="status" class="mt-2 text-bq-text-muted">Memuat jam…</p>
                    <p x-show="failed && services.length" x-cloak role="alert" class="mt-2 text-bq-danger">Jam tidak dapat dimuat. <button type="button" x-on:click="load()" class="bq-link">Coba lagi</button></p>
                    <p x-show="!loading && !failed && services.length && !serviceSlots.length" x-cloak class="mt-2 rounded-bq-control bg-bq-background px-4 py-3 text-bq-text-muted">Tidak ada jam buka untuk layanan ini di tanggal tersebut. Pilih tanggal lain, atau buka jamnya di Jam Buka & Harga.</p>
                    <p x-show="!loading && !failed && serviceSlots.length && !hasFree" x-cloak role="status" class="mt-2 rounded-bq-control bg-bq-background px-4 py-3 text-bq-ink"><b>Tidak ada jam yang bisa dipesan di tanggal ini.</b> <span class="text-bq-text-muted" x-text="'Alasannya: ' + refusals + '.'"></span></p>
                    <button type="button" x-show="!loading && !failed && services.length && !hasFree && nextDay" x-cloak x-on:click="chooseDate(nextDay.date)" class="bq-btn bq-btn-soft mt-2"><x-owner.icon name="calendar" class="size-4.5" /><span x-text="'Pilih ' + nextDay?.label"></span></button>
                    <div class="mt-2 grid grid-cols-[repeat(auto-fill,minmax(4.25rem,1fr))] gap-2" x-show="!loading">
                        <template x-for="slot in serviceSlots" :key="slot.id">
                            <label class="relative" x-bind:title="slot.reason">
                                <input type="checkbox" name="schedule_ids[]" :value="slot.id" aria-describedby="{{ $idPrefix }}-hours-hint" x-bind:aria-label="dotted(slot.start) + (slot.reason ? ', ' + slot.reason : '')" :checked="isPicked(slot)"
                                    :disabled="!slot.available || saving" x-on:change="toggle(slot)" class="peer sr-only">
                                <span class="bq-num grid min-h-11 cursor-pointer place-items-center rounded-bq-control bg-bq-surface font-bq-display text-bq-section font-bold text-bq-ink inset-ring inset-ring-bq-border-strong peer-checked:bq-selected peer-disabled:bg-bq-surface-2 peer-disabled:inset-ring-0 peer-disabled:cursor-not-allowed peer-disabled:font-medium peer-disabled:text-bq-text-muted peer-disabled:line-through peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-bq-primary"
                                    x-text="dotted(slot.start)"></span>
                            </label>
                        </template>
                    </div>
                    <p x-show="slotError" x-cloak x-text="slotError" class="mt-1 text-bq-danger" role="alert"></p>
                    <x-owner.field-error name="idschedule" :form="$idPrefix" :id="$idPrefix.'-slot-error'" />
                    <x-owner.field-error name="schedule_ids" :form="$idPrefix" />
                    <p x-show="picked?.staffMissing" x-cloak role="alert" class="mt-1 text-bq-danger">Tidak ada staf yang kosong di semua jam ini. Kurangi jam atau pilih jam lain.</p>
                </fieldset>
                <div class="grid gap-3">
                    <x-ui.checkbox label="Ulangi setiap minggu" x-model="repeat" x-bind:disabled="saving" />
                    <div x-show="repeat" x-cloak class="space-y-3">
                        <p class="text-bq-small text-bq-text-muted">Hari dan jam yang sama tiap minggu. Tiap pertemuan dibayar dan ditandai lunas sendiri-sendiri.</p>
                        <div class="flex flex-wrap items-end gap-3">
                            <div>
                                <label for="{{ $idPrefix }}-weeks" class="bq-label">Jumlah pertemuan</label>
                                <x-ui.input id="{{ $idPrefix }}-weeks" type="number" name="weeks" min="2" max="12" value="4" x-model="weeks"
                                    x-bind:disabled="!repeat" x-bind:aria-invalid="errors.weeks ? 'true' : null" required class="mt-1 max-w-24" />
                            </div>
                            <x-ui.button x-on:click="check()" x-bind:disabled="checking || saving || loading || !canPick" x-text="checking ? 'Memeriksa…' : 'Periksa jadwal'">Periksa jadwal</x-ui.button>
                        </div>
                        <p x-show="errors.weeks" x-text="errors.weeks?.[0]" class="text-bq-danger" role="alert"></p>
                        <p x-show="repeatError" x-text="repeatError" class="text-bq-danger" role="alert"></p>
                        <p x-ref="preview" role="status" aria-live="polite" class="text-bq-small" x-text="previewSummary"></p>
                        <ul x-show="preview" aria-label="Jadwal pertemuan" class="divide-y divide-bq-border rounded-bq-panel border border-bq-border">
                            <template x-for="meeting in preview?.meetings || []" :key="meeting.date">
                                <li class="flex items-start justify-between gap-3 px-3 py-2">
                                    <span class="min-w-0">
                                        <span class="block font-semibold" x-text="meeting.label"></span>
                                        <span class="bq-num block text-bq-small text-bq-text-muted" x-text="meeting.time"></span>
                                        <span x-show="meeting.reason" class="block text-bq-small text-bq-text-muted" x-text="meeting.reason"></span>
                                    </span>
                                    <x-ui.badge tone="success" x-show="meeting.status === 'ready'">Siap</x-ui.badge>
                                    <x-ui.badge tone="info" x-show="meeting.status === 'will_open'">Jam akan dibuka</x-ui.badge>
                                    <x-ui.badge tone="danger" x-show="meeting.status === 'conflict'">Bentrok</x-ui.badge>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>
                <div x-show="picked?.staff?.length" x-cloak>
                    <label for="{{ $idPrefix }}-staff" class="bq-label">Staf</label>
                    <x-ui.select id="{{ $idPrefix }}-staff" name="idstaff" x-bind:disabled="!picked?.staff?.length" class="mt-1 w-full">
                        <option value="">Siapa saja yang kosong</option>
                        <template x-for="person in picked?.staff || []" :key="person.id">
                            <option :value="person.id" x-text="person.name"></option>
                        </template>
                    </x-ui.select>
                    <p x-show="errors.idstaff" x-text="errors.idstaff?.[0]" class="mt-1 text-bq-danger" role="alert"></p>
                </div>
                <fieldset x-show="addOns.length" x-cloak>
                    <legend class="bq-label">Tambahan</legend>
                    <template x-for="item in addOns" :key="item.id">
                        <div class="flex items-center justify-between gap-3 py-1.5">
                            <span class="min-w-0"><span class="block font-bold break-words text-bq-ink" x-text="item.name"></span><span class="bq-num text-bq-small text-bq-text-muted" x-text="item.price_label"></span></span>
                            <span class="flex shrink-0 items-center gap-1">
                                <button type="button" x-on:click="step(item, -1)" x-bind:disabled="!quantities[item.id]" x-bind:aria-label="'Kurangi ' + item.name" class="bq-btn bq-btn-secondary bq-btn-icon">−</button>
                                <input type="number" min="0" max="9999" placeholder="0" x-model.number="quantities[item.id]" :aria-label="'Jumlah ' + item.name" class="bq-num h-11 w-12 rounded-bq-control border-0 bg-transparent p-0 text-center font-bold [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none">
                                <button type="button" x-on:click="step(item, 1)" x-bind:aria-label="'Tambah ' + item.name" class="bq-btn bq-btn-secondary bq-btn-icon">+</button>
                            </span>
                        </div>
                    </template>
                    <template x-for="(item, index) in selectedAddOns" :key="item.id">
                        <div>
                            <input type="hidden" :name="'selected_addons[' + index + '][id]'" :value="item.id">
                            <input type="hidden" :name="'selected_addons[' + index + '][quantity]'" :value="quantities[item.id]">
                        </div>
                    </template>
                    <template x-for="[field, messages] in Object.entries(errors).filter(([field]) => field.startsWith('selected_addons'))" :key="field">
                        <p x-text="messages[0]" class="text-bq-danger" role="alert"></p>
                    </template>
                </fieldset>
                </div>
            </section>

            <section class="bq-panel min-w-0 overflow-clip">
                <x-ui.panel-head number="3" title="Pelanggan dan bayar" description="Pelanggan lama cukup diketik namanya" />
                <div class="grid content-start gap-5 p-4 sm:p-5">
                <div class="grid gap-4 sm:grid-cols-2" x-on:click.outside="customers = []" x-on:keydown.escape="customers = []">
                    <div class="sm:col-span-2">
                        <label for="{{ $idPrefix }}-name" class="bq-label">Nama pelanggan</label>
                        <x-ui.input id="{{ $idPrefix }}-name" x-ref="name" name="namapelanggan" required maxlength="150"
                            :value="$formValue('namapelanggan', $prefill['namapelanggan'] ?? null)" autocomplete="off" placeholder="Ketik nama atau nomor, pelanggan lama muncul"
                            x-on:input.debounce.250ms="suggest($el)" x-on:input="known = null" x-bind:aria-invalid="errors.namapelanggan ? 'true' : null" class="mt-1 w-full" />
                        @if ($searchUrl)
                            <ul x-show="customers.length" x-cloak aria-label="Pelanggan lama" class="mt-2 rounded-bq-panel border border-bq-border p-1">
                                <template x-for="customer in customers" :key="[customer.name, customer.phone, customer.email].join('|')">
                                    <li><button type="button" x-on:click="prefill(customer)" class="w-full rounded-bq-control px-3 py-2 text-left hover:bg-bq-background">
                                        <span class="block font-bold text-bq-ink" x-text="customer.name"></span>
                                        <span class="bq-num block text-bq-small text-bq-text-muted" x-text="customer.phone"></span>
                                    </button></li>
                                </template>
                            </ul>
                            <p x-show="known" x-cloak role="status" class="mt-2 flex items-center gap-3 rounded-bq-control bg-bq-success-bg px-3.5 py-3 text-bq-ink"><x-owner.icon name="check" class="shrink-0 text-bq-success" /><span><b x-text="known?.name"></b>, pelanggan lama. Data terisi sendiri.</span></p>
                        @endif
                        <p x-show="errors.namapelanggan" x-text="errors.namapelanggan?.[0]" class="mt-1 text-bq-danger" role="alert"></p>
                        <x-owner.field-error name="namapelanggan" :form="$idPrefix" />
                    </div>
                    <div>
                        <label for="{{ $idPrefix }}-phone" class="bq-label">Nomor WhatsApp</label>
                        <x-ui.input id="{{ $idPrefix }}-phone" x-ref="phone" type="tel" inputmode="tel" name="nomorhp" required maxlength="20" placeholder="0812 3456 7890" :value="$formValue('nomorhp', $prefill['nomorhp'] ?? null)" x-bind:aria-invalid="errors.nomorhp ? 'true' : null" class="mt-1 w-full" />
                        <p x-show="errors.nomorhp" x-text="errors.nomorhp?.[0]" class="mt-1 text-bq-danger" role="alert"></p>
                        <x-owner.field-error name="nomorhp" :form="$idPrefix" />
                    </div>
                    <div>
                        <label for="{{ $idPrefix }}-email" class="bq-label">Email (opsional)</label>
                        <x-ui.input id="{{ $idPrefix }}-email" x-ref="email" type="email" name="email" maxlength="100" :value="$formValue('email', $prefill['email'] ?? null)" x-bind:aria-invalid="errors.email ? 'true' : null" class="mt-1 w-full" />
                        <p x-show="errors.email" x-text="errors.email?.[0]" class="mt-1 text-bq-danger" role="alert"></p>
                        <x-owner.field-error name="email" :form="$idPrefix" />
                    </div>
                </div>
                <div x-show="capacity > 1" x-cloak>
                    <label for="{{ $idPrefix }}-participants" class="bq-label block">Peserta</label>
                    <x-ui.input id="{{ $idPrefix }}-participants" type="number" name="peserta" min="1" x-model.number="participants"
                        x-bind:max="picked?.seats_left || 9999" x-bind:disabled="capacity <= 1" x-bind:aria-invalid="errors.peserta ? 'true' : null" required class="mt-1 w-full sm:w-32" />
                    <p x-show="picked" class="mt-1 text-bq-small text-bq-text-muted" x-text="'Sisa ' + picked?.seats_left + ' dari ' + capacity + ' kursi di jam ini.'"></p>
                    <p x-show="errors.peserta" x-text="errors.peserta?.[0]" class="mt-1 text-bq-danger" role="alert"></p>
                    <x-owner.field-error name="peserta" :form="$idPrefix" />
                </div>
                <fieldset x-show="!repeat" x-bind:disabled="repeat">
                    <legend class="bq-label mb-2">Cara bayar</legend>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ($methods as $value => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="metode" value="{{ $value }}" @checked($formValue('metode', 'cash') === $value) class="peer sr-only">
                                <span class="grid min-h-11 place-items-center rounded-bq-control border border-bq-border-strong bg-bq-surface font-bold text-bq-ink peer-checked:bq-selected peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-bq-primary">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-owner.field-error name="metode" :form="$idPrefix" />
                </fieldset>
                <div>
                    <label for="{{ $idPrefix }}-note" class="bq-label">Catatan (opsional)</label>
                    <x-ui.textarea id="{{ $idPrefix }}-note" name="catatan" rows="2" maxlength="500" placeholder="Misalnya: bawa properti sendiri" class="mt-1 w-full">{{ $formValue('catatan') }}</x-ui.textarea>
                    <p x-show="errors.catatan" x-text="errors.catatan?.[0]" class="mt-1 text-bq-danger" role="alert"></p>
                    <x-owner.field-error name="catatan" :form="$idPrefix" />
                </div>
                </div>
            </section>
        </div>
    </div>

    <div class="sticky bottom-0 z-10 flex items-center justify-between gap-3 rounded-bq-panel bg-bq-surface px-4 py-3.5 shadow-bq max-md:-mx-3 max-md:rounded-none max-md:pb-[calc(0.875rem+env(safe-area-inset-bottom))] sm:px-6">
        <p aria-live="polite">
            <span class="bq-num block font-bq-display text-bq-figure-medium font-bold text-bq-ink" x-text="picked ? rupiah(total) : 'Pilih jam'">Pilih jam</span>
            <span class="block text-bq-small text-bq-text-muted" x-text="picked ? summary : 'Harga mengikuti jam yang dipilih.'">Harga mengikuti jam yang dipilih.</span>
        </p>
        <div class="flex gap-2">
            @if ($backUrl)<x-ui.button :href="$backUrl" class="max-sm:hidden">Batal</x-ui.button>@endif
            <x-ui.button type="submit" variant="primary" x-ref="submit" x-bind:disabled="!canSave"><span x-text="saving ? 'Menyimpan…' : submitLabel">Catat booking</span></x-ui.button>
        </div>
    </div>
</form>
