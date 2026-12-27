{{-- Avatar (BQ-161): initials of a name on a lilac rounded square. --}}
@props(['name' => ''])

@php
    $initials = collect(preg_split('/\s+/', trim((string) $name)) ?: [])->filter()->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp

<span {{ $attributes->class('inline-flex size-10 shrink-0 items-center justify-center rounded-bq-control bg-bq-primary-light text-bq-body font-bold text-bq-primary') }} aria-hidden="true">{{ $initials ?: '?' }}</span>
