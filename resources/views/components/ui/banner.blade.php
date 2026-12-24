@props(['title', 'description' => null, 'tone' => 'neutral', 'icon' => null])

@php
    [$color, $iconColor, $fallbackIcon] = match ($tone) {
        'warning' => ['bg-bq-warning-bg', 'text-bq-warning', 'alert'],
        'danger' => ['bg-bq-danger-bg', 'text-bq-danger', 'alert'],
        'success' => ['bg-bq-success-bg', 'text-bq-success', 'check'],
        default => ['bg-bq-primary-light', 'text-bq-primary', 'info'],
    };
@endphp

<div role="{{ $tone === 'danger' ? 'alert' : 'status' }}" {{ $attributes->class([
    'flex flex-wrap items-center gap-x-3 gap-y-3 rounded-bq-panel px-4 py-3.5 text-bq-body text-bq-text sm:px-5',
    $color,
]) }}>
    <span class="grid size-10 shrink-0 place-items-center rounded-bq-control bg-bq-surface {{ $iconColor }}"><x-owner.icon :name="$icon ?? $fallbackIcon" class="size-5" /></span>
    <div class="min-w-0 flex-1 basis-40 break-words">
        <p class="font-bold">{{ $title }}</p>
        @if ($description)
            <p @class(['mt-0.5 text-bq-body', 'text-bq-warning-copy' => $tone === 'warning', 'text-bq-text-muted' => $tone !== 'warning'])>{{ $description }}</p>
        @endif
        {{ $slot }}
    </div>
    @isset($action)
        <div class="flex flex-wrap items-center gap-2 max-sm:w-full max-sm:pl-13 sm:ml-auto">{{ $action }}</div>
    @endisset
</div>
