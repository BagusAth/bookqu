{{--
    One booking in a list: time, service picture, customer, service, amount and status. The whole row opens the
    booking in the dock and stays marked while it is open. On a phone it is a card with the time on the right.
    Slots: `selection` (a checkbox before the row) and `action` (what the member can do right here).
--}}
@props(['panel', 'time', 'date' => null, 'picture', 'customer', 'service', 'detail' => null, 'status', 'tone' => 'neutral', 'note' => null, 'amount' => null, 'muted' => false])

@php [$start, $end] = array_pad(preg_split('/\s*–\s*/u', str_replace(':', '.', $time), 2), 2, null); @endphp

<li data-dock-row="{{ $panel }}" {{ $attributes->class(['bq-entry', 'bq-entry-muted' => $muted]) }}>
    @isset($selection)<span class="bq-entry-pick">{{ $selection }}</span>@endisset
    <button type="button" data-booking-panel-url="{{ $panel }}" x-on:click="$dispatch('open-booking-panel', { url: $el.dataset.bookingPanelUrl, trigger: $el })" class="bq-entry-main">
        <span class="bq-entry-time">
            <span class="bq-num block font-bq-display text-bq-figure-medium font-bold text-bq-ink">{{ $start }}</span>
            <span class="bq-num block text-bq-small text-bq-text-muted">{{ $date ?? ($end ? 'sampai '.$end : '') }}</span>
        </span>
        <x-ui.service-image :src="$picture" class="size-13 rounded-bq-control" />
        <span class="min-w-0">
            <span class="block font-bold break-words text-bq-ink">{{ $customer }}</span>
            <span class="line-clamp-2 text-bq-small break-words text-bq-text-muted" title="{{ $service }}">{{ $service }}{{ $detail ? ', '.$detail : '' }}</span>
        </span>
        <span class="bq-entry-state">
            @if ($amount !== null)<span class="bq-num block font-bold text-bq-ink">{{ $amount }}</span>@endif
            <x-ui.status-dot :tone="$tone" class="text-bq-small">{{ $status }}</x-ui.status-dot>
            @if ($note)<span class="block text-bq-small text-bq-warning">{{ $note }}</span>@endif
        </span>
    </button>
    @isset($action)<div class="bq-entry-action">{{ $action }}</div>@endisset
</li>
