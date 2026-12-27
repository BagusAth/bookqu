{{-- Copies one value, such as an account number for a manual transfer. `label` names the value. --}}
@props(['value', 'label'])

<button type="button" x-data="{ copied: false }" aria-label="Salin {{ $label }}"
    x-on:click="navigator.clipboard?.writeText({{ \Illuminate\Support\Js::from((string) $value) }}).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
    {{ $attributes->class('inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-bq-control px-2.5 text-bq-body font-bold text-bq-primary hover:bg-bq-primary-light') }}>
    <x-owner.icon name="copy" class="size-4" /><span x-text="copied ? 'Tersalin' : 'Salin'" aria-live="polite">Salin</span>
</button>
