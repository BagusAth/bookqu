{{-- Empty state: what belongs here, how to start, one action. `tone` colours the rings behind the icon. --}}
@props(['title', 'description' => null, 'icon' => 'sparkle', 'tone' => 'brand'])

<div {{ $attributes->class('grid justify-items-center gap-1.5 px-5 py-10 text-center') }}>
    <x-ui.rings :icon="$icon ?? 'sparkle'" :tone="$tone" class="mb-3" />
    <p class="text-bq-section text-bq-ink">{{ $title }}</p>
    @if ($description)
        <p class="max-w-105 text-bq-body text-bq-text-muted text-pretty">{{ $description }}</p>
    @endif
    {{ $slot }}
    @isset($action)
        <div class="mt-3 flex flex-wrap justify-center gap-2">{{ $action }}</div>
    @endisset
</div>
