{{-- Text field of an account form: label, input with the old value, error under it. Extra attributes go to the input. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])

<div class="grid content-start gap-1.5">
    <label for="{{ $name }}" class="bq-label">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" required
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->class('bq-input min-h-13 w-full') }}>
    @if ($hint)
        <p class="bq-hint">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $name }}-error" class="text-bq-small font-semibold text-bq-danger">{{ $message }}</p>
    @enderror
</div>
