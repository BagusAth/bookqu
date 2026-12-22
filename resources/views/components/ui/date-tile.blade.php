{{-- A date as a small calendar leaf: big day number over the short month. --}}
@props(['day', 'month', 'muted' => false])

<span {{ $attributes->class(['grid size-13 shrink-0 place-content-center rounded-bq-control text-center leading-none', $muted ? 'bg-bq-background text-bq-text-muted' : 'bg-bq-primary-light text-bq-primary']) }}>
    <b class="font-bq-display text-bq-figure-small leading-none">{{ $day }}</b><span class="mt-0.5 text-bq-small font-semibold">{{ $month }}</span>
</span>
