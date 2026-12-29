{{-- Copies a code; the word changes to "Disalin" and is read out. --}}
@props(['value', 'name' => 'kode'])

<span class="shrink-0" x-data="{ copied: false }">
    <input x-ref="code" type="text" readonly value="{{ $value }}" tabindex="-1" aria-hidden="true" class="sr-only">
    <button type="button" aria-label="Salin {{ $name }}" class="inline-flex min-h-11 items-center gap-2 px-1 text-sm font-bold text-sf-primary-text"
        x-on:click="
            const done = () => { copied = true; setTimeout(() => copied = false, 2000) };
            const fallback = () => { $refs.code.select(); if (document.execCommand('copy')) done(); };
            navigator.clipboard ? navigator.clipboard.writeText(@js($value)).then(done, fallback) : fallback();
        "><x-customer.icon name="copy" :size="18" /><span x-text="copied ? 'Disalin' : 'Salin'">Salin</span></button>
    <span class="sr-only" aria-live="polite" x-text="copied ? @js(ucfirst($name).' disalin') : ''"></span>
</span>
