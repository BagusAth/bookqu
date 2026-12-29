{{-- Small action with a picture above one word; a link with `href`, otherwise a button. `name` is what it does in full. --}}
@props(['icon', 'label', 'name' => null, 'href' => null, 'external' => true])

@if ($href)
    <a href="{{ $href }}" aria-label="{{ $name ?? $label }}" title="{{ $name ?? $label }}" @if ($external) target="_blank" rel="noopener noreferrer" @endif {{ $attributes->class('sf-quick') }}><span><x-customer.icon :name="$icon" :size="22" /></span>{{ $label }}</a>
@else
    <button type="button" aria-label="{{ $name ?? $label }}" title="{{ $name ?? $label }}" {{ $attributes->class('sf-quick') }}><span><x-customer.icon :name="$icon" :size="22" /></span>{{ $label }}</button>
@endif
