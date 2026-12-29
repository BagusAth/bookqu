{{--
    One line of a form with its name inside the frame. The input keeps every extra attribute (x-model, autocomplete,
    maxlength …). A refused value shows its reason below the field; `live` names an Alpine value with a message found
    in the browser, shown at the same place.
--}}
@props(['name', 'label', 'id' => null, 'type' => 'text', 'value' => null, 'error' => null, 'live' => null, 'multiline' => false, 'rows' => 2])

@php
    $id ??= $name;
    $bind = $live ? new \Illuminate\Support\HtmlString("x-bind:aria-invalid=\"{$live} ? 'true' : ".($error ? "'true'" : 'null').'"') : '';
@endphp

<div>
    <label class="sf-input" for="{{ $id }}">
        <span>{{ $label }}</span>
        @if ($multiline)
            <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @if ($error) aria-invalid="true" @endif aria-describedby="{{ $id }}-error" {{ $bind }} {{ $attributes }}>{{ $value }}</textarea>
        @else
            <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" @if ($error) aria-invalid="true" @endif aria-describedby="{{ $id }}-error" {{ $bind }} {{ $attributes }}>
        @endif
    </label>
    <p id="{{ $id }}-error" @if ($error || $live) class="sf-field-error" @else hidden @endif @if ($live) x-text="{{ $live }} || @js((string) $error)" x-show="{{ $live }} || @js((bool) $error)" @endif>{{ $error }}</p>
</div>
