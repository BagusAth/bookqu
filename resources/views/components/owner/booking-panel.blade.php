{{--
    The one booking detail (BQ-129, owner-portal.md §8.4, rule 3, AC-PNL-06). Rendered once by the
    owner layout, in the dock beside the page. Every entry point opens it with
        $dispatch('open-booking-panel', { url: '<json url>', trigger: $el })
    The JSON endpoint (BQ-135) answers, for an authorized booking:
    {
      code, source, service, picture,
      status: { label, tone },                       // App\Support\StatusBadge
      series: { position, total }|null,               // a weekly booking
      sessions: [{ date, time }],                     // every slot (BookingTimeRange labels)
      participants: int|null, unit: string|null, staff: string|null,
      customer: { name, phone, whatsapp_url, reminder_url, email, panel_url },
      payment: { status: { label, tone }, amount_label, amount, breakdown: [{ label, amount }],
                 balance: [{ label, amount }],          // fees and "Masuk saldo", Pemilik only
                 paid_at, deadline, refund: { status: { label, tone }, amount }|null },
      cancellation: { reason, requester }|null,      // a Kasir asked for it and nobody decided yet
      note, note_label,
      history: [{ at, text, actor }],                 // actor = "Nama (Peran)", §5.3
      actions: [{ label, url, method, tone, confirm: { title, message }|null,
                  fields: { name: value }, reason: { name, label }|null,
                  group: "attendance"|"settle"|"refund"|"cancellation"|"link"|null, primary: bool }]   // only actions the server allows
    }
    Values are rendered as text only.
--}}
@php
    $bookingForm = $errors->any() && is_string(old('_form')) ? old('_form') : '';
    $reopenBooking = preg_match('/^booking-reason-([1-9][0-9]*)-/', $bookingForm, $bookingFormMatch)
        ? route('owner.bookings.panel', (int) $bookingFormMatch[1])
        : null;
    $panelConfig = ['hash' => 'booking', 'url' => route('owner.bookings.panel', ['booking' => '__ID__'])];
    $tone = "{ 'bg-bq-success': %1\$s === 'success', 'bg-bq-danger': %1\$s === 'danger', 'bg-bq-data': %1\$s === 'info', 'bg-bq-warning-dot': %1\$s === 'warning', 'bg-bq-text-muted': !['success', 'danger', 'info', 'warning'].includes(%1\$s) }";
@endphp

<x-owner.dock
    id="owner-booking-panel"
    title="Detail booking"
    :behaviour="'ownerPanel(\'owner-booking-panel\', '.\Illuminate\Support\Js::from($panelConfig).')'"
    x-on:open-booking-panel.window="load($event)"
    :data-reopen-url="$reopenBooking"
    x-init="if ($el.dataset.reopenUrl) $nextTick(() => $dispatch('open-booking-panel', { url: $el.dataset.reopenUrl }))"
