{{--
    Toast (BQ-129, owner-portal.md §9): the one place flash messages appear. Session flashes
    (`sukses`, `pesan`, `error`, the first validation error) show once here; scripts add toasts with
    window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } })).
    A success leaves after 6 seconds; a warning or failure stays until it is closed.
    At most two show at once, below the top bar on a phone and at the bottom left on wider screens, away from the buttons
    of forms and panels; an older one returns when a newer one leaves. A refused form whose message already stands beside
    its field gets no toast: the page goes to that field.
--}}
@php
    $initialToasts = array_values(array_filter([
        session('sukses') && ! session('walkin_booking') ? ['type' => 'success', 'message' => (string) session('sukses')] : null,
        session('pesan') ? ['type' => 'warning', 'message' => (string) session('pesan')] : null,
        session('error') && ! session('locked_feature') ? ['type' => 'error', 'message' => (string) session('error')] : null,
        isset($errors) && $errors->any() ? ['type' => 'error', 'message' => (string) $errors->first(), 'field' => true] : null,
    ]));
@endphp

<div
    x-data="ownerToasts(@js($initialToasts))"
    x-on:toast.window="add($event.detail.type, $event.detail.message, $event.detail.action)"
    data-toasts
    aria-live="polite"
    aria-atomic="false"
    class="pointer-events-none fixed inset-x-3 top-[calc(var(--spacing-bq-topbar)+0.5rem)] z-[120] flex flex-col gap-2 sm:left-auto sm:w-96 md:top-auto md:right-auto md:bottom-4 md:left-4"
>
    <template x-for="toast in toasts.slice(-2)" x-bind:key="toast.id">
        <div role="status" class="pointer-events-auto flex items-stretch overflow-clip rounded-bq-panel bg-bq-surface shadow-bq">
            <span class="grid w-14 shrink-0 place-items-center" aria-hidden="true"
                x-bind:class="{ 'bg-bq-success-bg text-bq-success': toast.type === 'success', 'bg-bq-danger-bg text-bq-danger': toast.type === 'error', 'bg-bq-warning-bg text-bq-warning': toast.type === 'warning' }">
                <span class="grid size-9 place-items-center rounded-full bg-bq-surface"><x-owner.icon name="check" class="size-5" x-show="toast.type === 'success'" /><x-owner.icon name="alert" class="size-5" x-show="toast.type !== 'success'" /></span>
            </span>
            <div class="min-w-0 flex-1 self-center py-3 pl-3.5">
                <p class="font-bold break-words text-bq-ink" x-text="toast.title"></p>
                <p class="break-words text-bq-text-muted" x-show="toast.detail" x-text="toast.detail"></p>
            </div>
            <button type="button" x-show="toast.action" x-on:click="toast.action(); remove(toast.id)" class="bq-btn bq-btn-secondary bq-btn-sm self-center">Coba lagi</button>
            <button type="button" x-on:click="remove(toast.id)" aria-label="Tutup pesan" class="m-1.5 grid size-10 shrink-0 cursor-pointer place-items-center rounded-bq-control text-bq-text-muted hover:bg-bq-background"><x-owner.icon name="x" class="size-4.5" /></button>
        </div>
    </template>
</div>
