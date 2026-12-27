{{-- One member of staff, drawn like the service pictures. --}}
@props(['shirt' => 'var(--color-bq-primary)'])

<svg viewBox="0 0 70 160" aria-hidden="true" {{ $attributes->class('lp-person') }}>
    <path class="lp-person-leg" d="M28 100v52" />
    <path class="lp-person-leg" d="M43 100v52" />
    <path d="M14 62a21 21 0 0 1 43 0v44H14z" fill="{{ $shirt }}" />
    <circle cx="35.500" cy="20" r="16" class="lp-person-head" />
</svg>
