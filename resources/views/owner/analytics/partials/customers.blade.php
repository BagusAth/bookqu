@php
    $customers = $report['customers'];
    $newDelta = $delta($comparison['current']['new'] ?? $customers['new'], $comparison['new'] ?? null);
    $promos = collect($customers['promos'] ?? [])->groupBy('code')->map(fn ($uses): array => ['uses' => $uses->sum('uses'), 'people' => $uses->count(), 'discount' => $uses->sum('discount')])->sortByDesc('uses');
    $lead = $customers['leadTimes'];
    $leadTop = max(1, ...array_column($lead['buckets'], 'count'));
    $leadBest = array_search($leadTop, array_column($lead['buckets'], 'count'), true);
    // More than half of the bookings must share one answer before the heading claims it.
    $leadTitle = $lead['total'] < 4 ? 'Kapan mereka memesan' : ($leadBest !== false && $lead['buckets'][$leadBest]['count'] * 2 > $lead['total']
        ? ['Kebanyakan memesan mendadak', 'Kebanyakan memesan 1–2 hari sebelumnya', 'Kebanyakan memesan 3–7 hari sebelumnya', 'Kebanyakan memesan jauh hari'][$leadBest]
        : 'Waktu memesannya beragam');
    $when = $period['key'] === 'kustom' ? 'di periode ini' : mb_strtolower($period['label']);
    $faces = match (true) {
        $customers['active'] === 0 => ['Belum ada yang memesan '.$when.'.', null],
        $customers['new'] === 0 => ['Semuanya pernah datang sebelumnya.', 'Belum ada wajah baru '.$when.'.'],
        $customers['returning'] === 0 => ['Semuanya baru pertama memesan.', 'Belum ada yang datang lagi '.$when.'.'],
        default => [round($customers['returning'] / $customers['active'] * 100).'% pernah datang sebelumnya.', null],
    };
    $most = max(1, (int) ($customers['top'][0]['bookings'] ?? 1));
