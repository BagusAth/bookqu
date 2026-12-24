@php
    $customers = $report['customers'];
    $newDelta = $delta($comparison['current']['new'] ?? $customers['new'], $comparison['new'] ?? null);
    $promos = collect($customers['promos'] ?? [])->groupBy('code')->map(fn ($uses): array => ['uses' => $uses->sum('uses'), 'people' => $uses->count(), 'discount' => $uses->sum('discount')])->sortByDesc('uses');
@endphp

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
    <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
        <section class="bq-rows p-4 sm:p-5" aria-labelledby="who-title">
            <div class="flex flex-wrap items-baseline justify-between gap-2"><h2 id="who-title" class="text-bq-section text-bq-ink">Siapa yang memesan</h2><span class="text-bq-small text-bq-text-muted">{{ $number($customers['active']) }} pelanggan</span></div>
            @if ($customers['active'] === 0)
                <p class="mt-1 text-bq-text-muted">Belum ada yang memesan di periode ini.</p>
            @else
                <div class="mt-4 flex h-12 gap-1 text-bq-form font-bold" aria-hidden="true">
                    @if ($customers['new'] > 0)<span class="bq-num grid min-w-10 place-items-center rounded-bq-small bg-bq-heat-2 text-bq-ink" style="flex: {{ $customers['new'] }} 1 0">{{ $number($customers['new']) }}</span>@endif
                    @if ($customers['returning'] > 0)<span class="bq-num grid min-w-10 place-items-center rounded-bq-small bg-bq-data text-white" style="flex: {{ $customers['returning'] }} 1 0">{{ $number($customers['returning']) }}</span>@endif
                </div>
                <dl class="mt-3 flex flex-wrap justify-between gap-x-6 gap-y-2">
                    <div class="flex items-center gap-2"><span class="size-2.5 rounded-sm bg-bq-heat-2" aria-hidden="true"></span><dt>Baru pertama</dt><dd class="flex items-center gap-2 font-semibold text-bq-ink">{{ $number($customers['new']) }}@if ($newDelta !== null)<x-ui.delta :value="$newDelta" />@endif</dd></div>
                    <div class="flex items-center gap-2"><span class="size-2.5 rounded-sm bg-bq-data" aria-hidden="true"></span><dt>Pernah datang</dt><dd class="font-semibold text-bq-ink">{{ $number($customers['returning']) }}</dd></div>
                </dl>
            @endif
        </section>

        <section class="bq-rows" aria-labelledby="unpaid-title">
            <div class="px-4 pt-4 pb-3 sm:px-5">
                <h2 id="unpaid-title" class="text-bq-section text-bq-ink">{{ $customers['unpaid'] === [] ? 'Belum jadi membayar' : count($customers['unpaid']).' orang hampir memesan' }}</h2>
                <p class="text-bq-text-muted">{{ $customers['unpaid'] === [] ? 'Tidak ada yang berhenti di halaman pembayaran.' : 'Sudah memilih slot, tetapi tidak jadi membayar.' }}</p>
            </div>
            @if ($customers['unpaid'] !== [])
                <ul class="border-t border-bq-border">
                    @foreach ($customers['unpaid'] as $booking)
                        <li class="bq-row">
                            <x-ui.avatar :name="$booking['name']" />
                            <div class="min-w-0 flex-1"><b class="block truncate text-bq-ink" title="{{ $booking['name'] }}">{{ $booking['name'] }}</b><span class="block truncate text-bq-small text-bq-text-muted" title="{{ $booking['service'] }}, {{ $booking['date'] }}">{{ $booking['service'] }}, {{ $booking['date'] }}<span class="sr-only">. Pembayaran tidak selesai</span></span></div>
                            @if ($booking['whatsAppUrl'])<x-ui.button icon="whatsapp" :href="$booking['whatsAppUrl']" rel="noopener" target="_blank" aria-label="Buka WhatsApp untuk {{ $booking['name'] }}"><span class="max-sm:sr-only">WhatsApp</span></x-ui.button>@endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <aside class="grid grid-cols-[minmax(0,1fr)] gap-4 @2xl/page:@max-4xl/page:grid-cols-2">
        @if ($summary['noShowRate'] !== null)
            <section class="bq-rows p-4 sm:p-5" aria-labelledby="noshow-title"><h2 id="noshow-title" class="text-bq-section text-bq-ink">Tidak datang</h2><p class="bq-num text-4xl font-bold text-bq-ink">{{ $percent($summary['noShowRate']) }}</p><p class="text-bq-text-muted">dari {{ $number($summary['bookings']) }} booking di periode ini.</p></section>
        @endif
        @if ($customers['advanceDays'] !== null)
            <section class="bq-rows p-4 sm:p-5" aria-labelledby="advance-title"><h2 id="advance-title" class="text-bq-section text-bq-ink">Memesan lebih awal</h2><p class="bq-num text-4xl font-bold text-bq-ink">{{ str_replace(',0', '', number_format($customers['advanceDays'], 1, ',', '.')) }} hari</p><p class="text-bq-text-muted">rata-rata sebelum sesinya.</p></section>
        @endif
        @if ($promos->isNotEmpty())
            <section class="bq-rows p-4 sm:p-5" aria-labelledby="promo-title">
                <h2 id="promo-title" class="text-bq-section text-bq-ink">Promo yang dipakai</h2>
                <ul class="mt-3 grid gap-3">@foreach ($promos as $code => $promo)<li class="flex items-baseline justify-between gap-3"><span class="min-w-0"><b class="block break-all text-bq-ink">{{ $code }}</b><span class="text-bq-small text-bq-text-muted">{{ $promo['uses'] }} booking, {{ $promo['people'] }} orang</span></span><b class="bq-num shrink-0 text-bq-ink">−{{ $rupiah($promo['discount']) }}</b></li>@endforeach</ul>
            </section>
        @endif
    </aside>
</div>
