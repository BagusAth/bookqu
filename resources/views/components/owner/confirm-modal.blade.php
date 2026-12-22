{{--
    Confirm dialog (BQ-129, owner-portal.md §9): replaces native confirm(). Open with
    $dispatch('open-confirm', { title, message, formId | actionUrl + method, confirmText, cancelText, tone })
    `tone` is 'danger' (default, for destructive actions) or 'primary'. `detail` names the record the action touches. Accessible like x-owner.dialog.
--}}
<div
    id="owner-confirm-dialog"
    x-data="{
        ...ownerDialogBehaviour('owner-confirm-dialog'),
        title: '',
        message: '',
        detail: '',
        formId: null,
        actionUrl: null,
        method: 'POST',
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        tone: 'danger',
        accept() {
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
        formId = $event.detail.formId || null;
        actionUrl = $event.detail.actionUrl || null;
        method = $event.detail.method || 'POST';
        tone = $event.detail.tone === 'primary' ? 'primary' : 'danger';
        confirmText = $event.detail.confirmText || (tone === 'danger' ? 'Ya, Hapus' : 'Lanjutkan');
        cancelText = $event.detail.cancelText || 'Batal';
        show($event.detail.trigger);
    "
>
    <div x-show="open" x-cloak class="fixed inset-0 z-[100] bg-bq-ink/45" x-on:click="hide()" aria-hidden="true"></div>

    <div x-show="open" x-cloak class="fixed inset-0 z-[110] flex items-center justify-center p-4 pointer-events-none">
        <div
            x-ref="panel"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="owner-confirm-dialog-title"
            aria-describedby="owner-confirm-dialog-message"
            tabindex="-1"
            x-on:keydown="trap($event)"
            x-on:keydown.escape.stop="hide()"
            class="pointer-events-auto grid w-full max-w-110 justify-items-center rounded-bq-overlay bg-bq-surface p-6 text-center shadow-bq focus:outline-none"
        >
            <span x-show="tone === 'danger'"><x-ui.rings icon="alert" tone="danger" /></span>
            <span x-show="tone !== 'danger'"><x-ui.rings icon="info" /></span>
            <h2 id="owner-confirm-dialog-title" class="mt-4 text-xl leading-7 font-bold tracking-tight text-balance text-bq-ink" x-text="title"></h2>
            <p id="owner-confirm-dialog-message" class="mt-1.5 text-bq-form text-pretty text-bq-text-muted" x-text="message"></p>
            <p x-show="detail" class="mt-3 w-full rounded-bq-control bg-bq-background px-4 py-3 text-bq-body font-semibold break-words text-bq-ink" x-text="detail"></p>

            <form x-ref="actionForm" method="POST" x-bind:action="actionUrl" class="hidden">
                @csrf
                <input type="hidden" name="_method" x-bind:value="method">
            </form>

            <div class="mt-6 grid w-full gap-2 sm:grid-cols-2">
                <button type="button" x-on:click="hide()" class="bq-btn bq-btn-secondary" x-text="cancelText"></button>
                <button
                    type="button"
                    x-on:click="accept()"
                    class="bq-btn max-sm:order-first"
                    x-bind:class="tone === 'danger' ? 'bq-btn-danger-solid' : 'bq-btn-primary'"
                    x-text="confirmText"
                ></button>
            </div>
        </div>
    </div>
</div>
