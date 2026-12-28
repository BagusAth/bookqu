@php
    $services = $report['services'];
    $allRevenue = max(1, array_sum(array_map(fn (array $row): float => max(0, $row['revenue']), $services)));
    // The service whose income fell most, once the drop is worth a look (15 percent).
    $falling = collect($services)->map(fn (array $row): array => ['name' => $row['name'], 'change' => $delta($row['revenue'], $comparison['services'][$row['name']] ?? null)])
        ->filter(fn (array $row): bool => $row['change'] !== null && $row['change'] <= -15)->sortBy('change')->first();
@endphp

@if ($services === [])
    <section class="bq-rows"><x-ui.empty icon="services" title="Belum ada booking atau pembayaran di periode ini" description="Pilih periode lain untuk membandingkan layanan." /></section>
@else
    <section class="bq-rows" aria-label="Layanan menurut booking dan pendapatan">
        <div class="hidden grid-cols-[minmax(0,3fr)_minmax(0,1fr)_minmax(0,1.4fr)_minmax(0,2fr)_5rem] gap-4 px-5 py-3 text-bq-small text-bq-text-muted @2xl/page:grid" aria-hidden="true"><span>Layanan</span><span class="text-right">Booking</span><span class="text-right">Pendapatan bersih</span><span>Bagian dari total</span><span class="text-right">Perubahan</span></div>
        <ul>
            @foreach ($services as $row)
                @php $share = max(0, $row['revenue']) / $allRevenue * 100; $change = $delta($row['revenue'], $comparison['services'][$row['name']] ?? null); @endphp
                <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1.5 border-t border-bq-border px-3.5 py-3 @max-2xl/page:first:border-t-0 sm:px-5 @2xl/page:grid-cols-[minmax(0,3fr)_minmax(0,1fr)_minmax(0,1.4fr)_minmax(0,2fr)_5rem]">
                    <span class="flex min-w-0 items-center gap-3"><x-ui.service-image :src="$report['pictures'][$row['name']] ?? null" :name="$row['name']" /><span class="min-w-0"><b class="line-clamp-2 text-bq-ink">{{ $row['name'] }}</b><span class="text-bq-small text-bq-text-muted @2xl/page:hidden">{{ $number($row['bookings']) }} booking</span></span></span>
                    <span class="bq-num hidden text-right font-semibold text-bq-ink @2xl/page:block">{{ $number($row['bookings']) }}<span class="sr-only"> booking</span></span>
                    <span class="text-right"><b class="bq-num block text-bq-ink">{{ $rupiah($row['revenue']) }}</b>@if ($change !== null)<x-ui.delta :value="$change" class="@2xl/page:hidden" /> @endif</span>
                    <span class="hidden items-center gap-3 @2xl/page:flex"><x-ui.fill-line :value="$share" label="{{ round($share) }} persen dari pendapatan" class="flex-1" /><span class="bq-num w-9 text-right text-bq-text-muted">{{ round($share) }}%</span></span>
                    <span class="hidden text-right @2xl/page:block">@if ($change !== null)<x-ui.delta :value="$change" />@else<span class="text-bq-small text-bq-text-muted">{{ $row['revenue'] > 0 ? 'baru' : '' }}</span>@endif</span>
                </li>
            @endforeach
        </ul>
    </section>
    @if ($falling)
        <x-ui.banner tone="warning" :title="$falling['name'].' turun '.abs($falling['change']).'%'" description="Pendapatannya lebih kecil dari periode sebelumnya. Periksa apakah slotnya masih terbuka dan harganya masih cocok.">
            <x-slot:action><x-ui.button variant="primary" :href="route('owner.schedule', ['tab' => 'slots'])">Periksa slot</x-ui.button><x-ui.button :href="route('owner.services', ['search' => $falling['name']])">Lihat layanan</x-ui.button></x-slot:action>
        </x-ui.banner>
    @endif
    <p class="px-1 text-bq-small text-bq-text-muted">Jumlah {{ $rupiah($summary['revenue']) }} dari {{ $number($summary['bookings']) }} booking{{ $summary['droppedBookings'] > 0 ? ', termasuk '.$number($summary['droppedBookings']).' yang batal atau tidak dibayar' : '' }}. Booking menurut tanggal sesi, uang menurut tanggal bayar.</p>
@endif
