{{-- One block of the day grid: a booking, a free hour to record one in, a closed or a past hour, or one that cannot be booked and why. --}}
@php
    $booking = $slot['bookings'][0] ?? null;
    $many = count($slot['bookings']) > 1;
    $start = str_replace(':', '.', $slot['start']);
    $time = str_replace(':', '.', $slot['time']);
    $title = $time.', '.($booking ? collect($slot['bookings'])->pluck('customer')->implode(', ').', '.$booking['statusLabel'] : ($slot['closed'] ? 'Ditutup' : ($slot['state'] === 'Tersedia' ? 'Kosong' : ($slot['reason'] ?? $slot['state'])))).', '.$slot['service'];
    $blocked = $slot['reason'] !== null;
    $slotData = \Illuminate\Support\Js::encode($slot);
@endphp
@if ($booking && ! $many)
    <button type="button" class="bq-block {{ $blockTone($booking, $slot['running']) }}" title="{{ $title }}" data-booking-panel-url="{{ $booking['url'] }}"
        x-on:click="$dispatch('open-booking-panel', { url: $el.dataset.bookingPanelUrl, trigger: $el })">
        <b>{{ $booking['customer'] }}</b>
        <span>{{ $slot['running'] && $booking['status'] === 'paid' ? 'Berlangsung' : $booking['statusLabel'] }}{{ $slot['capacity'] !== null && $booking['status'] !== 'pending' ? ', '.$slot['capacity'].' peserta' : '' }}{{ $booking['staff'] ? ', '.$booking['staff'] : '' }}</span>
    </button>
@elseif ($booking || $slot['walkIn'] || $slot['edit'])
    <button type="button" class="bq-block {{ $booking ? $blockTone($booking, $slot['running']) : ($slot['closed'] ? 'bq-block-closed' : ($blocked ? 'bq-block-blocked' : 'bq-block-free')) }}" title="{{ $title }}"
        aria-label="{{ $booking ? $title : ($slot['closed'] ? 'Kelola slot tertutup' : ($blocked ? 'Tidak bisa dipesan, '.mb_strtolower($slot['reason']) : 'Slot kosong')).', '.$slot['service'].', '.$time }}"
        data-calendar-slot-id="{{ $slot['id'] }}" data-calendar-slot="{{ $slotData }}"
        x-on:click="$dispatch('open-calendar-slot', { slot: JSON.parse($el.dataset.calendarSlot), trigger: $el })">
        @if ($booking)
            <b>{{ count($slot['bookings']) }} booking</b>
            <span>{{ $slot['capacity'] !== null ? $slot['capacity'].' peserta' : $booking['customer'] }}</span>
        @elseif ($slot['closed'])
            <span>Ditutup</span>
        @elseif ($blocked)
            <span>{{ $slot['reason'] }}</span>
        @else
            <span class="inline-flex items-center gap-1.5 font-semibold">@if ($slot['walkIn'])<x-owner.icon name="plus" class="size-4" />Catat @else Kelola @endif</span>
        @endif
    </button>
@else
    <span class="bq-block {{ $slot['closed'] ? 'bq-block-closed' : ($blocked ? 'bq-block-blocked cursor-default' : 'bq-block-past') }}" title="{{ $title }}"><span>{{ $slot['closed'] ? 'Ditutup' : ($slot['state'] === 'Terlewat' ? 'Lewat' : ($slot['reason'] ?? $slot['state'])) }}</span></span>
@endif
