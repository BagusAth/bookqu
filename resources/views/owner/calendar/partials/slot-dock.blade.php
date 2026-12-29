{{-- One slot beside the calendar: record a booking, close or open it, set its own price. Beranda opens it for the people of a shared session. --}}
<x-owner.dock id="calendar-slot" :title="$slotDockTitle ?? 'Kelola slot'" behaviour="ownerCalendarSlot('calendar-slot')" x-on:open-calendar-slot.window="openSlot($event)">
    <p x-show="slotErrors.slot" x-text="slotErrors.slot?.[0]" class="text-bq-danger" role="alert"></p>
    <template x-for="selected in slot ? [slot] : []" :key="selected.id">
        <div class="grid gap-5">
            <div class="overflow-hidden rounded-bq-panel bg-bq-background">
                <img x-bind:src="selected.picture" alt="" class="h-30 w-full object-cover object-[50%_32%]">
                <div class="p-4">
                    <h3 class="text-bq-section text-bq-ink" x-text="selected.service"></h3>
                    <p><span class="bq-num font-bq-display text-bq-figure-small font-bold text-bq-ink" x-text="selected.time.replaceAll(':', '.')"></span> <span class="text-bq-text-muted" x-text="selected.dateLabel"></span></p>
                    <p class="text-bq-text-muted"><span x-text="{ Tersedia: 'Kosong', Terisi: 'Terisi', Ditutup: 'Ditutup', Terlewat: 'Sudah lewat' }[selected.state] || selected.state + (selected.reason ? ': ' + selected.reason.toLowerCase() : '')"></span><span x-show="selected.price" x-text="', ' + selected.price"></span><span x-show="selected.capacity" x-text="', ' + selected.capacity + ' peserta'"></span></p>
                </div>
            </div>
            <ul x-show="selected.bookings.length" class="grid gap-2">
                <template x-for="booking in selected.bookings" :key="booking.url">
                    <li><button type="button" class="flex min-h-13 w-full items-center justify-between gap-3 rounded-bq-control bg-bq-background px-4 py-2 text-left hover:bg-bq-primary-light" x-on:click="$dispatch('open-booking-panel', { url: booking.url })">
                        <span class="min-w-0 font-bold break-words text-bq-ink" x-text="booking.customer"></span><span class="shrink-0 text-bq-small" x-text="booking.statusLabel"></span>
                    </button></li>
                </template>
            </ul>
            <template x-if="selected.walkIn">
                <a x-bind:href="selected.walkInUrl" class="bq-btn bq-btn-primary"><x-owner.icon name="plus" class="size-4.5" />Catat booking</a>
            </template>
            <template x-if="selected.others?.length">
                <section class="grid gap-2">
                    <h4 class="font-bold text-bq-ink" x-text="selected.othersLabel || 'Layanan lain di ruangan ini'"></h4>
                    <template x-for="other in selected.others" :key="other.url">
                        <a x-bind:href="other.url" class="flex min-h-13 items-center gap-3 rounded-bq-control bg-bq-background px-3 py-2 hover:bg-bq-primary-light">
                            <img x-bind:src="other.picture" alt="" class="size-9 shrink-0 rounded-bq-small object-cover">
                            <span class="min-w-0 flex-1"><span class="block font-bold break-words text-bq-ink" x-text="other.service"></span><span class="bq-num block text-bq-small text-bq-text-muted" x-text="other.time.replaceAll(':', '.')"></span></span>
                            <span class="shrink-0 font-semibold text-bq-primary">Catat</span>
                        </a>
                    </template>
                </section>
            </template>
            <template x-if="selected.edit">
                <form method="POST" :action="selected.updateUrl" @submit.prevent="saveSlot($el, $event.submitter)" class="grid gap-2 border-t border-bq-border pt-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="_form" :value="'calendar-price-' + selected.id">
                    <label for="calendar-slot-price" class="bq-label">Harga khusus slot ini (Rp)</label>
                    <div class="flex gap-2">
                        <input id="calendar-slot-price" name="harga_override" type="number" inputmode="numeric" min="0" max="9999999999" step="1" :value="selected.override" placeholder="Ikuti aturan harga" class="bq-input min-w-0 flex-1">
                        <button name="operation" value="price" :disabled="busy" class="bq-btn bq-btn-secondary">Simpan harga</button>
                    </div>
                    <p class="text-bq-small text-bq-text-muted">Kosongkan untuk mengikuti aturan harga.</p>
                    <p x-show="slotErrors.harga_override" x-text="slotErrors.harga_override?.[0]" class="text-bq-danger" role="alert"></p>
                </form>
            </template>
            <template x-if="selected.edit">
                <form method="POST" :action="selected.updateUrl" @submit.prevent="saveSlot($el, $event.submitter)" class="grid gap-2 border-t border-bq-border pt-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="_form" :value="'calendar-state-' + selected.id">
                    <p class="text-bq-text-muted" x-text="selected.closed ? 'Slot ini ditutup. Pelanggan tidak bisa memilihnya.' : 'Slot yang ditutup tidak bisa dipilih pelanggan.'"></p>
                    <button name="operation" :disabled="busy" :value="selected.closed ? 'open' : 'close'" class="bq-btn bq-btn-secondary" x-text="selected.closed ? 'Buka lagi' : 'Tutup slot ini'"></button>
                    <p x-show="slotErrors.operation" x-text="slotErrors.operation?.[0]" class="text-bq-danger" role="alert"></p>
                </form>
            </template>
        </div>
    </template>
</x-owner.dock>
