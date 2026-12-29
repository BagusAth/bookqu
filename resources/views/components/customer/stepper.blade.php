{{-- Quantity stepper with named − and + buttons (44 px) on the customer tokens (design A §7.3).
    With `quiet`, only the + shows while the quantity is zero. --}}
@props(['label', 'model', 'id', 'min' => 0, 'max' => 9999, 'value' => 0, 'name' => null, 'quiet' => false])

<div {{ $attributes->class('inline-flex shrink-0 items-center gap-1') }}>
    <button type="button" class="sf-btn-tint sf-btn-icon" @if ($quiet) x-show="Number({{ $model }}) > 0" x-cloak @endif
        x-bind:disabled="(Number({{ $model }}) || 0) <= {{ $min }}"
        x-on:click="{{ $model }} = Math.max({{ $min }}, (Number({{ $model }}) || 0) - 1)"
        aria-label="Kurangi {{ $label }}"><x-customer.icon name="minus" :stroke="2" /></button>
    <input id="{{ $id }}" @if($name) name="{{ $name }}" @endif type="number" inputmode="numeric"
        min="{{ $min }}" max="{{ $max }}" value="{{ $value }}" aria-label="{{ $label }}" @if ($quiet) x-show="Number({{ $model }}) > 0" x-cloak @endif
        x-model.number="{{ $model }}" class="sf-num w-9 min-w-0 border-0 bg-transparent p-0 text-center text-[17px] font-bold [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none">
    <button type="button" class="sf-btn-tint sf-btn-icon"
        x-bind:disabled="(Number({{ $model }}) || 0) >= {{ $max }}"
        x-on:click="{{ $model }} = Math.min({{ $max }}, (Number({{ $model }}) || 0) + 1)"
        aria-label="Tambah {{ $label }}"><x-customer.icon name="plus" :stroke="2" /></button>
</div>
