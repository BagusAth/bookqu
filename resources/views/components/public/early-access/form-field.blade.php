{{--
    Text field of the early access form (BQ-175): label, input, server error and the visitor's old input.
    Extra attributes (autocomplete, inputmode, maxlength, pattern) go to the <input>.
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'placeholder' => null,
    'hint' => null,
])

@php
    $inputId = 'early-access-'.str_replace('_', '-', $name);
    $error = $errors->first($name);
    $describedBy = trim(($hint ? $inputId.'-hint ' : '').($error ? $inputId.'-error' : ''));
@endphp

<div class="grid content-start gap-1.5">
    <label for="{{ $inputId }}" class="bq-label">
        {{ $label }}<span class="text-bq-danger" aria-hidden="true">*</span>
    </label>
    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name) }}"
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        required
        aria-required="true"
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->class('bq-input min-h-12 w-full') }}
    >
    @if ($hint)
        <p id="{{ $inputId }}-hint" class="bq-hint">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $inputId }}-error" class="text-bq-small font-semibold text-bq-danger">{{ $error }}</p>
    @endif
</div>
