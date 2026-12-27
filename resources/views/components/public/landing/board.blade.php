{{--
    Example of the owner's board of today, drawn with the same shapes as Beranda: one row per service, time from
    left to right. A narrow place shows 12.00 to 19.00, a wide one the whole day. The example data adds up: 9 bookings
    (4 done, 1 running, 3 confirmed, 1 waiting); the 8 paid ones make Rp2.100.000 and the waiting one Rp500.000.
--}}
@props(['figures' => true])

@php
    $rows = [
        ['picture' => 'foto', 'name' => 'Studio foto', 'bars' => [['Arif', 9, 1, 'done'], ['Ina', 11, 1, 'done'], ['Deni', 13, 1, 'now'], ['Eka', 16, 1, 'confirmed']]],
        ['picture' => 'podcast', 'name' => 'Podcast 4 orang', 'bars' => [['Kiki', 10, 2, 'done'], ['Rini', 14, 2, 'confirmed', 'new']]],
        ['picture' => 'wisuda', 'name' => 'Foto wisuda', 'bars' => [['Tari', 15, 1.5, 'waiting']]],
        ['picture' => 'video', 'name' => 'Green screen', 'bars' => [['Putra', 9, 2, 'done'], ['Lukman', 17, 2, 'confirmed']]],
    ];
    $shapes = [
        'done' => 'bg-bq-surface-2 text-bq-text-muted shadow-[inset_4px_0_0_var(--color-bq-disabled)]',
        'now' => 'z-1 bg-bq-accent text-bq-ink',
        'confirmed' => 'bg-bq-data-bg text-bq-ink shadow-[inset_4px_0_0_var(--color-bq-data)]',
        'waiting' => 'border-2 border-dashed border-bq-warning-dot bg-bq-surface text-bq-ink',
    ];
    $summary = [['Uang masuk hari ini', 'Rp2.100.000', '8 booking lunas'], ['Menunggu bayar', 'Rp500.000', 'Tari, Foto wisuda'], ['Berikutnya', '14.00', 'Rini, Podcast 4 orang']];
@endphp

