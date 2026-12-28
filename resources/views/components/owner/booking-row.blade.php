{{--
    One booking in a list: time, customer, service, amount and status. The whole row opens the
    booking in the dock and stays marked while it is open. On a phone it is a card with the time on the right; `always` shows the date there too.
    Slots: `selection` (a checkbox before the row) and `action` (what the member can do right here).
--}}
@props(['panel', 'time', 'date' => null, 'always' => false, 'people' => null, 'picture', 'customer', 'service', 'detail' => null, 'status', 'tone' => 'neutral', 'note' => null, 'reason' => null, 'amount' => null, 'due' => false, 'muted' => false])

@php
    [$start, $end] = array_pad(preg_split('/\s*–\s*/u', str_replace(':', '.', $time), 2), 2, null);
    // The same colours as the calendar blocks: teal is confirmed, grey is done.
    $dot = match ($tone) {
        'brand' => 'bg-bq-data',
        'warning' => 'bg-bq-warning-dot',
        'danger' => 'bg-bq-danger',
        default => 'bg-bq-disabled',
    };
@endphp

<li data-dock-row="{{ $panel }}" {{ $attributes->class(['bq-entry', 'bq-entry-muted' => $muted]) }}>
    @isset($selection)<span class="bq-entry-pick">{{ $selection }}</span>@endisset
    <button type="button" data-booking-panel-url="{{ $panel }}" x-on:click="$dispatch('open-booking-panel', { url: $el.dataset.bookingPanelUrl, trigger: $el })" class="bq-entry-main bq-entry-booking">
        <span class="bq-entry-time">
            <span class="bq-num block font-bq-display text-bq-figure-medium font-bold text-bq-ink">{{ $start }}</span>
            <span @class(['bq-num text-bq-small text-bq-text-muted', 'block' => $always, 'hidden md:block' => ! $always])>{{ $date }}</span>
            @if (! $always && $end)<span class="bq-num block text-bq-small text-bq-text-muted md:hidden">sampai {{ $end }}</span>@endif
        </span>
        <x-ui.service-image :src="$picture" class="size-13 rounded-bq-control md:@min-[35rem]/page:size-11" />
        <span class="bq-entry-person-cell min-w-0">
            <span class="block font-bold break-words text-bq-ink">{{ $customer }}</span>
            @if ($people)<span class="hidden text-bq-small text-bq-text-muted md:@min-[35rem]/page:block">{{ $people }}</span>@endif
            <span class="line-clamp-2 text-bq-small break-words text-bq-text-muted md:@min-[35rem]/page:hidden" title="{{ $service }}">{{ implode(', ', array_filter([$service, $people, $detail])) }}</span>
        </span>
        <span class="hidden min-w-0 md:@min-[35rem]/page:block">
            <span class="line-clamp-2 break-words text-bq-ink" title="{{ $service }}">{{ $service }}</span>
            @if ($detail)<span class="line-clamp-1 text-bq-small text-bq-text-muted" title="{{ $detail }}">{{ $detail }}</span>@endif
        </span>
        <span class="bq-entry-state">
            @if ($due)<span class="block text-bq-small text-bq-text-muted">Harus dibayar</span>@endif
            @if ($amount !== null)<span class="bq-num block font-bold text-bq-ink">{{ $amount }}</span>@endif
            <span class="inline-flex items-center gap-2 text-bq-small"><span aria-hidden="true" class="size-2 shrink-0 rounded-full {{ $dot }}"></span>{{ $status }}</span>
            @if ($reason)<span class="line-clamp-2 text-bq-small text-bq-text-muted" title="{{ $reason }}">{{ $reason }}</span>@endif
            @if ($note)<span class="block text-bq-small text-bq-warning">{{ $note }}</span>@endif
        </span>
    </button>
    @isset($action)<div {{ $action->attributes->class('bq-entry-action') }}>{{ $action }}</div>@endisset
</li>
