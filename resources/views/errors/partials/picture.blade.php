{{-- One calm picture for every owner error: a calendar page with a sign for what happened. `sign`: lock, search or clock. --}}
<svg viewBox="0 0 240 190" fill="none" aria-hidden="true" class="w-full max-w-60">
    <circle cx="120" cy="96" r="88" class="fill-bq-primary-light" />
    <circle cx="120" cy="96" r="88" class="stroke-bq-primary-border" stroke-width="1.5" stroke-dasharray="3 7" />
    <rect x="52" y="42" width="128" height="116" rx="18" class="fill-bq-surface stroke-bq-primary-border" stroke-width="2" />
    <path d="M52 74h128" class="stroke-bq-primary-border" stroke-width="2" />
    <path d="M84 32v20M148 32v20" class="stroke-bq-primary" stroke-width="5" stroke-linecap="round" />
    @foreach ([[68, 88], [94, 88], [120, 88], [146, 88], [68, 112], [94, 112], [68, 136], [94, 136]] as [$x, $y])
        <rect x="{{ $x }}" y="{{ $y }}" width="18" height="14" rx="5" @class(['fill-bq-heat-2' => $loop->index === 5, 'fill-bq-surface-2' => $loop->index !== 5]) />
    @endforeach
    <circle cx="164" cy="138" r="32" class="fill-bq-surface stroke-bq-primary-border" stroke-width="2" />
    @if ($sign === 'lock')
        <rect x="150" y="134" width="28" height="21" rx="5" class="fill-bq-primary-light stroke-bq-primary" stroke-width="3" />
        <path d="M156 134v-6a8 8 0 0 1 16 0v6" class="stroke-bq-primary" stroke-width="3" />
    @elseif ($sign === 'clock')
        <circle cx="164" cy="138" r="16" class="fill-bq-primary-light stroke-bq-primary" stroke-width="3" />
        <path d="M164 129v9l6 4" class="stroke-bq-primary" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
    @else
        <circle cx="161" cy="135" r="12" class="fill-bq-primary-light stroke-bq-primary" stroke-width="3" />
        <path d="m170 144 9 9" class="stroke-bq-primary" stroke-width="4" stroke-linecap="round" />
    @endif
</svg>