<div role="img" aria-label="Contoh tampilan papan jadwal BookQu: 9 booking hari ini di empat layanan, satu sedang berlangsung dan satu menunggu bayar"
    {{ $attributes->class('@container rounded-[24px] bg-bq-surface text-bq-ink') }}>
    <div class="flex items-center justify-between gap-3 px-4 pt-4 @2xl:px-6 @2xl:pt-5">
        <div class="min-w-0">
            <p class="text-bq-section">9 booking hari ini</p>
            <p class="text-bq-small text-bq-text-muted">1 sedang berlangsung</p>
        </div>
        <span class="shrink-0 rounded-full border border-bq-border-strong px-3 py-1 text-bq-small font-semibold text-bq-text-muted">Contoh tampilan</span>
    </div>

    <div class="mx-2 mt-3 mb-2 rounded-bq-panel bg-bq-data-soft p-2.5 [--board-from:12] [--board-hours:7] [--board-label:46px] @2xl:mx-3 @2xl:mb-3 @2xl:p-4 @2xl:[--board-from:9] @2xl:[--board-hours:10] @2xl:[--board-label:176px]">
        <div class="relative grid gap-2">
            <div class="relative ml-(--board-label) h-5 text-bq-small text-bq-text-muted">
                @foreach ([9, 11, 13, 15, 17, 19] as $hour)
                    <span @class(['bq-num absolute', 'hidden @2xl:block' => $hour < 13, '-translate-x-1/2' => $hour > 9 && $hour < 19, '-translate-x-full' => $hour === 19])
                        style="left: calc(({{ $hour }} - var(--board-from)) / var(--board-hours) * 100%)">{{ sprintf('%02d.00', $hour) }}</span>
                @endforeach
            </div>
            @foreach ($rows as $row)
                <div class="grid grid-cols-[36px_minmax(0,1fr)] items-center gap-x-2.5 @2xl:grid-cols-[36px_120px_minmax(0,1fr)]">
                    <img src="{{ asset('images/layanan/'.$row['picture'].'.svg') }}" alt="" class="row-span-2 size-9 rounded-[10px] object-cover @2xl:row-span-1">
                    <span class="relative z-1 w-fit max-w-full truncate bg-bq-data-soft pr-1 text-xs font-semibold @2xl:text-bq-small">{{ $row['name'] }}</span>
                    <div class="relative h-10 overflow-hidden rounded-bq-control bg-bq-surface @2xl:h-11">
                        @foreach ($row['bars'] as $bar)
                            <span @class(['absolute inset-y-[3px] items-center gap-1 rounded-[10px] text-bq-small font-bold', 'px-1.5 @2xl:pr-2 @2xl:pl-3' => $bar[2] > 1, 'justify-center px-0.5' => $bar[2] === 1, $shapes[$bar[3]], 'hidden @2xl:flex' => $bar[3] === 'done', 'flex' => $bar[3] !== 'done', 'pl-2.5' => $bar[3] === 'confirmed' && $bar[2] > 1, 'bq-board-new' => isset($bar[4])])
                                style="left: calc(({{ $bar[1] }} - var(--board-from)) / var(--board-hours) * 100%); width: calc({{ $bar[2] }} / var(--board-hours) * 100%)">
                                @if ($bar[3] === 'done')<x-owner.icon name="check" :class="$bar[2] > 1 ? 'size-3.5 shrink-0' : 'hidden size-3.5 shrink-0 @3xl:block'" stroke-width="2.5" />@endif
                                <span class="truncate">{{ $bar[0] }}</span>
                                @isset($bar[4])<span class="ml-auto hidden rounded-md bg-bq-surface px-1.5 text-xs leading-5 text-bq-data-text @2xl:block">Baru</span>@endisset
                            </span>
                        @endforeach
                    </div>
                </div>
            @endforeach
            {{-- 13.20 --}}
            <span class="absolute top-6 bottom-0 left-(--board-label) right-0"><span class="absolute inset-y-0 w-0.5 rounded-full bg-bq-accent" style="left: calc((13.333 - var(--board-from)) / var(--board-hours) * 100%)"></span></span>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-bq-small">
            <span class="bq-num rounded-[9px] bg-bq-accent px-2.5 py-1 font-bold">13.20 sekarang</span>
            @foreach (['4 selesai' => 'bg-bq-surface-2 shadow-[inset_4px_0_0_var(--color-bq-disabled)]', '3 terkonfirmasi' => 'bg-bq-data-bg shadow-[inset_4px_0_0_var(--color-bq-data)]', '1 menunggu bayar' => 'border-[1.5px] border-dashed border-bq-warning-dot bg-bq-surface'] as $label => $swatch)
                <span class="inline-flex items-center gap-2"><span class="h-3.5 w-5 rounded-[5px] {{ $swatch }}"></span>{{ $label }}</span>
            @endforeach
        </div>
    </div>

    @if ($figures)
        <div class="grid grid-cols-2 gap-3 px-4 pt-1 pb-4 @2xl:grid-cols-3 @2xl:px-6 @2xl:pt-2 @2xl:pb-5">
            @foreach ($summary as [$label, $value, $note])
                <div @class(['min-w-0', 'hidden @2xl:block' => $loop->last])>
                    <p class="text-bq-small text-bq-text-muted">{{ $label }}</p>
                    <p @class(['bq-num font-bq-display text-bq-figure-medium font-bold @2xl:text-bq-figure-small', 'text-bq-data-text' => $loop->first])>{{ $value }}</p>
                    <p class="truncate text-bq-small text-bq-text-muted">{{ $note }}</p>
                </div>
            @endforeach
        </div>
    @endif
</div>
