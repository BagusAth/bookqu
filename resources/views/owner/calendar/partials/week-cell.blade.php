{{-- One service on one day, opened: every booking with its name, and the free hours to record one in. --}}
<ul class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,13rem),1fr))] gap-2">
    @foreach ($cell['items'] as $item)
        @if ($booking = $item['booking'])
            @php $status = match ($booking['state']) { 'paid', 'done' => null, 'now' => 'Berlangsung', default => $booking['statusLabel'] }; @endphp
            <li><button type="button" class="bq-block relative h-auto! min-h-13 py-2! {{ $blockTone($booking['state']) }}" title="{{ $booking['customer'] }}, {{ $booking['statusLabel'] }}"
                data-booking-panel-url="{{ $booking['url'] }}" x-on:click="$dispatch('open-booking-panel', { url: $el.dataset.bookingPanelUrl, trigger: $el })">
                <b class="tabular-nums">{{ str_replace(':', '.', $booking['range']) }}</b>
                <span class="whitespace-normal! font-semibold break-words text-bq-ink">{{ $booking['customer'] }}</span>
                @if ($booking['staff'] || $status)<span>{{ implode(', ', array_filter([$booking['staff'], $status])) }}</span>@endif
            </button></li>
        @else
            @php $slot = $item['slot']; $canOpen = $slot['walkIn'] || $slot['edit']; @endphp
            <li><{{ $canOpen ? 'button type=button' : 'span' }} class="bq-block h-auto! min-h-13 place-content-start! place-items-start! py-2! text-left! {{ $slot['closed'] ? 'bq-block-closed' : 'bq-block-free' }} {{ $canOpen ? '' : 'cursor-default' }}"
                @if ($canOpen) data-calendar-slot-id="{{ $slot['id'] }}" data-calendar-slot="{{ \Illuminate\Support\Js::encode($slot) }}" x-on:click="$dispatch('open-calendar-slot', { slot: JSON.parse($el.dataset.calendarSlot), trigger: $el })" @endif>
                <b class="tabular-nums">{{ str_replace(':', '.', $slot['time']) }}</b>
                <span>{{ $slot['closed'] ? 'Ditutup' : ($slot['walkIn'] ? 'Kosong, catat booking' : 'Kosong') }}</span>
            </{{ $canOpen ? 'button' : 'span' }}></li>
        @endif
    @endforeach
</ul>
