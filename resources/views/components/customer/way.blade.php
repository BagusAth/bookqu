{{--
    Steps from left to right: how far a reservation or a refund is. `steps` is a list of
    ['label', 'at', 'state' => done|due|next|ended, 'icon' (optional)], prepared by the server.
--}}
@props(['steps', 'label' => 'Perjalanan reservasi'])

<ol aria-label="{{ $label }}" {{ $attributes->class('sf-way') }}>
    @foreach ($steps as $step)
        <li data-state="{{ $step['state'] }}">
            <span class="sf-steps-dot"><x-customer.icon :name="$step['icon'] ?? match ($step['state']) { 'done' => 'check', 'due' => 'clock', 'ended' => 'x', default => 'calendar' }" :size="15" :stroke="2.4" /></span>
            <strong class="block">{{ $step['label'] }}</strong>
            @if ($step['at'] ?? null)<span class="sf-num mt-0.5 block text-xs leading-4 text-sf-muted">{{ $step['at'] }}</span>@endif
        </li>
    @endforeach
</ol>
