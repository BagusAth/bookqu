{{-- Minggu: seven days on one time scale, with the free hours beside the bookings. Where seven columns do not fit it is a list per day. --}}
@php
    $dayUrl = fn (string $dayKey): string => route('owner.calendar', ['view' => 'day', 'date' => $dayKey] + $filters);
    $dot = fn (string $time): string => str_replace(':', '.', $time);
    // Short sessions need a taller hour to stay readable.
    $hour = $weekGrid['shortest'] < 45 ? 76 : 46;
    $at = fn (array $block): string => 'top:'.round($block['offset'] / 60 * $hour + 1).'px;height:'.max(22, round($block['length'] / 60 * $hour) - 3).'px;';
    $lane = fn (array $block): string => ($block['beside'] ? '--bq-week-room:var(--bq-week-offer);' : '').'--bq-week-lane:'.$block['lane'].';--bq-week-lanes:'.$block['lanes'].';';
    $tall = fn (array $block): float => $block['length'] / 60 * $hour;
    $headNote = fn (string $dayKey, array $day): string => match (true) {
        $day['closed'] !== null => 'Tutup',
        $day['total'] === 0 => 'Belum ada jam',
        $dayKey < $today => $day['booked'].' booking',
        default => $day['free'].' jam kosong',
    };
@endphp
<section class="bq-panel bq-week overflow-clip p-0 @max-2xl/page:hidden" aria-label="Minggu ini per jam" style="--bq-week-height: {{ $weekGrid['minutes'] / 60 * $hour }}px; --bq-week-hour: {{ $hour }}px">
    <div class="bq-week-row sticky top-bq-topbar z-20 bg-bq-surface-2">
        <span></span>
        @foreach ($days as $dayKey => $day)
            @php $isToday = $dayKey === $today; @endphp
            <a href="{{ $dayUrl($dayKey) }}" aria-label="{{ $day['label'] }}, {{ $headNote($dayKey, $day) }}, lihat harinya" title="{{ $day['label'] }}{{ $day['closed'] !== null ? ', tutup: '.$day['closed'] : ($day['total'] ? ', '.$day['occupancy'].'% terisi' : '') }}" @if ($isToday) aria-current="date" @endif
                @class(['min-w-0 border-b border-l border-bq-border px-2.5 py-3 leading-tight hover:text-bq-primary', 'bg-bq-primary-light' => $isToday])>
                <span @class(['block truncate text-bq-ink', 'font-bold' => $isToday])>{{ $isToday ? 'Hari ini' : \Illuminate\Support\Str::substr($day['label'], 0, 3) }}</span>
                <b @class(['block font-bq-display text-[1.625rem] leading-7.5', 'text-bq-primary' => $isToday, 'text-bq-ink' => ! $isToday])>{{ $day['number'] }}</b>
                <span class="block truncate text-bq-small text-bq-text-muted">{{ $headNote($dayKey, $day) }}</span>
            </a>
        @endforeach
    </div>
    <div class="bq-week-row">
        <div aria-hidden="true" class="relative">
            @foreach ($weekGrid['hours'] as $line)
                @if ($line['offset'] > 0)<span class="absolute right-2 text-bq-small leading-4.5 text-bq-text-muted tabular-nums" style="top: {{ $line['offset'] / 60 * $hour - 9 }}px">{{ $line['label'] }}</span>@endif
            @endforeach
        </div>
        @foreach ($weekGrid['days'] as $dayKey => $grid)
            @php $day = $days[$dayKey]; $isToday = $dayKey === $today; @endphp
            <div @class(['bq-week-day', 'bq-week-today' => $isToday]) role="group" aria-label="{{ $day['label'] }}">
                @if ($day['closed'] !== null)
                    <div class="absolute inset-1 grid content-start rounded-bq-control bg-bq-surface-2 px-3 py-3 text-bq-small text-bq-text-muted">@if ($grid['sessions'] === [])<b class="text-bq-ink">Tutup</b>@endif @if ($grid['sessions'] === [] && $day['closed'] !== 'Tutup')<span class="line-clamp-4 break-words">{{ $day['closed'] }}</span>@endif</div>
                @endif
                @if ($isToday && $weekGrid['nowOffset'] !== null)
                    <span class="bq-week-now" style="top: {{ round($weekGrid['nowOffset'] / 60 * $hour) }}px"><span class="sr-only">Sekarang {{ $dot($todayTime) }}</span></span>
                @endif
                @foreach ($grid['sessions'] as $slot)
                    @php
                        $booking = $slot['bookings'][0];
                        $many = count($slot['bookings']) > 1;
                        $about = $dot($slot['time']).', '.collect($slot['bookings'])->pluck('customer')->take(5)->implode(', ').', '.$slot['service'].($booking['staff'] && ! $many ? ', '.$booking['staff'] : '').', '.($many ? $slot['capacity'].' peserta' : $booking['statusLabel']);
                    @endphp
                    <button type="button" class="bq-block bq-week-session {{ $blockTone($booking, $slot['running']) }}" @if ($slot['lanes'] > 1) data-shared @endif style="{{ $at($slot) }}{{ $lane($slot) }}" title="{{ $about }}" aria-label="{{ $day['label'] }}, {{ $about }}"
                        @if ($many) data-calendar-slot-id="{{ $slot['id'] }}" data-calendar-slot="{{ \Illuminate\Support\Js::encode($slot) }}" x-on:click="$dispatch('open-calendar-slot', { slot: JSON.parse($el.dataset.calendarSlot), trigger: $el })"
                        @else data-booking-panel-url="{{ $booking['url'] }}" x-on:click="$dispatch('open-booking-panel', { url: $el.dataset.bookingPanelUrl, trigger: $el })" @endif>
                        <b class="tabular-nums">{{ $dot($slot['start']) }}</b>
                        <span class="font-semibold text-bq-ink">{{ $many ? count($slot['bookings']).' booking' : $booking['customer'] }}</span>
                        @if ($tall($slot) >= 60)<span>{{ $slot['service'] }}</span>@endif
                        @if ($booking['staff'] && ! $many && $tall($slot) >= 78)<span>{{ $booking['staff'] }}</span>@endif
                    </button>
                @endforeach
                @foreach ($grid['more'] as $more)
                    <a href="{{ $dayUrl($dayKey) }}" class="bq-block bq-week-session bq-week-more" style="{{ $at($more) }}{{ $lane($more) }}" aria-label="{{ $more['count'] }} booking lagi, {{ $day['label'] }}, lihat harinya" title="{{ $more['count'] }} booking lagi, lihat harinya"><b>+{{ $more['count'] }}</b><span>booking</span></a>
                @endforeach
                @foreach ($grid['offers'] as $slot)
                    @php $about = ($slot['closed'] ? 'Slot tertutup' : 'Slot kosong').', '.$slot['service'].', '.$day['label'].' '.$dot($slot['time']).($slot['also'] ? ', dan '.$slot['also'].' lainnya' : ''); @endphp
                    @if ($slot['walkIn'] || $slot['edit'])
                        <button type="button" class="bq-week-offer {{ $slot['closed'] ? 'bq-block-closed' : '' }}" @if ($slot['beside']) data-beside @endif style="{{ $at($slot) }}" title="{{ $about }}" aria-label="{{ $about }}"
                            data-calendar-slot-id="{{ $slot['id'] }}" data-calendar-slot="{{ \Illuminate\Support\Js::encode($slot) }}"
                            x-on:click="$dispatch('open-calendar-slot', { slot: JSON.parse($el.dataset.calendarSlot), trigger: $el })"><x-owner.icon :name="$slot['closed'] ? 'lock' : 'plus'" class="size-4" /></button>
                    @else
                        <span class="bq-week-offer cursor-default" @if ($slot['beside']) data-beside @endif style="{{ $at($slot) }}" title="{{ $about }}"><span class="sr-only">{{ $about }}</span></span>
                    @endif
                @endforeach
            </div>
        @endforeach
    </div>
    @if ($weekGrid['hasOutside'])
        {{-- Cancelled bookings gave their hour back, so they stand under the day. --}}
        <div class="bq-week-row border-t border-bq-border bg-bq-background">
            <span class="grid place-items-center text-bq-text-muted" title="Dibatalkan atau tanpa slot"><x-owner.icon name="undo" class="size-4" /><span class="sr-only">Dibatalkan atau tanpa slot</span></span>
            @foreach ($weekGrid['days'] as $dayKey => $grid)
                <div class="min-w-0 border-l border-bq-border p-1.25">
                    <ul class="grid gap-1.25">
                        @foreach ($grid['outside'] as $booking)
                            <li><button type="button" class="bq-block relative h-auto! {{ $blockTone($booking) }}" title="{{ $booking['customer'] }}, {{ $booking['service'] }}, {{ $booking['statusLabel'] }}" data-booking-panel-url="{{ $booking['url'] }}"
                                x-on:click="$dispatch('open-booking-panel', { url: $el.dataset.bookingPanelUrl, trigger: $el })"><b class="tabular-nums">{{ $dot($booking['time']) }}<span class="sr-only">, {{ $booking['statusLabel'] }}</span></b><span>{{ $booking['customer'] }}</span></button></li>
                        @endforeach
                        @if ($grid['outsideMore'])<li><a class="grid min-h-8 place-items-center rounded-bq-small text-bq-small font-semibold text-bq-primary hover:bg-bq-primary-light pointer-coarse:min-h-11" href="{{ $dayUrl($dayKey) }}">+{{ $grid['outsideMore'] }} lagi</a></li>@endif
                    </ul>
                </div>
            @endforeach
        </div>
    @endif
