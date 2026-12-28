@php
    $earning = collect($report['services'])->sortByDesc('revenue')->filter(fn (array $row): bool => $row['revenue'] > 0)->take(5);
    $topRevenue = max(1, (float) $earning->max('revenue'));
    $allRevenue = max(1, array_sum(array_map(fn (array $row): float => max(0, $row['revenue']), $report['services'])));
    $occupancy = $report['occupancy'];
    $figures = [['Booking', $number($summary['bookings'])], ['Pelanggan baru', $number($summary['newCustomers'])], $summary['noShowRate'] !== null ? ['Tidak datang', $percent($summary['noShowRate'])] : ['Dibatalkan', $percent($summary['cancellationRate'])]];
    $facts = array_filter([
        'Booking selesai' => $percent($summary['completionRate']),
        'Dibatalkan' => $percent($summary['cancellationRate']),
        'Rating rata-rata' => $summary['averageRating'] !== null ? number_format($summary['averageRating'], 1, ',', '.').' dari '.$summary['reviewCount'].' ulasan' : 'Belum ada ulasan',
        'Layanan terlaris' => $summary['topService'],
        'Batal atau tidak dibayar' => $number($summary['droppedBookings']).' dari '.$number($summary['bookings']).' booking',
        'Unit paling sibuk' => $summary['showUnits'] && $summary['topUnit'] !== null ? $summary['topUnit'].', '.$number(max(1, round($summary['topUnitMinutes'] / 60))).' jam' : null,
    ]);
@endphp

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
    <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
        <section class="bq-rows p-4 sm:p-5" aria-labelledby="revenue-title">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                <div class="min-w-0"><h2 id="revenue-title" class="text-bq-body font-medium text-bq-text-muted">Pendapatan bersih</h2><p class="bq-num {{ strlen($rupiah($summary['revenue'])) > 14 ? 'text-2xl' : 'text-3xl' }} font-bold wrap-anywhere text-bq-ink sm:text-4xl">{{ $rupiah($summary['revenue']) }}</p></div>
                <dl class="flex flex-wrap gap-x-6 gap-y-2">
                    @foreach ($figures as [$term, $value])<div><dt class="text-bq-small text-bq-text-muted">{{ $term }}</dt><dd class="bq-num text-2xl font-bold text-bq-ink">{{ $value }}</dd></div>@endforeach
                </dl>
            </div>
            @if ($summary['droppedBookings'] > 0)
                {{-- The calendar counts only bookings that hold a place, so both numbers are said here. --}}
                <p class="-mt-3 mb-5 text-bq-small text-bq-text-muted">Dari {{ $number($summary['bookings']) }} booking, <b class="text-bq-ink">{{ $number($summary['bookings'] - $summary['droppedBookings']) }} memakai tempat</b> dan {{ $number($summary['droppedBookings']) }} batal atau tidak dibayar.</p>
            @endif
            @if (array_filter($report['revenue']['bars'], fn (array $bar): bool => (float) $bar['net'] !== 0.0) === [])
                <x-ui.empty icon="chart" title="Belum ada uang masuk di periode ini" description="Grafiknya muncul begitu ada pembayaran yang berhasil. Pilih periode lain untuk melihat yang sudah lewat." />
            @else
            <x-ui.bars label="Pendapatan bersih menurut tanggal bayar" :items="array_map(fn (array $bar): array => ['label' => $bar['label'], 'value' => $bar['net'], 'text' => $rupiah($bar['net']), 'short' => $short($bar['net']), 'now' => $bar['now']], $report['revenue']['bars'])" />
            @endif
        </section>

        <section class="bq-rows p-4 sm:p-5" aria-labelledby="heat-title">
            <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2"><h2 id="heat-title" class="text-bq-section text-bq-ink">Kapan ramai, kapan sepi</h2><span class="text-bq-small text-bq-text-muted">Persen kursi terisi{{ $occupancy['heatmap']['untilNow'] ? ', dari slot yang sudah lewat' : ' sejauh ini' }}</span></div>
            @if ($occupancy['total'] === 0)
                <p class="text-bq-text-muted">Belum ada slot di periode ini. <a class="bq-link" href="{{ route('owner.schedule') }}">Buka slot</a></p>
            @else
                <x-ui.heatmap :map="$occupancy['heatmap']" />
            @endif
        </section>
    </div>

    <aside class="grid grid-cols-[minmax(0,1fr)] gap-4 @2xl/page:@max-4xl/page:grid-cols-2">
        @include('owner.analytics.partials.quiet-hour')
        <section class="bq-rows p-4 sm:p-5" aria-labelledby="earning-title">
            <h2 id="earning-title" class="text-bq-section text-bq-ink">Layanan paling menghasilkan</h2>
            @if ($earning->isEmpty())
                <p class="mt-1 text-bq-text-muted">Belum ada pembayaran di periode ini.</p>
            @else
                <ul class="mt-3 grid grid-cols-[minmax(0,1fr)] gap-3.5">
                    @foreach ($earning as $row)
                        <li class="flex items-center gap-3">
                            <x-ui.service-image :src="$report['pictures'][$row['name']] ?? null" :name="$row['name']" />
                            <div class="min-w-0 flex-1">
                                <div class="flex items-baseline justify-between gap-2"><b class="truncate text-bq-ink" title="{{ $row['name'] }}">{{ $row['name'] }}</b><span class="shrink-0 text-bq-small text-bq-text-muted">{{ round($row['revenue'] / $allRevenue * 100) }}%</span></div>
                                <x-ui.fill-line :value="$row['revenue'] / $topRevenue * 100" label="{{ round($row['revenue'] / $topRevenue * 100) }} persen dari yang tertinggi" class="my-1.5" />
                                <span class="bq-num text-bq-small font-semibold text-bq-text">{{ $rupiah($row['revenue']) }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
        @if ($report['unpaidCount'] > 0)
            <section class="bq-rows p-4 sm:p-5" aria-labelledby="unpaid-title">
                <h2 id="unpaid-title" class="text-bq-section text-bq-ink">Belum jadi membayar</h2>
                <p class="mt-1 text-bq-text-muted"><b class="text-bq-ink">{{ $report['unpaidCount'] }} booking</b> tidak dibayar, dan pemesannya belum memesan lagi.</p>
                <a href="{{ route('owner.analytics', ['tab' => 'pelanggan'] + $period['query']) }}" class="bq-link inline-flex min-h-11 items-center font-semibold">Lihat siapa saja</a>
            </section>
        @endif
        <section class="bq-rows p-4 sm:p-5" aria-labelledby="facts-title">
            <h2 id="facts-title" class="text-bq-section text-bq-ink">Lainnya</h2>
            <dl class="mt-2 grid grid-cols-[minmax(0,1fr)] gap-2">@foreach ($facts as $term => $value)<div class="flex justify-between gap-4"><dt class="shrink-0 text-bq-text-muted">{{ $term }}</dt><dd class="min-w-0 text-right font-semibold wrap-anywhere text-bq-ink">{{ $value }}</dd></div>@endforeach</dl>
        </section>
    </aside>
</div>
<p class="px-1 text-bq-small text-bq-text-muted">Booking dihitung menurut tanggal layanan, dan booking beberapa slot dihitung satu. Pendapatan dihitung dari pembayaran yang berhasil dikurangi refund, menurut tanggal bayar.</p>
