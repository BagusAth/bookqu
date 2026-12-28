@php
    $revenue = $report['revenue'];
    $in = max(1, $revenue['online'] + $revenue['walkIn']);
    $todayLabel = now()->locale('id')->translatedFormat($revenue['daily'] ? 'j M' : 'M Y');
    $points = $revenue['series'];
    $seen = array_search($todayLabel, array_column($points, 'label'), true);
    if ($seen !== false && $period['to'] >= now()->format('Y-m-d') && $period['from'] <= now()->format('Y-m-d')) {
        $points = array_slice($points, 0, $seen + 1);
    }
    $sources = [['Dibayar online', $revenue['online'], 'bg-bq-data'], ['Dicatat tim Anda', $revenue['walkIn'], 'bg-bq-heat-2']];
@endphp

<section class="bq-rows p-4 sm:p-5" aria-labelledby="series-title">
    <h2 id="series-title" class="mb-4 text-bq-section text-bq-ink">{{ $revenue['daily'] ? 'Per hari' : 'Per bulan' }}</h2>
    @php $weekly = $revenue['daily'] && count($points) > 7; @endphp
    @if ($weekly)
        {{-- On a phone thirty bars are too thin to press: seven days at a time, and the weeks below to choose from. --}}
        <x-ui.week-bars class="@3xl/page:hidden" label="Pendapatan bersih per hari" :total="$rupiah($revenue['net'])" :short="$short" :items="array_map(fn (array $point): array => ['date' => $point['date'], 'value' => $point['net'], 'text' => $rupiah($point['net']), 'short' => $short($point['net']), 'now' => $seen !== false && $point['label'] === $todayLabel], $points)" />
    @endif
    <x-ui.bars tall :class="$weekly ? '@max-3xl/page:hidden' : ''" :labels="count($points) <= 12" label="Pendapatan bersih menurut tanggal bayar" :items="array_map(fn (array $point): array => ['label' => $point['label'], 'value' => $point['net'], 'text' => $rupiah($point['net']), 'short' => $short($point['net']), 'now' => $seen !== false && $point['label'] === $todayLabel], $points)" />
</section>

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @3xl/page:grid-cols-2">
    <section class="bq-rows p-4 sm:p-5" aria-labelledby="source-title">
        <h2 id="source-title" class="text-bq-section text-bq-ink">Dari mana uangnya</h2>
        <div class="mt-4 flex h-7 gap-1" aria-hidden="true">@foreach ($sources as [$term, $value, $color])@if ($value > 0)<span class="min-w-2 rounded-bq-small {{ $color }}" style="flex: {{ (int) $value }} 1 0"></span>@endif @endforeach @if ($revenue['gross'] <= 0)<span class="flex-1 rounded-bq-small bg-bq-surface-2"></span>@endif</div>
        <dl class="mt-4 grid gap-2.5">
            @foreach ($sources as [$term, $value, $color])
                <div class="flex justify-between gap-3"><dt class="flex min-w-0 items-center gap-2"><span class="size-2.5 rounded-sm {{ $color }}" aria-hidden="true"></span>{{ $term }} <span class="text-bq-text-muted">{{ round($value / $in * 100) }}%</span></dt><dd class="bq-num font-semibold text-bq-ink">{{ $rupiah($value) }}</dd></div>
            @endforeach
            <div class="flex justify-between gap-3"><dt>Refund</dt><dd @class(['bq-num font-semibold', 'text-bq-danger' => $revenue['refunds'] > 0, 'text-bq-ink' => $revenue['refunds'] <= 0])>{{ $revenue['refunds'] > 0 ? '−' : '' }}{{ $rupiah($revenue['refunds']) }}</dd></div>
            <div class="flex justify-between gap-3"><dt>Biaya layanan</dt><dd class="bq-num font-semibold text-bq-ink">{{ $revenue['fees'] > 0 ? '−' : '' }}{{ $rupiah($revenue['fees']) }}</dd></div>
            <div class="flex justify-between gap-3 border-t border-bq-border pt-2.5 font-bold text-bq-ink"><dt>Bersih</dt><dd class="bq-num">{{ $rupiah($revenue['net']) }}</dd></div>
        </dl>
        <p class="mt-3 text-bq-small text-bq-text-muted">Biaya layanan adalah biaya SingaPay dan biaya BookQu untuk pembayaran online.</p>
    </section>
    <section class="bq-rows" aria-labelledby="service-title">
        <h2 id="service-title" class="px-4 pt-4 pb-3 text-bq-section text-bq-ink sm:px-5">Per layanan</h2>
        @forelse (array_slice($revenue['perService'], 0, 6) as $row)
            <div class="flex items-center gap-3 border-t border-bq-border px-4 py-2.5 sm:px-5" title="Kotor {{ $rupiah($row['gross']) }}, refund {{ $rupiah($row['refunds']) }}, biaya {{ $rupiah($row['fees']) }}">
                <x-ui.service-image :src="$report['pictures'][$row['name']] ?? null" :name="$row['name']" />
                <span class="line-clamp-2 min-w-0 flex-1 font-semibold text-bq-ink">{{ $row['name'] }}</span>
                <b class="bq-num shrink-0 text-bq-ink">{{ $rupiah($row['net']) }}</b>
            </div>
        @empty
            <p class="border-t border-bq-border px-4 py-4 text-bq-text-muted sm:px-5">Belum ada pembayaran di periode ini.</p>
        @endforelse
        @if (count($revenue['perService']) > 6)<a href="{{ route('owner.analytics', ['tab' => 'layanan'] + $period['query']) }}" class="bq-link flex min-h-11 items-center border-t border-bq-border px-4 font-semibold sm:px-5">Lihat semua {{ count($revenue['perService']) }} layanan</a>@endif
    </section>
</div>
