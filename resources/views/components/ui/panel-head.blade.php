{{--
    The coloured head of a panel: an icon or a number, what the panel is about and one line of help. `tone` keeps the meaning
    of its colour (owner-portal.md §9): brand = pressable or a choice, data = business and money, now = needs you, plain = the rest.
    `aside` holds a badge, a link or a button. Give the panel `overflow-clip`.
--}}
@props(['title', 'description' => null, 'icon' => null, 'number' => null, 'tone' => 'plain', 'level' => 'h2'])

@php
    [$area, $tile] = match ($tone) {
        'brand' => ['bg-bq-primary-light', 'bg-bq-surface text-bq-primary'],
        'data' => ['bg-bq-success-bg', 'bg-bq-surface text-bq-data'],
        'now' => ['bg-bq-accent-bg', 'bg-bq-surface text-bq-warning'],
        'soft' => ['bg-bq-surface-2', 'bg-bq-surface text-bq-ink'],
        default => ['border-b border-bq-border', 'bg-bq-primary-light text-bq-primary'],
    };
@endphp

<div {{ $attributes->class("flex flex-wrap items-center gap-x-3 gap-y-2 px-4 py-3.5 sm:px-5 {$area}") }}>
    @if ($number !== null)
        <span aria-hidden="true" class="bq-num grid size-7.5 shrink-0 place-items-center rounded-bq-small bg-bq-ink font-bq-display font-bold text-white">{{ $number }}</span>
    @elseif ($icon)
        <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-bq-control {{ $tile }}"><x-owner.icon :name="$icon" class="size-5" /></span>
    @endif
    <div class="min-w-0 flex-1 basis-32">
        <{{ $level }} class="text-bq-section text-bq-ink">{{ $title }}</{{ $level }}>
        @if ($description)<p class="text-bq-small text-bq-text-muted">{{ $description }}</p>@endif
    </div>
    @isset($aside)<div class="flex shrink-0 flex-wrap items-center gap-2">{{ $aside }}</div>@endisset
</div>
