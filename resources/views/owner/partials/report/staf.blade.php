@if ($report['staff'] === [])
    <x-owner.first-time scene="salon" title="Belum ada staf" description="Tambahkan staf dan pasangkan dengan layanannya. Setelah itu sesi, pendapatan, dan jam kerjanya muncul di sini.">
        <x-slot:action><x-ui.button variant="primary" :href="route('owner.services', ['tab' => 'staf'])">Tambah staf</x-ui.button></x-slot:action>
    </x-owner.first-time>
@else
    <ul class="grid grid-cols-[minmax(0,1fr)] gap-4 @2xl/page:grid-cols-2">
        @foreach ($report['staff'] as $row)
            <li class="bq-rows p-4 sm:p-5">
                <div class="flex items-center gap-3"><x-ui.avatar :name="$row['name']" @class(['size-15 text-bq-section', 'bg-bq-accent-bg! text-bq-warning-copy!' => $loop->even]) /><b class="line-clamp-2 min-w-0 text-bq-form text-bq-ink">{{ $row['name'] }}</b></div>
                <dl class="mt-4 grid grid-cols-[auto_minmax(0,1fr)] gap-x-8 gap-y-3">
                    <div><dt class="text-bq-small text-bq-text-muted">Sesi selesai</dt><dd class="bq-num text-2xl font-bold text-bq-ink">{{ $number($row['completed']) }}</dd></div>
                    <div class="min-w-0"><dt class="text-bq-small text-bq-text-muted">Pendapatan bersih</dt><dd class="bq-num text-2xl font-bold break-words text-bq-ink">{{ $rupiah($row['revenue']) }}</dd></div>
                </dl>
                @if ($row['rate'] === null)
                    <p class="mt-4 text-bq-text-muted">{{ $row['name'] === \App\Actions\Report\GetReportStaff::NONE ? 'Booking yang tidak dipasangkan dengan siapa pun.' : 'Tidak ada jam kerja yang dibuka di periode ini.' }}</p>
                @else
                    <div class="mt-4 mb-1.5 flex justify-between gap-3" title="{{ $row['usedMinutes'] }} dari {{ $row['offeredMinutes'] }} menit"><span class="text-bq-text-muted">Jam kerja terisi</span><b class="bq-num text-bq-ink">{{ $percent($row['rate']) }}</b></div>
                    <x-ui.fill-line :value="$row['rate']" />
                @endif
            </li>
        @endforeach
    </ul>
    <p class="px-1 text-bq-small text-bq-text-muted">Sesi dan jam terisi menurut tanggal sesi, uang menurut tanggal bayar. Jam terisi dihitung dari jam kerja yang dibuka, bukan dari semua jam buka.</p>
@endif
