{{--
    How full each hour of the week is, in percent of the seats on offer. `map` is `heatmap` from GetReportOccupancy: an hour
    without a slot stays empty, an hour whose slots are still to come shows a dash, and the quietest hour has the violet edge
    of the promo it suggests. The five shades are relative to the fullest hour of the period, so a calm month still shows its
    pattern; the legend says what the darkest one stands for. Rows are days (`by-day`) or hours.
--}}
@props(['map', 'byDay' => false])

@php
    $rows = $byDay ? $map['days'] : collect($map['hours'])->mapWithKeys(fn (int $hour): array => [$hour => sprintf('%02d.00', $hour)])->all();
    $columns = $byDay ? collect($map['hours'])->mapWithKeys(fn (int $hour): array => [$hour => sprintf('%02d.00', $hour)])->all() : $map['days'];
    $shades = ['bg-bq-surface-2 text-bq-text-muted', 'bg-bq-heat-1 text-bq-ink', 'bg-bq-heat-2 text-bq-ink', 'bg-bq-heat-3 text-bq-ink', 'bg-bq-heat-4 text-white'];
    $tone = fn (int $rate): string => $shades[$rate === 0 ? 0 : min(4, max(1, (int) ceil($rate / max(1, $map['top']) * 4)))];
    $hasUpcoming = array_filter($map['upcoming']) !== [];
@endphp

<div {{ $attributes }}>
    <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Persen kursi terisi per hari dan jam">
        <table @class(['w-full table-fixed border-separate border-spacing-1 text-center text-bq-small', 'min-w-160' => $byDay && count($columns) > 7])>
            <caption class="sr-only">Persen kursi terisi per hari dan jam</caption>
            <thead><tr><td class="w-11"></td>@foreach ($columns as $column)<th scope="col" class="bq-num pb-1 font-medium text-bq-text-muted">{{ $column }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($rows as $rowKey => $row)
                    <tr>
                        <th scope="row" class="bq-num pr-1.5 text-left font-medium text-bq-text-muted">{{ $row }}</th>
                        @foreach (array_keys($columns) as $columnKey)
                            @php
                                [$day, $hour] = $byDay ? [$rowKey, $columnKey] : [$columnKey, $rowKey];
                                $rate = $map['rates'][$day][$hour] ?? null;
                                $name = $map['days'][$day].' '.sprintf('%02d.00', $hour);
                            @endphp
                            @if ($rate !== null)
                                <td @class(['bq-num h-9 rounded-bq-small font-semibold', $tone($rate), 'ring-2 ring-bq-primary ring-inset' => $map['quietest'] === [$day, $hour]]) title="{{ $name }}: {{ $rate }}% terisi, {{ $map['seats'][$day][$hour][0] }} dari {{ $map['seats'][$day][$hour][1] }} kursi">{{ $rate }}@if ($byDay)<span class="max-sm:sr-only">%</span>@endif</td>
                            @elseif (isset($map['upcoming'][$day][$hour]))
                                <td class="h-9 rounded-bq-small text-bq-text-muted" title="{{ $name }}: slotnya belum lewat"><span aria-hidden="true">–</span><span class="sr-only">Belum lewat</span></td>
                            @else
                                <td class="h-9 rounded-bq-small text-bq-text-muted" title="{{ $name }}: tidak ada slot"><span class="sr-only">Tidak ada slot</span></td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1.5 text-bq-small text-bq-text-muted">
        @if ($map['top'] > 0)
            <span class="flex items-center gap-1.5">0%<span class="flex gap-0.5" aria-hidden="true">@foreach ($shades as $shade)<span class="h-3.5 w-5 rounded-sm {{ strtok($shade, ' ') }}"></span>@endforeach</span><span class="sr-only">sampai</span>{{ $map['top'] }}%, jam teramai</span>
        @else
            <span>Belum ada kursi terisi</span>
        @endif
        @if ($map['quietest'] !== null)<span class="flex items-center gap-1.5"><span class="size-3.5 rounded-sm ring-2 ring-bq-primary ring-inset" aria-hidden="true"></span>Paling sepi</span>@endif
        @if ($hasUpcoming)<span><span aria-hidden="true">– </span>belum lewat</span>@endif
    </div>
</div>
