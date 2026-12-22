{{--
    How full each hour of the week is, in percent of the seats on offer. `map` is `heatmap` from GetReportOccupancy: an hour
    without a slot stays empty; the quietest hour has the marigold edge. Rows are days (`by-day`) or hours.
--}}
@props(['map', 'byDay' => false])

@php
    $rows = $byDay ? $map['days'] : collect($map['hours'])->mapWithKeys(fn (int $hour): array => [$hour => sprintf('%02d.00', $hour)])->all();
    $columns = $byDay ? collect($map['hours'])->mapWithKeys(fn (int $hour): array => [$hour => sprintf('%02d.00', $hour)])->all() : $map['days'];
    $tone = fn (int $rate): string => match (true) {
        $rate >= 85 => 'bg-bq-primary text-white',
        $rate >= 65 => 'bg-bq-heat-3 text-white',
        $rate >= 40 => 'bg-bq-heat-2 text-bq-ink',
        $rate > 0 => 'bg-bq-heat-1 text-bq-ink',
        default => 'bg-bq-surface-2 text-bq-text-muted',
    };
@endphp

<div {{ $attributes->class('overflow-x-auto') }} tabindex="0" role="region" aria-label="Persen kursi terisi per hari dan jam">
    <table @class(['w-full border-separate border-spacing-1 text-center text-bq-small', 'min-w-160' => $byDay && count($columns) > 7])>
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
                        @endphp
                        @if ($rate === null)
                            <td class="h-9 rounded-lg text-bq-text-muted" title="{{ $map['days'][$day] }} {{ sprintf('%02d.00', $hour) }}: tidak ada slot"><span class="sr-only">Tidak ada slot</span></td>
                        @else
                            <td @class(['bq-num h-9 rounded-lg font-semibold', $tone($rate), 'ring-2 ring-bq-accent ring-inset' => $map['quietest'] === [$day, $hour]]) title="{{ $map['days'][$day] }} {{ sprintf('%02d.00', $hour) }}: {{ $rate }}% terisi">{{ $rate }}@if ($byDay)<span class="max-sm:sr-only">%</span>@endif</td>
                        @endif
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
