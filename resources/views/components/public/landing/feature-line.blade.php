{{-- One feature between thin lines. `plan` names the first plan that has it; without it every plan does. --}}
@props(['plan' => null])

<li {{ $attributes->class('flex items-start justify-between gap-3 border-t border-current/20 py-3 text-base') }}><span>{{ $slot }}</span>@if ($plan)<span class="mt-px shrink-0 rounded-full bg-bq-primary-light px-2 py-0.5 text-bq-small font-bold text-bq-primary">{{ $plan }}</span>@endif</li>
