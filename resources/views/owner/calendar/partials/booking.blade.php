{{-- A booking as a coloured card (phone list, and bookings outside a slot). --}}
<button type="button" class="bq-block !flex !h-auto items-center !gap-3 !p-2.5 {{ $blockTone($booking, $running ?? false) }}" data-booking-panel-url="{{ $booking['url'] }}"
    x-on:click="$dispatch('open-booking-panel', { url: $el.dataset.bookingPanelUrl, trigger: $el })">
    <x-ui.service-image :src="$booking['picture']" class="size-11 rounded-bq-small" />
    <span class="grid min-w-0 flex-1 gap-0.5">
        <b class="text-bq-body !whitespace-normal">{{ $booking['customer'] }}</b>
        <span title="{{ $booking['service'] }}">{{ $booking['service'] }}{{ $booking['staff'] ? ', '.$booking['staff'] : '' }}</span>
        <span>{{ $booking['statusLabel'] }}</span>
    </span>
</button>
