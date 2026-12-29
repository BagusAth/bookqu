{{--
    Confirm dialog (BQ-129, owner-portal.md §9): replaces native confirm(). Open with
    $dispatch('open-confirm', { title, message, formId | actionUrl + method | action (a function), confirmText, cancelText, tone })
    `tone` is 'danger' (default, for destructive actions) or 'primary'. `icon` (one of the names below) says what the action
    does and `picture` shows the service or image it touches, so two confirmations never look the same. `detail` names the record the action touches;
    `rows` ([[label, value], …]) lists what to compare, and `warning` stands right above the buttons. Accessible like x-owner.dialog.
--}}
<div
    id="owner-confirm-dialog"
    x-data="{
        ...ownerDialogBehaviour('owner-confirm-dialog'),
        title: '',
        message: '',
        detail: '',
        rows: [],
        icon: 'info',
        picture: '',
        warning: '',
        formId: null,
        actionUrl: null,
        method: 'POST',
        action: null,
        confirmText: 'Ya, hapus',
        cancelText: 'Batal',
        tone: 'danger',
        accept() {
            if (this.action) {
                this.returnTo = null;
                this.hide();
                this.action();
                return;
            }
            if (this.formId) {
                const form = document.getElementById(this.formId);
                if (form && form.reportValidity()) {
                    this.returnTo = null;
                    this.hide();
                    form.requestSubmit();
                }
                return;
            }
            if (this.actionUrl) {
                this.returnTo = null;
                this.$refs.actionForm.submit();
            }
        },
    }"
    x-on:open-confirm.window="
        title = $event.detail.title || 'Konfirmasi tindakan';
        message = $event.detail.message || 'Apakah Anda yakin ingin melanjutkan?';
        detail = $event.detail.detail || '';
        rows = $event.detail.rows || [];
        warning = $event.detail.warning || '';
        formId = $event.detail.formId || null;
        actionUrl = $event.detail.actionUrl || null;
        method = $event.detail.method || 'POST';
        action = $event.detail.action || null;
        tone = $event.detail.tone === 'primary' ? 'primary' : 'danger';
        icon = $event.detail.icon || (tone === 'danger' ? 'alert' : 'info');
        picture = $event.detail.picture || '';
        confirmText = $event.detail.confirmText || (tone === 'danger' ? 'Ya, hapus' : 'Lanjutkan');
        // “Batalkan booking” beside “Batal” is easily mixed up.
        cancelText = $event.detail.cancelText || (/^batal/i.test(confirmText) ? 'Kembali' : 'Batal');
        show($event.detail.trigger);
    "
>
    <div x-show="open" x-cloak class="fixed inset-0 z-[100] bg-bq-ink/45" x-on:click="hide()" aria-hidden="true"></div>

    <div x-show="open" x-cloak class="bq-dialog-stage fixed inset-0 z-[110] flex items-center justify-center p-4 pointer-events-none">
        <div
            x-ref="panel"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="owner-confirm-dialog-title"
            aria-describedby="owner-confirm-dialog-message"
            tabindex="-1"
            x-on:keydown="trap($event)"
            x-on:keydown.escape.stop="hide()"
            class="pointer-events-auto grid max-h-[90dvh] w-full max-w-110 grid-cols-[minmax(0,1fr)] overflow-y-auto rounded-bq-overlay bg-bq-surface text-center shadow-bq focus:outline-none"
        >
            <div class="bq-dialog-picture relative h-36 overflow-clip" x-bind:class="tone === 'danger' ? 'bg-bq-danger-bg' : 'bg-bq-primary-light'">
                <img x-show="picture" x-bind:src="picture || null" alt="" class="size-full object-cover">
                @foreach (['alert', 'info', 'check', 'trash', 'user', 'tag', 'calendar', 'clock', 'services', 'units', 'lock', 'globe', 'undo'] as $name)
                    <template x-if="! picture && icon === @js($name)">
                        <span class="grid size-full place-items-center"><x-ui.rings :icon="$name" tone="danger" x-show="tone === 'danger'" /><x-ui.rings :icon="$name" x-show="tone !== 'danger'" /></span>
                    </template>
                @endforeach
            </div>
            <div class="grid grid-cols-[minmax(0,1fr)] justify-items-center px-6 pt-5 wrap-anywhere">
                <h2 id="owner-confirm-dialog-title" class="text-xl leading-7 font-bold tracking-tight text-balance text-bq-ink" x-text="title"></h2>
                <p id="owner-confirm-dialog-message" class="mt-1.5 text-bq-form text-pretty text-bq-text-muted" x-text="message"></p>
                <p x-show="detail" class="mt-3 w-full rounded-bq-control bg-bq-background px-4 py-3 text-bq-body font-semibold text-bq-ink" x-text="detail"></p>

                <dl x-show="rows.length" class="mt-3 grid w-full gap-2 rounded-bq-control bg-bq-background px-4 py-3 text-left text-bq-body">
                    <template x-for="[label, value] in rows" x-bind:key="label">
                        <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-3"><dt class="text-bq-text-muted" x-text="label"></dt><dd class="bq-num font-semibold text-bq-ink" x-text="value"></dd></div>
                    </template>
                </dl>
                <p x-show="warning" class="mt-3 flex w-full gap-2.5 rounded-bq-control bg-bq-warning-bg px-4 py-3 text-left text-bq-body text-bq-warning-copy"><x-owner.icon name="alert" class="mt-0.5 size-5 shrink-0 text-bq-warning" /><span x-text="warning"></span></p>
            </div>
            <form x-ref="actionForm" method="POST" x-bind:action="actionUrl" class="hidden">
                @csrf
                <input type="hidden" name="_method" x-bind:value="method">
            </form>

            <div class="grid w-full grid-cols-[minmax(0,1fr)] gap-2 px-6 pt-5 pb-6 sm:grid-cols-2 [@media(height<32rem)]:grid-cols-2">
                <button type="button" x-on:click="hide()" class="bq-btn bq-btn-secondary" x-text="cancelText"></button>
                <button
                    type="button"
                    x-on:click="accept()"
                    class="bq-btn max-sm:order-first [@media(height<32rem)]:order-none"
                    x-bind:class="tone === 'danger' ? 'bq-btn-danger-solid' : 'bq-btn-primary'"
                    x-text="confirmText"
                ></button>
            </div>
        </div>
    </div>
</div>
