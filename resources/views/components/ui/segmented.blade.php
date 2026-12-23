@props(['label', 'options', 'selected' => null, 'name' => null])

<div role="{{ $name !== null ? 'radiogroup' : 'group' }}" aria-label="{{ $label }}" {{ $attributes->class('no-scrollbar inline-flex max-w-full gap-1.5 overflow-x-auto text-bq-body') }}>
    @foreach ($options as $value => $option)
        @php $active = (string) $selected === (string) $value; @endphp
        @if ($name !== null)
            <label class="relative cursor-pointer">
                <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($active) class="peer sr-only">
                <span class="bq-chip peer-checked:bg-bq-primary peer-checked:text-white peer-focus-visible:outline-2 peer-focus-visible:-outline-offset-2 peer-focus-visible:outline-bq-primary">{{ $option }}</span>
            </label>
        @else
            <a href="{{ $option['href'] }}" @if ($active) aria-current="page" @endif @isset($option['key']) data-shortcut="{{ $option['key'] }}" title="{{ $option['label'] }} ({{ strtoupper($option['key']) }})" @endisset @class(['bq-chip', 'bq-chip-on' => $active])>{{ $option['label'] }}</a>
        @endif
    @endforeach
</div>
