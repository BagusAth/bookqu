{{--
    Scrollable date strip with snap (design A §6, §7.2). Dates are prepared by the server:
    ['date' => 'Y-m-d', 'label' => 'Sen, 23 Nov', 'is_available' => bool, 'filled_percent' => ?int (thin line: how full)]. Dates with sessions are bright. Selection is Alpine state
    (`selectedDate`, `selectDate()`); availability is never decided here. A date without sessions stays selectable
    (muted, `data-empty`) so the page can show the empty-day state and the nearest date with sessions (spec §7.2).
    `heading` and `calendarSheet` (a sheet id) add the month title and the "Kalender" button above the strip.
--}}
@props(['dates', 'currentDate' => null, 'label' => 'Pilih tanggal', 'heading' => null, 'calendarSheet' => null])

@if ($heading || $calendarSheet)
    <div class="flex items-center justify-between gap-3 pb-2.5">
        @if ($heading)
            <h2 class="text-[17px] font-bold">{{ $heading }}</h2>
        @endif
        @if ($calendarSheet)
            <button type="button" class="sf-btn-secondary px-3 text-[13px]"
                x-on:click="$dispatch('open-dialog', { id: @js($calendarSheet), trigger: $el })">
                <x-customer.icon name="calendar" :size="16" :stroke="2" />
                Kalender
            </button>
        @endif
    </div>
@endif

<div role="group" aria-label="{{ $label }}" x-ref="dateStrip" {{ $attributes->class('sf-scroll-row relative max-w-full gap-1 p-1') }}>
    @foreach ($dates as $day)
        @php
            $date = \Illuminate\Support\Carbon::parse($day['date'])->locale('id');
            $isCurrent = $currentDate === $day['date'];
        @endphp
        <button type="button" @unless ($day['is_available']) data-empty @endunless
            x-on:click="selectDate(@js($day['date']))"
            aria-pressed="false"
            x-bind:aria-pressed="(selectedDate === @js($day['date'])).toString()"
            aria-label="{{ $day['label'] ?? $date->translatedFormat('l, j F') }}{{ $day['is_available'] ? '' : ', tidak ada sesi' }}{{ ($day['filled_percent'] ?? null) !== null ? ', terisi '.$day['filled_percent'].' persen' : '' }}"
            @if ($isCurrent) aria-current="date" @endif
            class="sf-tile sf-date min-h-[72px] min-w-[54px] shrink-0 gap-0.5 px-2">
            <span class="text-xs font-semibold">{{ $date->translatedFormat('D') }}</span>
            <span class="sf-num text-xl leading-6">{{ $date->format('j') }}</span>
            @if (($day['filled_percent'] ?? null) !== null)
                <span class="sf-fill mt-1" aria-hidden="true"><span style="width: {{ $day['filled_percent'] }}%"></span></span>
            @endif
            @if ($isCurrent)
                <span class="sf-tile-note whitespace-nowrap"><span class="sr-only">Jadwal saat ini</span><span aria-hidden="true">Saat ini</span></span>
            @endif
        </button>
    @endforeach
</div>