>
    <x-slot:heading>
        <span x-text="data ? data.code : 'Detail booking'">Detail booking</span>
    </x-slot:heading>
    <x-slot:subheading><span x-text="data ? data.source : ''"></span></x-slot:subheading>

    <div x-show="loading" class="space-y-6 py-2" role="status"><span class="sr-only">Memuat detail booking…</span><x-ui.skeleton :lines="3" /><x-ui.skeleton :lines="4" /><x-ui.skeleton :lines="2" /></div>
    <div x-show="failed" x-cloak class="grid justify-items-start gap-3 rounded-bq-control bg-bq-danger-bg px-4 py-3 text-bq-danger" role="alert">
        <p>Detail booking tidak dapat dimuat. Periksa internet Anda.</p>
        <button type="button" x-on:click="retry()" class="bq-btn bq-btn-secondary bq-btn-sm">Coba lagi</button>
    </div>

    <template x-if="data">
        <div class="grid grid-cols-[minmax(0,1fr)] gap-4" x-data="{ of(group) { return data.actions.map((action, index) => ({ ...action, index })).filter(action => (action.group || null) === group); } }">
            <section aria-labelledby="booking-panel-session" class="overflow-clip rounded-bq-panel ring-1 ring-bq-border">
                <img x-bind:src="data.picture" alt="" class="h-30 w-full bg-bq-primary-light object-cover">
                <div class="p-4">
                    <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-1">
                        <h3 id="booking-panel-session" class="text-bq-section text-bq-ink" x-text="data.service"></h3>
                        <template x-if="data.payment.deadline"><span class="bq-badge bg-bq-accent text-bq-ink" x-text="data.status.label"></span></template>
                        <template x-if="!data.payment.deadline">
                            <span class="inline-flex min-h-6 items-center gap-2 text-bq-label">
                                <span aria-hidden="true" class="size-2 rounded-full" :class="{!! sprintf(str_replace('bg-bq-success', 'bg-bq-disabled', $tone), 'data.status.tone') !!}"></span>
                                <span x-text="data.status.label"></span>
                            </span>
                        </template>
                    </div>
                    <p x-show="data.series" class="text-bq-small text-bq-text-muted" x-text="data.series && `Booking rutin, pertemuan ${data.series.position} dari ${data.series.total}`"></p>
                    <ul class="mt-2.5 grid gap-1.5">
                        <template x-for="(session, index) in data.sessions" x-bind:key="index">
                            <li class="bq-num flex flex-wrap items-baseline justify-between gap-x-2 rounded-bq-control bg-bq-primary-light px-3.5 py-2">
                                <span class="font-bq-display text-bq-figure-small font-bold text-bq-ink" x-text="session.time"></span>
                                <span class="text-bq-text-muted" x-text="session.date"></span>
                            </li>
                        </template>
                    </ul>
                    <p x-show="data.participants || data.staff || data.unit" class="mt-2.5 flex flex-wrap gap-x-4 gap-y-1 text-bq-text-muted">
                        <span x-show="data.participants">Peserta: <span class="font-semibold text-bq-ink" x-text="data.participants"></span></span>
                        <span x-show="data.staff">Staf: <span class="font-semibold text-bq-ink" x-text="data.staff"></span></span>
                        <span x-show="data.unit">Unit: <span class="font-semibold text-bq-ink" x-text="data.unit"></span></span>
                    </p>
                </div>
            </section>

            <section aria-label="Pelanggan" class="flex items-center gap-3 rounded-bq-panel p-3.5 ring-1 ring-bq-border">
                <span aria-hidden="true" class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-primary-light font-bold text-bq-primary" x-text="initials(data.customer.name)"></span>
                <div class="min-w-0 flex-1">
                    <p class="font-bold break-words text-bq-ink" x-text="data.customer.name"></p>
                    <p class="bq-num text-bq-small text-bq-text-muted" x-text="data.customer.phone"></p>
                    <p x-show="data.customer.email" class="text-bq-small wrap-anywhere text-bq-text-muted" x-text="data.customer.email"></p>
                    <button type="button" x-show="data.customer.panel_url" x-on:click="$dispatch('open-customer-panel', { url: data.customer.panel_url })" class="bq-link min-h-8 cursor-pointer text-bq-small max-md:min-h-11">Lihat pelanggan</button>
                </div>
                <a x-show="data.customer.whatsapp_url" x-bind:href="data.customer.whatsapp_url" target="_blank" rel="noopener" aria-label="WhatsApp pelanggan" title="WhatsApp" class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-success-bg text-bq-success hover:bg-bq-success-border"><x-owner.icon name="whatsapp" /></a>
            </section>

            <template x-if="data.refund_reason">
                <section aria-labelledby="booking-panel-refund" class="rounded-bq-panel bg-bq-accent-bg p-4">
                    <h3 id="booking-panel-refund" class="font-bold text-bq-ink" x-text="of('refund').length ? 'Pelanggan minta uangnya kembali' : 'Alasan refund pelanggan'"></h3>
                    <p class="mt-0.5 break-words" x-text="'“' + data.refund_reason + '”'"></p>
                    <p x-show="of('refund').length" class="mt-2 text-bq-small text-bq-text-muted">Bila dikembalikan, booking dibatalkan dan BookQu mentransfer uangnya ke pelanggan.</p>
                </section>
            </template>

            <template x-if="data.cancellation">
                <section aria-labelledby="booking-panel-cancellation" class="rounded-bq-panel bg-bq-accent-bg p-4">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                        <h3 id="booking-panel-cancellation" class="font-bold text-bq-ink">Permintaan pembatalan</h3>
                        <span class="text-bq-small font-semibold text-bq-warning-copy" x-text="of('cancellation').length ? 'Menunggu keputusan Anda' : 'Menunggu keputusan'"></span>
                    </div>
                    <p class="mt-0.5 break-words" x-text="'“' + data.cancellation.reason + '”'"></p>
                    <p class="mt-1 text-bq-small break-words text-bq-text-muted" x-text="'Diajukan oleh ' + data.cancellation.requester"></p>
                </section>
            </template>

            <template x-if="of('attendance').length">
                <section aria-labelledby="booking-panel-attendance" class="rounded-bq-panel bg-bq-accent-bg p-4">
                    <h3 id="booking-panel-attendance" class="font-bold text-bq-ink">Apakah pelanggan datang?</h3>
                    <p class="text-bq-small text-bq-warning-copy">Dipakai untuk laporan dan catatan pelanggan.</p>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <template x-for="action in of('attendance')" x-bind:key="action.index"><x-owner.booking-action :booking-form="$bookingForm" :reopen="$reopenBooking" /></template>
                    </div>
                </section>
            </template>

            <section aria-label="Pembayaran" class="overflow-clip rounded-bq-panel ring-1 ring-bq-border">
                <div class="flex flex-wrap items-center gap-2.5 px-4 py-3" x-bind:class="data.payment.status.tone === 'success' ? 'bg-bq-success-bg' : (data.payment.deadline ? 'bg-bq-accent-bg' : 'bg-bq-surface-2')">
                    <x-owner.icon name="wallet" class="size-5 text-bq-ink" />
                    <span class="flex-1 font-bold text-bq-ink">Pembayaran</span>
                    <span class="inline-flex items-center gap-2 text-bq-label"><span aria-hidden="true" class="size-2 rounded-full" :class="{!! sprintf($tone, 'data.payment.status.tone') !!}"></span><span x-text="data.payment.status.label"></span></span>
                </div>
                <dl class="grid gap-1.5 px-4 py-3">
                    <template x-for="(line, index) in data.payment.breakdown" x-bind:key="index">
                        <div class="flex justify-between gap-4"><dt class="text-bq-text-muted" x-text="line.label"></dt><dd class="bq-num" x-text="line.amount"></dd></div>
                    </template>
                    <div class="flex justify-between gap-4 font-bold text-bq-ink"><dt x-text="data.payment.amount_label"></dt><dd class="bq-num" x-text="data.payment.amount"></dd></div>
                    <template x-for="(line, index) in data.payment.balance" x-bind:key="index">
                        <div class="flex justify-between gap-4" x-bind:class="index === data.payment.balance.length - 1 ? 'font-bold' : 'text-bq-text-muted'"><dt x-text="line.label"></dt><dd class="bq-num" x-bind:class="index === data.payment.balance.length - 1 ? 'text-bq-success' : ''" x-text="line.amount"></dd></div>
                    </template>
                    <div x-show="data.payment.paid_at" class="flex justify-between gap-4 text-bq-text-muted"><dt>Waktu bayar</dt><dd class="bq-num" x-text="data.payment.paid_at"></dd></div>
                    <div x-show="data.payment.deadline" class="flex justify-between gap-4 font-bold text-bq-warning"><dt>Bayar sebelum</dt><dd class="bq-num" x-text="data.payment.deadline"></dd></div>
                    <template x-if="data.payment.refund">
                        <div class="flex justify-between gap-4"><dt class="text-bq-text-muted">Refund</dt><dd class="text-right"><span class="font-semibold" x-text="data.payment.refund.status.label"></span> <span class="bq-num" x-text="data.payment.refund.amount"></span></dd></div>
                    </template>
                </dl>
            </section>

            <template x-if="of('settle').length">
                <section aria-labelledby="booking-panel-settle" class="rounded-bq-panel bg-bq-accent-bg p-4">
                    <h3 id="booking-panel-settle" class="font-bold text-bq-ink">Dibayar di tempat?</h3>
                    <p class="text-bq-small text-bq-warning-copy">Uang ini tidak masuk saldo BookQu.</p>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <template x-for="action in of('settle')" x-bind:key="action.index"><x-owner.booking-action :booking-form="$bookingForm" :reopen="$reopenBooking" /></template>
                    </div>
                </section>
            </template>

            <section x-show="data.note" aria-labelledby="booking-panel-note" class="rounded-bq-panel bg-bq-background p-4">
                <h3 id="booking-panel-note" class="flex items-center gap-2 font-bold text-bq-ink"><x-owner.icon name="edit" class="size-4.5 text-bq-text-muted" /><span x-text="data.note_label"></span></h3>
                <p class="mt-1 break-words whitespace-pre-line text-bq-text" x-text="data.note"></p>
            </section>

            <template x-if="of('link').length">
                <section aria-labelledby="booking-panel-link" class="rounded-bq-panel p-4 ring-1 ring-bq-border">
                    <h3 id="booking-panel-link" class="font-bold text-bq-ink">Link booking pelanggan</h3>
                    <p class="text-bq-small text-bq-text-muted">Ganti link bila jatuh ke orang lain. Link lama langsung mati.</p>
                    <div class="mt-2 grid gap-2">
                        <template x-for="action in of('link')" x-bind:key="action.index"><x-owner.booking-action :booking-form="$bookingForm" :reopen="$reopenBooking" /></template>
                    </div>
                </section>
            </template>

            <section x-show="data.history.length" aria-labelledby="booking-panel-history">
                <h3 id="booking-panel-history" class="font-bold text-bq-ink">Riwayat</h3>
                <ol class="mt-2">
                    <template x-for="(entry, index) in [...data.history].reverse()" x-bind:key="index">
                        <li class="relative border-l-2 border-bq-primary-border pb-3.5 pl-4 last:border-transparent last:pb-0">
                            <span class="absolute top-1.5 -left-[5px] size-2 rounded-full" x-bind:class="index === 0 ? 'bg-bq-primary' : 'bg-bq-selected-border'" aria-hidden="true"></span>
                            <p class="break-words text-bq-ink" x-text="entry.text"></p>
                            <p class="text-bq-small text-bq-text-muted"><span class="bq-num" x-text="entry.at"></span> · <span x-text="entry.actor"></span></p>
                        </li>
                    </template>
                </ol>
            </section>
        </div>
    </template>

    <x-slot:footer>
        <template x-if="data && (data.action_hint || data.customer.reminder_url || data.actions.some(action => [undefined, 'refund', 'cancellation'].includes(action.group)))">
            <div class="bq-actions grid gap-2">
                <p x-show="data.action_hint" class="text-bq-text-muted" x-text="data.action_hint"></p>
                <a x-show="data.customer.reminder_url" x-bind:href="data.customer.reminder_url" target="_blank" rel="noopener" title="Membuka WhatsApp Anda dengan pesan yang sudah siap" class="bq-btn bq-btn-soft"><x-owner.icon name="whatsapp" class="size-4.5" />Kirim pengingat</a>
                <div class="bq-actions grid grid-cols-[repeat(auto-fit,minmax(10.5rem,1fr))] *:min-w-0 gap-2">
                    <template x-for="action in data.actions.map((action, index) => ({ ...action, index })).filter(action => [undefined, 'refund', 'cancellation'].includes(action.group))" x-bind:key="action.index"><x-owner.booking-action :booking-form="$bookingForm" :reopen="$reopenBooking" /></template>
                </div>
            </div>
        </template>
    </x-slot:footer>
</x-owner.dock>
