{{-- Date navigation (BQ-162, prototype ui.tglNav): ‹ Hari ini › and the period label. --}}
@props(['label', 'previous', 'next', 'today' => null])

<div {{ $attributes->class('bq-date-nav') }}>
    <a href="{{ $previous }}" class="bq-btn bq-btn-secondary bq-btn-icon" aria-label="Sebelumnya"><x-owner.icon name="chevron-left" class="size-4.5" /></a>
    @if ($today)<a href="{{ $today }}" class="bq-btn bq-btn-secondary">Hari ini</a>@endif
    <a href="{{ $next }}" class="bq-btn bq-btn-secondary bq-btn-icon" aria-label="Berikutnya"><x-owner.icon name="chevron-right" class="size-4.5" /></a>
    <b>{{ $label }}</b>
</div>
