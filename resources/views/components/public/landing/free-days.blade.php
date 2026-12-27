{{-- The free Premium days one after another, and the plan that follows them. They fill up as the page scrolls. Stands on a tint. --}}
@props(['days'])

<div role="img" aria-label="Hari 1 sampai {{ $days }} memakai Premium, mulai hari ke-{{ $days + 1 }} memakai Basic yang tetap gratis" {{ $attributes->class('lp-days bq-num') }} style="--days: {{ $days }}">
    @foreach (range(1, $days) as $day)
        <span style="--order: {{ $day }}" class="lp-day-stub">{{ $day }}</span>
    @endforeach
    <span class="lp-day-stub lp-day-after">Hari ke-{{ $days + 1 }}: Basic, gratis</span>
</div>
