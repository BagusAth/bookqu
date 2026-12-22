{{-- The rings drawn behind an icon in empty states, result screens and confirm dialogs (Variation 4). --}}
@props(['icon', 'tone' => 'brand'])

@php
    [$ring, $disc, $tile] = match ($tone) {
        'danger' => ['border-bq-danger-border', 'bg-bq-danger-bg', 'bg-bq-danger text-white'],
        'success' => ['border-bq-success-border', 'bg-bq-success-bg', 'bg-bq-success text-white'],
        'warning' => ['border-bq-warning-border', 'bg-bq-accent-bg', 'bg-bq-accent text-bq-ink'],
        default => ['border-bq-primary-border', 'bg-bq-primary-light', 'bg-bq-primary text-white'],
    };
@endphp

<span aria-hidden="true" {{ $attributes->class("relative grid size-28 shrink-0 place-items-center rounded-full border {$ring}") }}>
    <span class="grid size-20 place-items-center rounded-full border {{ $ring }} {{ $disc }}">
        <span class="grid size-11 place-items-center rounded-bq-control {{ $tile }}"><x-owner.icon :name="$icon" class="size-5.5" /></span>
    </span>
</span>
