{{-- Password field with a show button. Needs Alpine; without it the field stays a normal password input. --}}
@props(['name', 'label', 'hint' => null])

<div x-data="{ shown: false }" class="grid content-start gap-1.5">
    <label for="{{ $name }}" class="bq-label">{{ $label }}</label>
    <div class="relative">
        <input id="{{ $name }}" name="{{ $name }}" type="password" x-bind:type="shown ? 'text' : 'password'" required
            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @elseif ($hint) aria-describedby="{{ $name }}-hint" @enderror
            {{ $attributes->class('bq-input min-h-13 w-full pr-24') }}>
        <button type="button" x-on:click="shown = ! shown" x-bind:aria-pressed="shown.toString()" aria-controls="{{ $name }}"
            class="absolute inset-y-1 right-1 min-w-11 cursor-pointer rounded-lg px-3 text-bq-small font-bold text-bq-primary hover:bg-bq-primary-light"
            x-text="shown ? 'Tutup' : 'Lihat'">Lihat</button>
    </div>
    @if ($hint)
        <p id="{{ $name }}-hint" class="bq-hint">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $name }}-error" class="text-bq-small font-semibold text-bq-danger">{{ $message }}</p>
    @enderror
</div>