</section>

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-3 @xl/page:grid-cols-2 @2xl/page:hidden">
    @foreach ($days as $dayKey => $day)
        @php $isToday = $dayKey === $today; @endphp
        <section class="bq-panel overflow-clip p-0" aria-label="{{ $day['label'] }}">
            <h3><a href="{{ $dayUrl($dayKey) }}" aria-label="{{ $day['label'] }}, {{ $headNote($dayKey, $day) }}, lihat harinya" @if ($isToday) aria-current="date" @endif @class(['flex min-h-14 items-center gap-3 px-4 py-2', 'bg-bq-primary-light' => $isToday, 'bg-bq-surface-2' => ! $isToday])>
                <b @class(['w-8 font-bq-display text-[1.625rem] leading-7.5', 'text-bq-primary' => $isToday, 'text-bq-ink' => ! $isToday])>{{ $day['number'] }}</b>
                <span class="min-w-0 flex-1 leading-tight"><b class="block text-bq-ink">{{ $isToday ? 'Hari ini' : strtok($day['label'], ',') }}</b><span class="block text-bq-small text-bq-text-muted">{{ $headNote($dayKey, $day) }}{{ $day['closed'] !== null && $day['closed'] !== 'Tutup' ? ', '.$day['closed'] : '' }}</span></span>
                <x-owner.icon name="chevron-right" class="size-4.5 shrink-0" />
            </a></h3>
            @if ($day['weekBookings'] !== [])
                <ul class="grid gap-1.5 p-2.5">
                    @foreach ($day['weekBookings'] as $booking)
                        <li><button type="button" class="bq-block relative h-auto! min-h-12 grid-cols-[3.5rem_minmax(0,1fr)] items-center gap-x-2! {{ $blockTone($booking, $booking['running']) }}" title="{{ $booking['customer'] }}, {{ $booking['service'] }}{{ $booking['staff'] ? ', '.$booking['staff'] : '' }}, {{ $booking['statusLabel'] }}"
                            data-booking-panel-url="{{ $booking['url'] }}" x-on:click="$dispatch('open-booking-panel', { url: $el.dataset.bookingPanelUrl, trigger: $el })">
                            <b class="tabular-nums">{{ $dot($booking['time']) }}</b>
                            <span class="grid min-w-0"><span class="font-semibold text-bq-ink">{{ $booking['customer'] }}</span><span>{{ $booking['service'] }}{{ $booking['staff'] ? ', '.$booking['staff'] : '' }}</span><span class="sr-only">{{ $booking['statusLabel'] }}</span></span>
                        </button></li>
                    @endforeach
                </ul>
            @elseif ($day['closed'] === null)
                <p class="px-4 py-3 text-bq-text-muted">Belum ada booking.</p>
            @endif
        </section>
    @endforeach
</div>