@endphp

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,2.35fr)_minmax(0,1fr)]">
    <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
        <section class="bq-rows overflow-clip" aria-labelledby="who-title">
            <div class="bg-bq-success-bg p-4 text-bq-ink sm:p-5">
                <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
                    <div>
                        <h2 id="who-title" class="font-semibold">Yang memesan {{ $when }}</h2>
                        <p class="bq-num font-bq-display text-4xl leading-tight font-bold sm:text-5xl">{{ $number($customers['active']) }} orang</p>
                    </div>
                    <div class="pb-1">
                        <p>{{ $faces[0] }}</p>
                        @if ($faces[1])<p>{{ $faces[1] }}</p>@endif
                        @if ($newDelta !== null)<p class="flex items-center gap-1.5">Pelanggan baru <x-ui.delta :value="$newDelta" /></p>@endif
                    </div>
                </div>
                @if ($customers['active'] > 0)
                <div class="mt-3.5 flex h-9 gap-1 font-bq-display font-bold" aria-hidden="true">
                    @foreach ([['new', 'bg-bq-heat-2 text-bq-ink'], ['returning', 'bg-bq-data text-white']] as [$group, $color])
                        @if ($customers[$group] > 0)
                            <span class="bq-num grid min-w-11 place-items-center rounded-bq-small {{ $color }}" style="flex: {{ $customers[$group] }} 1 0">{{ $number($customers[$group]) }}</span>
                        @else
                            <span class="bq-num grid w-11 shrink-0 place-items-center rounded-bq-small border-[1.5px] border-dashed border-bq-heat-3">0</span>
                        @endif
                    @endforeach
                </div>
                <dl class="mt-2 flex justify-between gap-4 text-bq-small">
                    <div class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-bq-heat-2" aria-hidden="true"></span><dt>Baru pertama</dt><dd class="sr-only">{{ $number($customers['new']) }}</dd></div>
                    <div class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-bq-data" aria-hidden="true"></span><dt>Pernah datang</dt><dd class="sr-only">{{ $number($customers['returning']) }}</dd></div>
                </dl>
                @endif
            </div>
            @if ($customers['top'] !== [])
                <h3 class="px-4 pt-4 pb-3 text-bq-section text-bq-ink sm:px-5">Paling sering memesan</h3>
                <ol>
                    @foreach ($customers['top'] as $row)
                        <li class="border-t border-bq-border" data-dock-row="{{ $row['panelUrl'] }}" data-dock-event="open-customer-panel">
                            <button type="button" data-customer-panel-url="{{ $row['panelUrl'] }}" x-data x-on:click="$dispatch('open-customer-panel', { url: $el.dataset.customerPanelUrl, trigger: $el })"
                                class="flex min-h-16 w-full items-center gap-3 px-4 py-2.5 text-left hover:bg-bq-primary-light focus-visible:-outline-offset-2 sm:px-5" aria-label="{{ $row['name'] }}, {{ $row['bookings'] }} booking. Buka data pelanggan">
                                <x-ui.avatar :name="$row['name']" />
                                <span class="min-w-0 flex-1 @3xl/page:w-48 @3xl/page:flex-none">
                                    <b class="block truncate text-bq-ink" title="{{ $row['name'] }}">{{ $row['name'] }}</b>
                                    @if ($row['service'])<span class="block truncate text-bq-small text-bq-text-muted" title="{{ $row['service'] }}">{{ $row['service'] }}</span>@endif
                                </span>
                                <x-ui.fill-line :value="$row['bookings'] / $most * 100" label="" aria-hidden="true" class="h-3 flex-1 @max-3xl/page:hidden" />
                                <b class="bq-num w-9 shrink-0 text-right font-bq-display text-xl text-bq-ink">{{ $number($row['bookings']) }}</b>
                                <span class="shrink-0 text-bq-small text-bq-text-muted">booking</span>
                            </button>
                        </li>
                    @endforeach
                </ol>
                @if ($customers['active'] > count($customers['top']))<a href="{{ route('owner.customers') }}" class="bq-link flex min-h-12 items-center border-t border-bq-border px-4 font-semibold sm:px-5">Lihat semua pelanggan</a>@endif
            @endif
        </section>

        @if ($customers['unpaid'] !== [])
            <section class="bq-rows overflow-clip" aria-label="Belum jadi membayar">
                <x-ui.panel-head tone="now" icon="alert" :title="count($customers['unpaid']).' orang hampir memesan'" description="Sudah memilih slot, tetapi tidak jadi membayar." />
                <ul>
                    @foreach ($customers['unpaid'] as $booking)
                        <li class="bq-row">
                            <x-ui.avatar :name="$booking['name']" />
                            <div class="min-w-0 flex-1"><b class="block truncate text-bq-ink" title="{{ $booking['name'] }}">{{ $booking['name'] }}</b><span class="relative block truncate text-bq-small text-bq-text-muted" title="{{ $booking['service'] }}, {{ $booking['date'] }}">{{ $booking['service'] }}, {{ $booking['date'] }}<span class="sr-only">. Pembayaran tidak selesai</span></span></div>
                            @if ($booking['whatsAppUrl'])<x-ui.button icon="whatsapp" :href="$booking['whatsAppUrl']" rel="noopener" target="_blank" aria-label="Buka WhatsApp untuk {{ $booking['name'] }}"><span class="max-sm:sr-only">WhatsApp</span></x-ui.button>@endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    <aside class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @2xl/page:@max-4xl/page:grid-cols-2">
        @if ($lead['total'] > 0)
            <section class="bq-rows p-4 sm:p-5" aria-labelledby="advance-title">
                <h2 id="advance-title" class="text-bq-section text-bq-ink">{{ $leadTitle }}</h2>
                <p class="text-bq-small text-bq-text-muted">{{ $number($lead['buckets'][0]['count']) }} dari {{ $number($lead['total']) }} booking dibuat di hari sesinya.@if ($lead['average'] > 0) Rata-rata {{ str_replace(',0', '', number_format($lead['average'], 1, ',', '.')) }} hari sebelumnya.@endif</p>
                <dl class="mt-4 grid grid-cols-4 gap-2.5">
                    @foreach ($lead['buckets'] as $bucket)
                        <div class="flex flex-col-reverse">
                            <dt class="mt-1.5 text-center text-xs leading-4 text-bq-text-muted">{{ $bucket['label'] }}</dt>
                            <dd class="flex h-28 flex-col justify-end gap-1.5 text-center">
                                <b class="bq-num font-bq-display text-lg leading-6 text-bq-ink">{{ $number($bucket['count']) }}</b>
                                <span aria-hidden="true" @class(['block rounded-t-bq-small rounded-b-[3px]', 'bg-bq-data' => $loop->index === $leadBest, 'bg-bq-heat-2' => $loop->index !== $leadBest]) style="height: {{ max(4, round($bucket['count'] / $leadTop * 82)) }}px"></span>
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif
        @if ($promos->isNotEmpty())
            <section class="bq-rows p-4 sm:p-5" aria-labelledby="promo-title">
                <h2 id="promo-title" class="text-bq-section text-bq-ink">Promo yang dipakai</h2>
                <ul class="mt-3 grid gap-2.5">
                    @foreach ($promos as $code => $promo)
                        <li class="flex rounded-bq-control bg-bq-primary-light text-bq-ink">
                            <span class="min-w-0 flex-1 px-3.5 py-2.5"><b class="block break-all">{{ $code }}</b><span class="text-bq-small text-bq-text-muted">{{ $promo['uses'] }} booking, {{ $promo['people'] }} orang</span></span>
                            <b class="bq-num grid shrink-0 place-items-center border-l-2 border-dashed border-bq-surface px-3.5 font-bq-display text-lg">−{{ $rupiah($promo['discount']) }}</b>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
        @php
            $checks = array_filter([
                $summary['noShowRate'] === null || $summary['bookings'] === 0 ? null : ((float) $summary['noShowRate'] === 0.0
                    ? [true, 'Semua datang', '0 dari '.$number($summary['bookings']).' booking tidak datang']
                    : [false, $percent($summary['noShowRate']).' tidak datang', 'dari '.$number($summary['bookings']).' booking di periode ini'.($summary['droppedBookings'] > 0 ? ', termasuk '.$number($summary['droppedBookings']).' yang batal atau tidak dibayar' : '')]),
                $customers['unpaid'] === [] ? [true, 'Tidak ada yang perlu dihubungi', 'Semua yang tidak jadi membayar sudah memesan lagi, atau memang tidak ada'] : null,
            ]);
        @endphp
        @if ($checks !== [])
            <ul class="bq-rows grid gap-3.5 p-4 sm:p-5" aria-label="Kedatangan dan pembayaran">
                @foreach ($checks as [$good, $title, $text])
                    <li class="flex items-center gap-3">
                        <span aria-hidden="true" @class(['grid size-9 shrink-0 place-items-center rounded-bq-control', 'bg-bq-success-bg text-bq-success' => $good, 'bg-bq-accent-bg text-bq-warning' => ! $good])><x-owner.icon :name="$good ? 'check' : 'alert'" class="size-4.5" /></span>
                        <span class="min-w-0"><b class="block text-bq-ink">{{ $title }}</b><span class="block text-bq-small text-bq-text-muted">{{ $text }}</span></span>
                    </li>
                @endforeach
            </ul>
        @endif
    </aside>
</div>
