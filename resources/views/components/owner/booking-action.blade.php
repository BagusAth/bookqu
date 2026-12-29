{{-- One allowed action of the booking detail, inside an x-for that provides `action` (see booking-panel). --}}
@props(['bookingForm' => '', 'reopen' => null])

<div x-data="{ showReason: action.reason && action.form_key === @js($bookingForm) }" x-bind:data-asking="showReason ? '' : null" x-bind:class="{ 'col-span-full': showReason || action.wide }">
    <template x-if="action.reschedule">
        <button type="button" class="bq-btn bq-btn-secondary w-full"
            x-on:click="$dispatch('open-owner-reschedule', { booking: action.reschedule })" x-text="action.label"></button>
    </template>
    <template x-if="action.url">
        <form method="POST" x-bind:action="action.url" x-bind:id="'booking-panel-action-' + action.index" class="grid gap-2">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <input type="hidden" name="_method" x-bind:value="action.method || 'POST'">
            <template x-for="(value, name) in (action.fields || {})" :key="name">
                <input type="hidden" :name="name" :value="value">
            </template>
            <template x-if="action.reason">
                <div x-show="showReason" class="grid gap-1.5">
                    <h3 class="text-bq-section text-bq-ink" x-text="action.label"></h3>
                    <input type="hidden" name="_form" :value="action.form_key">
                    <label class="bq-label" x-bind:for="'booking-panel-reason-' + action.index" x-text="action.reason.label"></label>
                    <textarea x-bind:id="'booking-panel-reason-' + action.index" x-bind:name="action.reason.name" :value="action.form_key === @js($bookingForm) ? @js(old('reason')) : ''" :disabled="!showReason" required maxlength="500" rows="2" class="bq-input w-full"></textarea>
                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Mulai dari kalimat ini">
                        <template x-for="start in (action.reason.starts || [])" x-bind:key="start">
                            <button type="button" class="bq-chip min-h-11 md:min-h-9 border border-bq-border-strong px-3 text-bq-small whitespace-normal" x-text="start"
                                x-on:click="const field = $root.querySelector('textarea'); field.value = start; field.focus()"></button>
                        </template>
                    </div>
                    @if ($reopen)
                        <x-owner.field-error name="reason" x-cloak x-show="action.form_key === {{ \Illuminate\Support\Js::from($bookingForm) }}" />
                        <x-owner.field-error name="error" x-cloak x-show="action.form_key === {{ \Illuminate\Support\Js::from($bookingForm) }}" />
                    @endif
                </div>
            </template>
            <div class="flex gap-2">
                <button type="button" x-show="showReason" x-cloak x-on:click="showReason = false" class="bq-btn bq-btn-secondary">Kembali</button>
                <button
                    type="button"
                    x-on:click="
                        const form = $el.form;
                        if (action.reason && !showReason) {
                            showReason = true;
                            $nextTick(() => form.querySelector('textarea').focus());
                            return;
                        }
                        if (!form.reportValidity()) return;
                        if (action.confirm) {
                            $dispatch('open-confirm', { title: action.confirm.title, message: action.confirm.message, detail: data.customer.name + ' · ' + data.service, formId: form.id, confirmText: action.confirm.button || action.label, tone: action.tone === 'danger' ? 'danger' : 'primary' });
                        } else {
                            form.requestSubmit();
                        }
                    "
                    class="bq-btn w-full min-w-0 flex-1"
                    x-bind:class="action.tone === 'danger' ? (showReason ? 'bq-btn-danger-solid' : 'bq-btn-danger') : (action.primary ? 'bq-btn-primary' : 'bq-btn-secondary')"
                    x-text="action.label"
                ></button>
            </div>
        </form>
    </template>
</div>
