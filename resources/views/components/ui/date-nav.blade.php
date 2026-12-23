{{-- Date navigation (BQ-162, prototype ui.tglNav): ‹ Hari ini › and the period label. --}}
@props(['label', 'previous', 'next', 'today' => null])

<div {{ $attributes->class('bq-date-nav') }}>
    <a href="{{ $previous }}" class="bq-btn bq-btn-secondary bq-btn-icon" aria-label="Sebelumnya" title="Sebelumnya (panah kiri)" data-shortcut="arrowleft"><x-owner.icon name="chevron-left" class="size-4.5" /></a>
    @if ($today)<a href="{{ $today }}" class="bq-btn bq-btn-secondary" title="Hari ini (T)" data-shortcut="t">Hari ini</a>@endif
    <a href="{{ $next }}" class="bq-btn bq-btn-secondary bq-btn-icon" aria-label="Berikutnya" title="Berikutnya (panah kanan)" data-shortcut="arrowright"><x-owner.icon name="chevron-right" class="size-4.5" /></a>
    <b>{{ $label }}</b>
</div>
