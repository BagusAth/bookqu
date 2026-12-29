{{-- One class on one day in the matrix: every hour somebody booked with its seats, and how many hours are still empty. While slots are being chosen the empty hours stand here to tick. --}}
@php $taken = array_values(array_filter($slots, $isTaken)); $rest = $restNote($slots, $day); $limit = \App\Actions\Schedule\GetSlotMatrix::SLOTS_PER_DAY; @endphp
<ul class="grid grid-cols-[minmax(0,1fr)] gap-1.25">
    @foreach (array_slice($taken, 0, $limit) as $slot)
        <li><button type="button" @class(['bq-class-slot', 'bg-bq-surface-2' => $isOver($slot), 'bg-bq-data-soft' => ! $isOver($slot)]) title="{{ $about = $row['name'].', '.$day['full'].' '.$slot['time'].', '.$slot['label'].', '.$slot['price'].', '.$slot['capacity'].' peserta' }}" aria-label="{{ $about }}"
            data-calendar-slot-id="{{ $slot['id'] }}" data-calendar-slot="{{ \Illuminate\Support\Js::encode($slot['dock']) }}" x-on:click="$dispatch('open-calendar-slot', { slot: JSON.parse($el.dataset.calendarSlot), trigger: $el })">
            <span class="flex flex-wrap items-baseline justify-between gap-x-1.5"><b class="bq-num font-bq-display text-bq-section leading-5">{{ $slot['start'] }}</b><span class="text-bq-small">{{ $seatWord($slot) }}</span></span>
            <x-ui.seats small :taken="$slot['seats'][0]" :capacity="$slot['seats'][1]" :past="$isOver($slot)" class="mt-1.25" />
        </button></li>
    @endforeach
    @if (count($taken) > $limit || $rest !== '')
        <li><a href="{{ $serviceUrl($row['id']) }}" class="grid min-h-7 content-center rounded-bq-tiny px-1 text-bq-small font-semibold text-bq-primary hover:bg-bq-primary-light pointer-coarse:min-h-11" aria-label="{{ $row['name'] }}, {{ $day['full'] }}{{ count($taken) > $limit ? ', '.(count($taken) - $limit).' jam terisi lagi' : '' }}{{ $rest !== '' ? ', '.mb_strtolower($rest) : '' }}">
            @if (count($taken) > $limit)<span class="block">+{{ count($taken) - $limit }} terisi lagi</span>@endif
            @if ($rest !== '')<span @class(['block', 'font-normal text-bq-text-muted' => ! str_ends_with($rest, 'jam kosong')])>{{ $rest }}</span>@endif
        </a></li>
    @endif
</ul>
@if ($free = array_filter($slots, fn (array $slot): bool => $slot['selectable']))
    <ul class="bq-class-ticks">
        @foreach ($free as $slot)
            <li class="relative min-h-8.5 pointer-coarse:min-h-11"><label class="bq-slot-tick"><input type="checkbox" name="slot_ids[]" form="selected-slots" value="{{ $slot['id'] }}" x-model="picked" class="size-4 accent-bq-primary focus-visible:outline-none" aria-label="Pilih {{ $row['name'] }}, {{ $day['full'] }} {{ $slot['time'] }}">{{ $slot['start'] }}</label></li>
        @endforeach
    </ul>
@endif
