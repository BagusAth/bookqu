@php
    $rescheduleForm = $errors->any() && is_string(old('_form')) ? old('_form') : '';
    $reopenReschedule = preg_match('/^reschedule-([1-9][0-9]*)$/', $rescheduleForm, $match)
        ? route('owner.bookings.panel', (int) $match[1])
        : null;
    $oldReschedule = $reopenReschedule ? \Illuminate\Support\Arr::only(old(), ['tanggal', 'schedule_id', 'alasan']) : [];
@endphp
<div x-data="{
    booking: null,
    date: '',
    minDate: @js(today()->toDateString()),
    slots: [],
    selected: '',
    reason: '',
    conflict: null,
    errors: {},
    failed: '',
    loading: false,
    saving: false,
    requestNumber: 0,
    moved: '',
    init() {
        // The page reloads after a move, so the message waits for the new page.
        const message = sessionStorage.getItem('bq-moved');
        sessionStorage.removeItem('bq-moved');
        if (message) this.$nextTick(() => this.$dispatch('toast', { type: 'success', message }));
    },
    refuse() {
        this.$nextTick(() => window.showRefusal(this.$root));
    },
    get selectedSlot() {
        return this.slots.find(slot => String(slot.id) === String(this.selected) && slot.is_available && !slot.is_current);
    },
    endpoint(template) {
        return template.replace('__ID__', encodeURIComponent(this.booking?.id ?? ''));
    },
    async restore(url, trigger = null) {
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            const payload = await response.json();
            const action = payload.actions.find(action => action.reschedule);
            // A booking that can no longer move opens its detail, which says why.
            if (action) this.start(action.reschedule, trigger, @js($oldReschedule));
            else $dispatch('open-booking-panel', { url, trigger });
        } catch {
            $dispatch('toast', { type: 'error', message: 'Detail booking tidak dapat dimuat.' });
        }
    },
    start(booking, trigger, old = {}) {
        this.booking = booking;
        this.date = old.tanggal || (booking.tanggalbooking >= this.minDate ? booking.tanggalbooking : this.minDate);
        this.reason = old.alasan || '';
        this.conflict = null;
        this.errors = {};
        this.saving = false;
        this.moved = '';
        $dispatch('open-dialog', { id: 'modal-owner-reschedule', trigger });
        this.load(old.schedule_id);
    },
    async load(preferred = null) {
        const sequence = ++this.requestNumber;
        this.slots = [];
        this.selected = '';
        this.failed = '';
        this.loading = false;
        if (!this.booking || !this.date) return;
        this.loading = true;
        try {
            const url = new URL(this.endpoint(@js(route('owner.bookings.available-slots', ['booking' => '__ID__']))));
            url.searchParams.set('tanggal', this.date);
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            const payload = await response.json();
            if (sequence !== this.requestNumber) return;
            if (!response.ok || !payload.success) {
                this.failed = payload.message || 'Slot tidak dapat dimuat.';
                return;
            }
            this.slots = payload.slots || [];
            this.selected = this.slots.find(slot => slot.is_available && String(slot.id) === String(preferred))?.id ?? '';
        } catch {
            if (sequence === this.requestNumber) this.failed = 'Slot tidak dapat dimuat. Coba lagi.';
        } finally {
            if (sequence === this.requestNumber) this.loading = false;
        }
    },
    async submit(form) {
        if (this.saving) return;
        const attempted = this.selectedSlot;
        this.saving = true;
        this.conflict = null;
        this.errors = {};
        try {
            const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
            if (response.status === 419 || response.status === 401) return;
            if (response.status >= 500) throw new Error();
            const data = await response.json();
            if (data.code === 'SLOT_TAKEN') {
                await this.load();
                const minutes = time => Number(time.slice(0, 2)) * 60 + Number(time.slice(3, 5));
                const start = minutes(attempted.jam_mulai);
                const alternatives = this.slots.filter(slot => slot.is_available && !slot.is_current && slot.id !== attempted.id)
                    .sort((a, b) => Math.abs(minutes(a.jam_mulai) - start) - Math.abs(minutes(b.jam_mulai) - start)).slice(0, 2);
                this.conflict = { start: attempted.jam_mulai, alternatives };
                this.refuse();
                return;
            }
            if (!response.ok || !data.success) {
                this.errors = data.errors || { error: [data.message || 'Jadwal tidak dapat disimpan.'] };
                this.refuse();
                return;
            }
            this.moved = data.message;
            $dispatch('close-dialog', { id: 'modal-owner-reschedule' });
        } catch {
            $dispatch('toast', { type: 'error', message: 'Status penyimpanan belum dapat diperiksa. Isian Anda masih ada.', action: () => this.$refs.rescheduleSubmit.focus() });
        } finally {
            this.saving = false;
        }
    },
    shortDate(value) {
        return new Date(value + 'T00:00:00').toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short' });
    },
    formatDifference(value) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency', currency: 'IDR', maximumFractionDigits: 0, signDisplay: 'exceptZero'
        }).format(value);
    }
}"
    @open-owner-reschedule.window="$event.detail.panel ? restore($event.detail.panel, $event.detail.trigger) : start($event.detail.booking, $event.detail.trigger)"
    @dialog-closed="if ($event.detail.id !== 'modal-owner-reschedule') return;
        requestNumber++;
        if (moved && document.querySelector('[data-refresh-after-move]')) { sessionStorage.setItem('bq-moved', moved); window.location.reload(); return; }
        if (moved) $dispatch('toast', { type: 'success', message: moved });
        $dispatch('open-booking-panel', { url: endpoint(@js(route('owner.bookings.panel', ['booking' => '__ID__']))) })"
    @if ($reopenReschedule) x-init="restore(@js($reopenReschedule))" @endif
