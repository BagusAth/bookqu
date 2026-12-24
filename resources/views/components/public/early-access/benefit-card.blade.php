{{-- Early access benefit (BQ-175). Render inside a <ul>; `icon` is an x-owner.icon name. --}}
@props([
    'icon',
    'title',
])

<li {{ $attributes->class('rounded-bq-panel bg-bq-surface p-5 shadow-bq-card') }}>
    <span class="grid size-11 place-items-center rounded-bq-control bg-bq-primary-light text-bq-primary"><x-owner.icon :name="$icon" class="size-5" /></span>
    <h3 class="mt-3 text-lg font-bold">{{ $title }}</h3>
    <p class="mt-0.5 text-bq-form text-bq-text-muted">{{ $slot }}</p>
</li>
