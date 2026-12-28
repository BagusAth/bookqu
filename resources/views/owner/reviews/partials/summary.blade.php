{{-- The average, how the stars are spread and the services that stand out. A service that scores low says so. --}}
<section aria-label="Ringkasan ulasan" @class(['bq-panel grid grid-cols-[minmax(0,1fr)] overflow-clip', '@3xl/page:grid-cols-[17rem_minmax(0,1fr)]', '@4xl/page:grid-cols-[19rem_minmax(0,1fr)_minmax(0,1.15fr)]' => count($byService) > 1])>
    <div class="grid content-center gap-2 bg-bq-primary-light px-5 py-5 sm:px-6">
        <div class="flex items-center gap-4">
            <p class="font-bq-display text-6xl leading-none font-bold text-bq-ink">{{ $average }}</p>
            <div><x-ui.stars :value="$summary['average']" class="[&_svg]:size-5.5" /><p class="mt-1 text-bq-ink">dari {{ $summary['total'] }} ulasan</p></div>
        </div>
        @if ($tabCounts['belum'] === 0)
            <p class="flex items-center gap-2 font-semibold text-bq-success"><x-owner.icon name="check" class="size-4.5" />Semua sudah Anda balas</p>
        @elseif ($activeTab === 'belum')
            <p class="flex items-center gap-2 font-semibold text-bq-warning"><x-owner.icon name="edit" class="size-4.5" />{{ $tabCounts['belum'] }} belum dibalas</p>
        @else
            <a href="{{ route('owner.reviews', ['tab' => 'belum']) }}" class="flex min-h-11 items-center gap-2 font-semibold text-bq-warning underline-offset-2 hover:underline"><x-owner.icon name="edit" class="size-4.5" />{{ $tabCounts['belum'] }} belum dibalas</a>
        @endif
    </div>
    <dl aria-label="Sebaran bintang" class="grid content-center gap-2 px-5 py-5 sm:px-6">
        @foreach ($summary['distribution'] as $level => $count)
            <div class="bq-num grid grid-cols-[0.75rem_minmax(0,1fr)_2rem] items-center gap-3 text-bq-small">
                <dt>{{ $level }}<span class="sr-only"> bintang</span></dt>
                <dd class="contents"><span class="h-2 overflow-hidden rounded-full bg-bq-surface-2" aria-hidden="true"><span class="block h-full rounded-full {{ $level <= 2 ? 'bg-bq-warning-dot' : 'bg-bq-data' }}" style="width: {{ (int) round($count / $summary['total'] * 100) }}%"></span></span><b class="text-right text-bq-ink">{{ $count }}</b></dd>
            </div>
        @endforeach
    </dl>
    @if (count($byService) > 1)
        <ul aria-label="Nilai per layanan" class="grid grid-cols-[minmax(0,1fr)] content-center gap-2 px-5 pb-5 sm:px-6 @3xl/page:col-span-2 @3xl/page:border-t @3xl/page:border-bq-border @3xl/page:pt-4 @4xl/page:col-span-1 @4xl/page:border-t-0 @4xl/page:border-l @4xl/page:py-4">
            @foreach ($byService as $row)
                @php $isLow = $row['average'] < 3; @endphp
                <li class="flex items-center gap-3">
                    <x-ui.service-image :src="$row['picture']" class="size-9 rounded-bq-small" />
                    <span class="min-w-0 flex-1"><span class="block truncate text-bq-ink" title="{{ $row['name'] }}, {{ $row['total'] }} ulasan">{{ $row['name'] }}</span>@if ($isLow)<span class="block text-bq-small font-semibold text-bq-warning">Perlu perhatian</span>@endif</span>
                    <b @class(['font-bq-display text-xl', 'text-bq-warning' => $isLow, 'text-bq-ink' => ! $isLow])>{{ number_format($row['average'], 1, ',', '.') }}</b>
                </li>
            @endforeach
        </ul>
    @endif
</section>
