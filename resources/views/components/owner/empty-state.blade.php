{{--
    Empty state (BQ-129, owner-portal.md §9): what the list is, how to start, one button.
    Pass `action-label` with `action-href` for a link, or an `action` slot for a button.
--}}
@props([
    'title',
    'description' => null,
    'actionLabel' => null,
    'actionHref' => null,
    'icon' => 'sparkle',
])

<x-ui.empty :title="$title" :description="$description" :icon="$icon" {{ $attributes->class('bq-panel') }}>
    @isset($action)
        <x-slot:action>{{ $action }}</x-slot:action>
    @elseif ($actionLabel && $actionHref)
        <x-slot:action><x-ui.button variant="primary" :href="$actionHref">{{ $actionLabel }}</x-ui.button></x-slot:action>
    @endisset
</x-ui.empty>
