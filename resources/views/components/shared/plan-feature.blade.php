{{-- One line of x-plan-features: a feature the plan has, or one that is still to come. --}}
@props(['soon' => false])

<li {{ $attributes->class(['flex items-start gap-2.5']) }} @if ($soon) data-coming-soon @endif>
    <x-owner.icon :name="$soon ? 'clock' : 'check'" @class(['mt-0.5 size-4 shrink-0', 'opacity-60' => $soon, 'text-bq-success' => ! $soon]) />
    @if ($soon)
        <span>{{ $slot }} <span class="whitespace-nowrap font-semibold">(Segera hadir)</span></span>
    @else
        <span data-feature-label>{{ $slot }}</span>
    @endif
</li>
