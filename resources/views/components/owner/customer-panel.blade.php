{{--
    The one customer detail (BQ-129, owner-portal.md §8.5, rule 3). Rendered once by the owner
    layout, in the dock beside the page, and opened with $dispatch('open-customer-panel', { url: '<json url>', trigger: $el }).
    The JSON endpoint `owner.customers.panel` (BQ-137, Actions/Customer/GetCustomerPanel) answers,
    for a customer of the current business:
    {
      identifier, name, phone, whatsapp_url, email, email_url, note, note_url,
      stats: [{ label, value }],                       // spending omitted for Kasir (AC-PLG-03)
      bookings: [{ code, service, picture, date, time, status: { label, tone }, panel_url, href }],
      payments: [{ order_id, date, amount, status: { label, tone } }],   // empty for Kasir
      walkin: { namapelanggan, nomorhp, email }        // AC-PLG-04 prefill
    }
    A booking row opens the booking panel (or the filtered Booking list until that panel exists).
    Values are rendered as text only.
--}}
@props([
    'canWalkIn' => false,
])

@php
    $panelConfig = ['hash' => 'pelanggan', 'url' => route('owner.customers.panel', ['identifier' => '__ID__'])];
@endphp

<x-owner.dock
    id="owner-customer-panel"
    title="Detail pelanggan"
    :behaviour="'ownerPanel(\'owner-customer-panel\', '.\Illuminate\Support\Js::from($panelConfig).')'"
    x-on:open-customer-panel.window="load($event)"
    x-on:customer-note-dirty="noteDirty = $event.detail"
    x-on:beforeunload.window="if (open && noteDirty) { $event.preventDefault(); $event.returnValue = true; }"
