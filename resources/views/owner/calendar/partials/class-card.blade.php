{{-- Phone: one session several people share. How many places are taken, the names folded, and recording one more. --}}
<div class="bq-block cursor-default! h-auto! p-2.5! hover:brightness-100! {{ $blockTone($slot['blockState']) }}" data-calendar-class="{{ $slot['id'] }}">
    <div class="flex min-w-0 items-center gap-3">
        <x-ui.service-image :src="$slot['picture']" class="size-11 rounded-bq-small" />
        <span class="grid min-w-0 flex-1 gap-0.5">
            <b class="text-bq-body whitespace-normal! break-words">{{ $slot['service'] }}</b>
            <span class="whitespace-normal!">{{ str_replace(':', '.', $slot['time']) }}, {{ $slot['capacity'] }} peserta</span>
        </span>
        @if ($slot['walkIn'])<a href="{{ $slot['walkInUrl'] }}" class="bq-btn bq-btn-secondary shrink-0" aria-label="Catat booking {{ $slot['service'] }} pukul {{ str_replace(':', '.', $slot['start']) }}">Catat</a>@endif
    </div>
    <details class="group">
        <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 font-semibold"><x-owner.icon name="chevron-down" class="size-4.5 shrink-0 transition-transform group-open:rotate-180" />{{ count($slot['bookings']) }} booking</summary>
        <ul class="grid grid-cols-[minmax(0,1fr)] gap-1.5">
            @foreach ($slot['bookings'] as $booking)
                <li><button type="button" class="flex min-h-11 w-full cursor-pointer items-center justify-between gap-3 rounded-bq-small bg-bq-surface px-3 py-2 text-left text-bq-ink" data-booking-panel-url="{{ $booking['url'] }}"
                    x-on:click="$dispatch('open-booking-panel', { url: $el.dataset.bookingPanelUrl, trigger: $el })"><b class="min-w-0 whitespace-normal! break-words">{{ $booking['customer'] }}</b><span class="shrink-0">{{ $booking['statusLabel'] }}</span></button></li>
            @endforeach
        </ul>
    </details>
</div>
