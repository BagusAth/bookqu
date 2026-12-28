{{--
    A number with minus and plus beside its label (Variation 4). The value can still be typed. `unit` follows the number;
    `hours` also spells a day or more in days. Fires a normal input event, so a page can follow the value.
--}}
@props(['name', 'label', 'value', 'min' => 0, 'max' => 999, 'step' => 1, 'unit' => null, 'description' => null, 'hours' => false])

<div x-data="{ value: @js((int) $value), move(by) { this.value = Math.min({{ (int) $max }}, Math.max({{ (int) $min }}, (Number(this.value) || 0) + by)); this.$nextTick(() => this.$refs.field.dispatchEvent(new Event('input', { bubbles: true }))); } }" {{ $attributes->class('flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3') }}>
    <div class="min-w-0 flex-1 basis-40">
        <label for="step-{{ $name }}" class="block font-semibold text-bq-ink">{{ $label }}</label>
        <p id="step-{{ $name }}-hint" class="text-bq-small text-bq-text-muted">{{ $description }}@if ($hours)<span x-show="value >= 24" x-text="', ' + Math.floor(value / 24) + ' hari' + (value % 24 ? ' ' + (value % 24) + ' jam' : '')"></span>@endif</p>
        <x-owner.field-error :name="$name" />
    </div>
    <div class="flex shrink-0 items-center gap-1.5">
        <button type="button" x-on:click="move(-{{ (int) $step }})" x-bind:disabled="value <= {{ (int) $min }}" aria-label="Kurangi {{ Str::lower($label) }}" class="bq-btn bq-btn-secondary w-11 px-0 disabled:opacity-40">−</button>
        <span class="flex items-center gap-1.5"><input id="step-{{ $name }}" type="number" inputmode="numeric" name="{{ $name }}" x-ref="field" x-model.number="value" value="{{ $value }}" min="{{ $min }}" max="{{ $max }}" required aria-describedby="step-{{ $name }}-hint" class="bq-input bq-num bq-no-spin w-16 px-1 text-center text-bq-form font-bold">@if ($unit)<span class="min-w-11 pr-1 whitespace-nowrap text-bq-text-muted">{{ $unit }}</span>@endif</span>
        <button type="button" x-on:click="move({{ (int) $step }})" x-bind:disabled="value >= {{ (int) $max }}" aria-label="Tambah {{ Str::lower($label) }}" class="bq-btn bq-btn-secondary w-11 px-0 disabled:opacity-40">+</button>
    </div>
</div>
