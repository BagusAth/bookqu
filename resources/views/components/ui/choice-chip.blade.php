{{-- One choice as a chip: a real checkbox (or radio with type="radio") behind it. Chosen chips are filled. --}}
@props(['label', 'type' => 'checkbox'])

<label class="bq-choice">
    <input type="{{ $type }}" {{ $attributes->class('sr-only') }}>
    {{ $label }}
</label>
