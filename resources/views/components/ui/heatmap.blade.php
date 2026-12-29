{{--
    How full each hour of the week is. `map` is `heatmap` from GetReportOccupancy: full hours next to each other join into one
    block without a number, the hours between empty and full show their percent, the quietest hours, all of them when several are
    equal, are open places with the dashed violet edge of the promo they suggest, an hour whose slots are still to come is a dot
    and an hour without a slot stays empty. The five shades are relative to the fullest hour of the period, so a calm month still shows its
    pattern; the legend says what the darkest one stands for. Rows are days (`by-day`) or hours.
--}}
@props(['map', 'byDay' => false])

@php
    $rows = $byDay ? $map['days'] : collect($map['hours'])->mapWithKeys(fn (int $hour): array => [$hour => sprintf('%02d.00', $hour)])->all();
    $columns = $byDay ? collect($map['hours'])->mapWithKeys(fn (int $hour): array => [$hour => sprintf('%02d.00', $hour)])->all() : $map['days'];
    $shades = ['bg-bq-surface-2 text-bq-text-muted', 'bg-bq-heat-1 text-bq-ink', 'bg-bq-heat-2 text-bq-ink', 'bg-bq-heat-3 text-bq-ink', 'bg-bq-heat-4 text-white'];
    // Next to full hours the darkest shade is theirs alone.
    $hasFull = array_any($map['rates'], fn (array $hours): bool => in_array(100, $hours, true));
    $tone = fn (int $rate): string => $shades[$rate === 0 ? 0 : min($hasFull ? 3 : 4, max(1, (int) ceil($rate / max(1, $map['top']) * 4)))];
    $quiet = $map['quietest'] !== null ? $map['quietCells'] : [];
    // Joined to the hour before or after it: rows are hours (down) or days (sideways).
    $isFull = fn (int $day, int|string|null $hour): bool => $hour !== null && ($map['rates'][$day][$hour] ?? null) === 100 && ! in_array([$day, $hour], $quiet, true);
    $before = fn (int $hour): ?int => in_array($hour - 1, $map['hours'], true) ? $hour - 1 : null;
    $after = fn (int $hour): ?int => in_array($hour + 1, $map['hours'], true) ? $hour + 1 : null;
    $hasUpcoming = array_filter($map['upcoming']) !== [];
@endphp

<div {{ $attributes }}>
    <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Persen kursi terisi per hari dan jam">
        <table class="w-full table-fixed border-separate {{ $byDay ? 'border-spacing-x-0 border-spacing-y-1' : 'border-spacing-x-1 border-spacing-y-0' }} text-center text-bq-small">
            <caption class="sr-only">Persen kursi terisi per hari dan jam</caption>
            <thead><tr><td class="w-11"></td>@foreach ($columns as $column)<th scope="col" class="bq-num pb-1 whitespace-nowrap font-medium text-bq-text-muted">{{ $column }}</th>@endforeach</tr></thead>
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
                                @php
                                    $isQuiet = in_array([$day, $hour], $quiet, true);
                                    $full = $isFull($day, $hour);
                                    [$starts, $ends] = [! $isFull($day, $before($hour)), ! $isFull($day, $after($hour))];
                                @endphp
                                <td class="h-9 p-0" title="{{ $name }}: {{ $rate }}% terisi, {{ $map['seats'][$day][$hour][0] }} dari {{ $map['seats'][$day][$hour][1] }} kursi">
                                    @if ($full)
                                        <span @class(['block h-9 bg-bq-heat-4', 'rounded-t-bq-small' => ! $byDay && $starts, 'rounded-b-bq-small' => ! $byDay && $ends, 'rounded-l-bq-small' => $byDay && $starts, 'rounded-r-bq-small' => $byDay && $ends])><span class="sr-only">Penuh</span></span>
                                    @else
                                        <span @class(['bq-num grid place-items-center rounded-bq-small font-semibold tracking-tight', $byDay ? 'mx-0.5 h-9' : 'my-0.5 h-8', 'border-[1.5px] border-dashed border-bq-primary bg-bq-primary-light text-bq-primary' => $isQuiet, $tone($rate) => ! $isQuiet])>@if ($isQuiet && $rate === 0) sepi @else <span>{{ $rate }}<span class="sr-only">%</span></span> @endif</span>
                                    @endif
                                </td>
                            @elseif (isset($map['upcoming'][$day][$hour]))
                                <td class="h-9 rounded-bq-small text-bq-text-muted" title="{{ $name }}: slotnya belum lewat"><span aria-hidden="true" class="mx-auto block size-1.25 rounded-full bg-bq-border-strong"></span><span class="sr-only">Belum lewat</span></td>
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
        @if ($hasFull)<span class="flex items-center gap-1.5"><span class="size-3.5 rounded-sm bg-bq-heat-4" aria-hidden="true"></span>Penuh</span>@endif
        @if ($map['top'] > 0)
            <span class="flex items-center gap-1.5">0%<span class="flex gap-0.5" aria-hidden="true">@foreach ($shades as $shade)<span class="h-3.5 w-5 rounded-sm {{ strtok($shade, ' ') }}"></span>@endforeach</span><span class="sr-only">sampai</span>{{ $map['top'] }}%, jam teramai</span>
        @else
            <span>Belum ada kursi terisi</span>
        @endif
        @if ($map['quietest'] !== null)<span class="flex items-center gap-1.5"><span class="size-3.5 rounded-sm border-[1.5px] border-dashed border-bq-primary bg-bq-primary-light" aria-hidden="true"></span>Paling sepi</span>@endif
        @if ($hasUpcoming)<span class="flex items-center gap-1.5"><span aria-hidden="true" class="size-1.25 rounded-full bg-bq-border-strong"></span>Belum lewat</span>@endif
    </div>
</div>
