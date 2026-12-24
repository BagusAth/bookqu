{{-- Submit button of an account form; shows that it is working while the form sends (`loading` in the form's x-data). --}}
@props(['label', 'loadingLabel' => 'Memproses…'])

<button type="submit" x-bind:disabled="loading" {{ $attributes->class('bq-btn bq-btn-primary min-h-13 w-full text-base') }}>
    <span x-text="loading ? {{ \Illuminate\Support\Js::from($loadingLabel) }} : {{ \Illuminate\Support\Js::from($label) }}">{{ $label }}</span>
</button>
