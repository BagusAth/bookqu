{{-- Avatar (BQ-161): initials of a name on a lilac rounded square. --}}
@props(['name' => ''])

<span {{ $attributes->class('inline-flex size-10 shrink-0 items-center justify-center rounded-bq-control bg-bq-primary-light text-bq-body font-bold text-bq-primary') }} aria-hidden="true">{{ \App\Support\Initials::of($name) ?: '?' }}</span>