>
    <x-slot:heading>
        <span x-text="data ? data.name : 'Detail pelanggan'">Detail pelanggan</span>
    </x-slot:heading>

    <div x-show="loading" class="space-y-6 py-2" role="status"><span class="sr-only">Memuat data pelanggan…</span><x-ui.skeleton :lines="3" /><x-ui.skeleton :lines="4" /></div>
    <div x-show="failed" x-cloak class="grid justify-items-start gap-3 rounded-bq-control bg-bq-danger-bg px-4 py-3 text-bq-danger" role="alert">
        <p>Data pelanggan tidak dapat dimuat. Periksa internet Anda.</p>
        <button type="button" x-on:click="retry()" class="bq-btn bq-btn-secondary bq-btn-sm">Coba lagi</button>
    </div>
    <form id="discard-customer-note" @submit.prevent="discardNote()" hidden></form>

    <template x-if="data">
        <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
            <section aria-label="Kontak" class="relative isolate flex items-center gap-3 overflow-clip rounded-bq-panel bg-bq-primary-light p-4">
                <span aria-hidden="true" class="absolute -top-14 -right-12 -z-10 size-32 rounded-full bg-bq-primary-border"></span>
                <span aria-hidden="true" class="grid size-14 shrink-0 place-items-center rounded-bq-panel bg-bq-surface font-bq-display text-xl font-bold text-bq-primary" x-text="initials(data.name)"></span>
                <div class="min-w-0 flex-1">
                    <p x-show="data.phone" class="bq-num font-semibold text-bq-ink" x-text="data.phone"></p>
                    <p x-show="data.email" class="truncate text-bq-small text-bq-text-muted" x-text="data.email" x-bind:title="data.email"></p>
                </div>
                <a x-show="data.whatsapp_url" x-bind:href="data.whatsapp_url" target="_blank" rel="noopener" aria-label="WhatsApp" title="WhatsApp" class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-success-bg text-bq-success hover:bg-bq-success-border"><x-owner.icon name="whatsapp" /></a>
            </section>

            <dl x-show="data.stats && data.stats.length" class="grid grid-cols-3 gap-2 *:min-w-0">
                <template x-for="(stat, index) in data.stats" x-bind:key="index">
                    <div class="flex flex-col-reverse justify-end rounded-bq-control px-3.5 py-2.5" x-bind:class="String(stat.value).startsWith('Rp') ? '-order-1 col-span-full bg-bq-success-bg py-3.5' : 'bg-bq-background'">
                        <dt class="text-bq-small text-bq-text-muted" x-text="stat.label"></dt>
                        <dd class="bq-num font-bq-display font-bold text-bq-ink" x-bind:class="String(stat.value).startsWith('Rp') ? 'text-bq-title leading-8' : 'text-bq-figure-medium'" x-text="stat.value"></dd>
                    </div>
                </template>
            </dl>

            <section x-show="data.visits && data.visits.some(visit => visit.count > 0)" aria-labelledby="customer-panel-visits" class="rounded-bq-panel p-4 ring-1 ring-bq-border">
                <h3 id="customer-panel-visits" class="font-bold text-bq-ink">Riwayat kedatangan</h3>
                <ol class="mt-2 grid grid-cols-6 gap-1.5 text-center text-bq-small">
                    <template x-for="visit in data.visits || []" x-bind:key="visit.month">
                        <li><span class="bq-num grid h-9 place-items-center rounded-bq-small font-bold" x-bind:class="visit.count > 2 ? 'bg-bq-heat-2 text-bq-ink' : (visit.count ? 'bg-bq-data-bg text-bq-data-text' : 'bg-bq-surface-2 text-transparent')" x-bind:title="visit.count + ' kali datang'" x-text="visit.count"></span><span class="mt-1 block text-bq-text-muted" x-text="visit.month"></span></li>
                    </template>
                </ol>
            </section>

            <section aria-labelledby="customer-panel-note" class="rounded-bq-panel p-4 ring-1 ring-bq-border" x-data="ownerCustomerNote(data)"
                x-effect="$dispatch('customer-note-dirty', text !== (data.note || ''))">
                <h3 id="customer-panel-note" class="font-bold text-bq-ink">Catatan internal</h3>
                <p class="text-bq-small text-bq-text-muted">Hanya terlihat oleh tim Anda.</p>
                <form x-on:submit.prevent="save()" class="mt-2 grid gap-2">
                    <label for="customer-panel-note-text" class="sr-only">Catatan internal</label>
                    <textarea id="customer-panel-note-text" x-model="text" rows="3" maxlength="2000" placeholder="Misalnya: suka sesi pagi, alergi parfum." class="bq-input w-full"></textarea>
                    <div x-show="text !== (data.note || '') || saving" class="flex items-center justify-between gap-2">
                        <span class="bq-num text-bq-small text-bq-text-muted" x-text="text.length + '/2000'"></span>
                        <button type="submit" x-bind:disabled="saving" class="bq-btn bq-btn-soft bq-btn-sm" x-text="saving ? 'Menyimpan…' : 'Simpan catatan'">Simpan catatan</button>
                    </div>
                </form>
            </section>

            <section aria-labelledby="customer-panel-bookings" class="rounded-bq-panel px-4 pt-4 pb-1.5 ring-1 ring-bq-border">
                <h3 id="customer-panel-bookings" class="font-bold text-bq-ink">Riwayat booking</h3>
                <p x-show="!data.bookings || data.bookings.length === 0" class="mt-1 pb-2.5 text-bq-text-muted">Belum ada booking.</p>
                <ul class="mt-1 divide-y divide-bq-border">
                    <template x-for="item in (data.bookings || [])" x-bind:key="item.code">
                        <li>
                            <a
                                x-bind:href="item.href"
                                x-on:click="if (item.panel_url) { $event.preventDefault(); $dispatch('open-booking-panel', { url: item.panel_url }); }"
                                class="-mx-2 flex items-center gap-3 rounded-bq-control px-2 py-2.5 hover:bg-bq-background"
                            >
                                <img x-bind:src="item.picture" alt="" class="size-11 shrink-0 rounded-bq-control bg-bq-primary-light object-cover">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-semibold text-bq-ink" x-text="item.service" x-bind:title="item.service"></span>
                                    <span class="bq-num block text-bq-small text-bq-text-muted"><span x-text="item.date + ' · ' + item.time"></span></span>
                                </span>
                                <span class="shrink-0 text-bq-small font-semibold" x-bind:class="item.status.tone === 'warning' ? 'text-bq-warning' : (item.status.tone === 'success' ? 'text-bq-success' : 'text-bq-text-muted')" x-text="item.status.label"></span>
                            </a>
                        </li>
                    </template>
                </ul>
            </section>

            <section x-show="data.payments && data.payments.length" aria-labelledby="customer-panel-payments" class="rounded-bq-panel px-4 pt-4 pb-1.5 ring-1 ring-bq-border">
                <h3 id="customer-panel-payments" class="font-bold text-bq-ink">Riwayat pembayaran</h3>
                <ul class="mt-1 divide-y divide-bq-border">
                    <template x-for="item in (data.payments || [])" x-bind:key="item.order_id">
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <span class="min-w-0">
                                <span class="bq-num block font-semibold" x-text="item.date"></span>
                                <span class="block truncate text-bq-small text-bq-text-muted" x-text="item.order_id" x-bind:title="item.order_id"></span>
                            </span>
                            <span class="shrink-0 text-right">
                                <span class="bq-num block font-bold text-bq-ink" x-text="item.amount"></span>
                                <span class="block text-bq-small" x-bind:class="item.status.tone === 'warning' ? 'text-bq-warning' : (item.status.tone === 'success' ? 'text-bq-success' : 'text-bq-text-muted')" x-text="item.status.label"></span>
                            </span>
                        </li>
                    </template>
                </ul>
            </section>
        </div>
    </template>

    @if ($canWalkIn)
        <x-slot:footer>
            <template x-if="data"><a x-bind:href="@js(route('owner.bookings.create')) + '?' + new URLSearchParams(data.walkin)" class="bq-btn bq-btn-soft w-full"><x-owner.icon name="plus" class="size-4.5" />Catat booking</a></template>
        </x-slot:footer>
    @endif
</x-owner.dock>