>
    <x-owner.dock id="modal-owner-reschedule" title="Pindah jadwal">
        <form method="POST" class="space-y-4" @submit.prevent="submit($el)"
            :action="endpoint(@js(route('owner.bookings.reschedule', ['booking' => '__ID__'])))">
            @csrf
            <input type="hidden" name="_form" :value="'reschedule-' + booking?.id">
            <div x-show="conflict" x-cloak>
                <x-ui.error-block>
                    <x-slot:title><span x-text="conflict ? 'Jam ' + conflict.start.replace(':', '.') + ' baru saja terisi booking lain' : ''"></span></x-slot:title>
                    <p class="mt-1">Jadwal belum berubah dan isian Anda tidak hilang.</p>
                    <p x-show="conflict?.alternatives.length" class="mt-1">Pilih jam lain yang masih kosong:</p>
                    <x-slot:action>
                        <template x-for="alternative in conflict?.alternatives || []" :key="alternative.id">
                            <x-ui.button size="sm" x-on:click="selected = alternative.id; conflict = null" x-text="alternative.jam_mulai.replace(':', '.')" />
                        </template>
                    </x-slot:action>
                </x-ui.error-block>
            </div>
            <template x-for="[field, messages] in Object.entries(errors)" :key="field">
                <p x-text="messages[0]" class="text-bq-danger" role="alert"></p>
            </template>
            <div class="rounded-bq-panel bg-bq-primary-light p-4">
                <p class="text-bq-form font-bold break-words text-bq-ink" x-text="booking?.namapelanggan"></p>
                <p class="text-bq-small text-bq-text-muted" x-text="[booking?.layanan?.namalayanan, booking?.booking_code].filter(Boolean).join(' · ')"></p>
                <p x-show="booking?.session_count > 1" x-cloak class="mt-1" x-text="'Semua ' + booking?.session_count + ' jam pindah bersama. Pilih jam mulai yang baru.'"></p>
            <div class="mt-3 grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-1.5">
                <div class="rounded-bq-control bg-bq-surface px-3 py-2.5"><p class="text-bq-small text-bq-text-muted">Sekarang</p><p class="bq-num font-bold text-bq-ink" x-text="booking ? shortDate(booking.tanggalbooking) + ', ' + booking.jam.slice(0, 5).replace(':', '.') : ''"></p></div>
                <x-owner.icon name="chevron-right" class="size-5 text-bq-text-muted" />
                <div class="rounded-bq-control px-3 py-2.5" x-bind:class="selectedSlot ? 'bg-bq-primary text-bq-on-primary [&_p]:text-bq-on-primary' : 'border-2 border-dashed border-bq-selected-border py-2'" aria-live="polite"><p class="text-bq-small text-bq-text-muted">Menjadi</p><p class="bq-num font-bold text-bq-ink" x-text="selectedSlot ? shortDate(date) + ', ' + selectedSlot.jam_mulai.slice(0, 5).replace(':', '.') : 'Pilih jam'"></p></div>
            </div>
            </div>
            <x-owner.field-error name="error" x-cloak x-show="{{ \Illuminate\Support\Js::from($rescheduleForm) }} === 'reschedule-' + booking?.id" />
            <div>
                <label for="reschedule-date" class="bq-label">Tanggal baru</label>
                <input id="reschedule-date" type="date" name="tanggal" x-model="date" :min="minDate" @change="conflict = null; load()" :disabled="saving" required x-bind:aria-invalid="errors.tanggal ? 'true' : null"
                    class="bq-input mt-1 block w-full">
                <x-owner.field-error name="tanggal" x-cloak x-show="{{ \Illuminate\Support\Js::from($rescheduleForm) }} === 'reschedule-' + booking?.id" />
            </div>
            <fieldset class="space-y-2">
                <legend class="bq-label">Slot baru</legend>
                <p x-show="loading" class="text-bq-text-muted" role="status">Memuat slot…</p>
                <p x-show="failed" x-text="failed" class="text-bq-danger" role="alert"></p>
                <p x-show="!loading && !failed && slots.length === 0" class="text-bq-text-muted">Belum ada slot pada tanggal ini. Pilih tanggal lain.</p>
                <p x-show="!loading && slots.length > 0 && !slots.some(slot => slot.is_available && !slot.is_current)" class="text-bq-text-muted">Tidak ada jam lain yang kosong pada tanggal ini. Pilih tanggal lain.</p>
                <p x-show="slots.some(slot => !slot.is_available)" class="text-bq-small text-bq-text-muted">Yang dicoret tidak bisa dipilih. Alasannya tertulis di bawah jamnya.</p>
                <div class="grid grid-cols-3 gap-2">
                    <template x-for="slot in slots" :key="slot.id">
                        <label class="relative cursor-pointer has-[:disabled]:cursor-not-allowed">
                            <input type="radio" name="schedule_id" x-model="selected" :value="slot.id" x-bind:disabled="!slot.is_available || slot.is_current || saving" class="peer sr-only">
                            <span class="block rounded-bq-control bg-bq-surface px-2 py-2 text-center inset-ring inset-ring-bq-border-strong peer-disabled:bg-bq-surface-2 peer-disabled:inset-ring-0 peer-checked:bq-selected peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-bq-primary peer-disabled:text-bq-text-muted" :title="slot.formatted_time">
                                <span class="block font-bq-display text-bq-clock font-bold" :class="{ 'line-through': !slot.is_available }" x-text="slot.jam_mulai.slice(0, 5).replace(':', '.')"></span>
                                <span class="block text-xs" x-text="slot.is_current ? 'Saat ini' : (slot.is_available ? slot.formatted_price : slot.reason)"></span>
                            </span>
                        </label>
                    </template>
                </div>
                <x-owner.field-error name="schedule_id" x-cloak x-show="{{ \Illuminate\Support\Js::from($rescheduleForm) }} === 'reschedule-' + booking?.id" />
            </fieldset>
            <p x-show="selectedSlot?.price_difference != null" class="rounded-bq-control px-3.5 py-3 font-medium" aria-live="polite"
                x-bind:class="selectedSlot?.price_difference ? 'bg-bq-warning-bg text-bq-warning-copy' : 'bg-bq-success-bg text-bq-success'"
                x-text="selectedSlot ? (selectedSlot.price_difference ? 'Selisih harga slot pilihan ' + formatDifference(selectedSlot.price_difference) + '.' : 'Harga tetap. Tidak ada selisih yang perlu dibayar.') : ''"></p>
            <div>
                <label for="reschedule-reason" class="bq-label">Alasan pindah jadwal (opsional)</label>
                <input id="reschedule-reason" name="alasan" x-model="reason" type="text" placeholder="Contoh: Permintaan pelanggan"
                    class="bq-input mt-1 block w-full">
                <x-owner.field-error name="alasan" x-cloak x-show="{{ \Illuminate\Support\Js::from($rescheduleForm) }} === 'reschedule-' + booking?.id" />
            </div>
            <div class="grid grid-cols-[auto_minmax(0,1fr)] gap-2 border-t border-bq-border pt-4">
                <button type="button" @click="hide()" class="bq-btn bq-btn-secondary">Batal</button>
                <button type="submit" x-ref="rescheduleSubmit" :disabled="saving || !selectedSlot" class="bq-btn bq-btn-primary"
                    x-text="saving ? 'Menyimpan…' : 'Simpan jadwal baru'">Simpan jadwal baru</button>
            </div>
        </form>
    </x-owner.dock>
</div>
