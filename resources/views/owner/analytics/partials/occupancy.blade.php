@php
    $occupancy = $report['occupancy'];
    // A running period: the figure up to today, so it stands on the same slots as the one it is compared with.
    $shown = $comparison['current'] + $occupancy;
    $running = $comparison['until'] !== null;
@endphp

@if ($occupancy['total'] === 0)
    <x-owner.first-time scene="ruang" title="Belum ada slot di periode ini" description="Persen kursi terisi dihitung dari slot yang Anda buka. Buka slot dulu, atau pilih periode lain.">
        <x-slot:action><x-ui.button variant="primary" :href="route('owner.schedule')">Buka slot</x-ui.button></x-slot:action>
    </x-owner.first-time>
@else
    @include('owner.analytics.partials.quiet-hours')
    <section class="bq-rows p-4 sm:p-5" aria-labelledby="heat-title">
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2"><h2 id="heat-title" class="text-bq-section text-bq-ink">Kapan penuh, kapan sepi</h2><span class="text-bq-small text-bq-text-muted">{{ $occupancy['heatmap']['untilNow'] ? 'Kursi terisi dari slot yang sudah lewat.' : 'Kursi terisi sejauh ini, slotnya belum lewat.' }} Kotak kosong berarti tidak ada slot</span></div>
        {{-- Hours side by side only where all of them fit; otherwise days side by side, so no hour hides behind a scroll. --}}
        @php $long = count($occupancy['heatmap']['hours']) > 15; @endphp
        <x-ui.heatmap :map="$occupancy['heatmap']" by-day @class(['hidden', '@5xl/page:block' => $long, '@3xl/page:block' => ! $long]) />
        <x-ui.heatmap :map="$occupancy['heatmap']" @class(['@5xl/page:hidden' => $long, '@3xl/page:hidden' => ! $long]) />
    </section>

    <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @3xl/page:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        @if ($occupancy['units'] !== null)
            <section class="bq-rows p-4 sm:p-5" aria-labelledby="units-title">
                <h2 id="units-title" class="text-bq-section text-bq-ink">Jam terisi per unit</h2>
                <p class="text-bq-text-muted">Dari waktu yang dibuka, jadi bisa berbeda dari kursi terisi.</p>
                <ul class="mt-4 grid gap-4">
                    @forelse ($occupancy['units'] as $unit)
                        <li class="grid grid-cols-[minmax(0,1fr)_3.5rem] items-center gap-x-3 gap-y-1.5 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)_3.5rem]" title="{{ $unit['usedMinutes'] }} dari {{ $unit['offeredMinutes'] }} menit">
                            <span class="min-w-0"><b class="line-clamp-2 text-bq-ink">{{ $unit['name'] }}</b><span class="bq-num block text-bq-small text-bq-text-muted">{{ $number(round($unit['usedMinutes'] / 60)) }} dari {{ $number(round($unit['offeredMinutes'] / 60)) }} jam</span></span>
                            <x-ui.fill-line :value="$unit['rate']" class="max-sm:col-span-2 max-sm:row-start-2" />
                            <b class="bq-num text-right text-bq-form text-bq-ink">{{ $percent($unit['rate']) }}</b>
                        </li>
                    @empty
                        <li class="text-bq-text-muted">Belum ada unit aktif. <a class="bq-link" href="{{ route('owner.units') }}">Tambah unit</a></li>
                    @endforelse
                </ul>
            </section>
        @endif
        <div class="grid gap-4">
            <section class="bq-rows p-4 sm:p-5" aria-labelledby="rate-title">
                <h2 id="rate-title" class="text-bq-body font-medium text-bq-text-muted">Kursi terisi{{ $running ? ' sampai hari ini' : '' }}</h2>
                <p class="flex flex-wrap items-baseline gap-x-3"><span class="bq-num text-4xl font-bold text-bq-ink">{{ $percent($shown['rate']) }}</span><span class="text-bq-text-muted">sebelumnya {{ $percent($comparison['rate']) }}</span></p>
                <x-ui.fill-line :value="$shown['rate']" class="my-3" />
                <p class="text-bq-text-muted">{{ $number($shown['seats']) }} dari {{ $number($shown['capacity']) }} kursi terisi. {{ $number($shown['booked']) }} slot sudah dipesan, {{ $number($shown['free']) }} masih kosong.</p>
                @if ($running)<p class="mt-2 border-t border-bq-border pt-2 text-bq-text-muted">Seluruh periode, dengan sesi yang akan datang: {{ $percent($occupancy['rate']) }} kursi terisi. {{ $number($occupancy['booked']) }} slot sudah dipesan, {{ $number($occupancy['free']) }} masih kosong.</p>@endif
            </section>
        </div>
    </div>
@endif
