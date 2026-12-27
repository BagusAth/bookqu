{{--
    Text field of the early access form (BQ-175): label, input, the visitor's old input and one message below it, from
    the server or from resources/js/public/landing/early-access.js. `missing` is the message while the value does not fit.
    Extra attributes (autocomplete, inputmode, maxlength, pattern) go to the <input>; the slot stands below it.
--}}
@props([
    'name',
    'label',
    'missing',
    'type' => 'text',
])

@php
    $inputId = 'early-access-'.str_replace('_', '-', $name);
    $error = $errors->first($name);
@endphp

<div class="grid min-w-0 content-start gap-1.5">
    <label for="{{ $inputId }}" class="text-bq-body font-semibold">{{ $label }}</label>
    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name) }}"
        required
        data-missing="{{ $missing }}"
        @if ($error) aria-invalid="true" @endif
        x-bind:aria-invalid="errors.{{ $name }} ? 'true' : null"
        aria-describedby="{{ $inputId }}-error"
        {{ $attributes->class('bq-input min-h-12 w-full text-base!') }}
    >
    <p id="{{ $inputId }}-error" class="text-bq-body font-semibold text-bq-danger empty:hidden" x-text="errors.{{ $name }}">{{ $error }}</p>
    {{ $slot }}
</div>
