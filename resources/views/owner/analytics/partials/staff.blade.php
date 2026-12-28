{{-- Laporan → Staf: who served most. Without a finished session of a person the band explains what will appear, with empty places. --}}
@php
    $none = collect($report['staff'])->firstWhere('name', \App\Actions\Report\GetReportStaff::NONE);
    $people = collect($report['staff'])->reject(fn (array $row): bool => $row['name'] === \App\Actions\Report\GetReportStaff::NONE)->values();
    $ranked = $people->filter(fn (array $row): bool => $row['completed'] > 0)->values();
    $mostSessions = max(1, (int) $people->max('completed'));
    // Second, first, third: the highest place stands in the middle. Equal numbers share a place.
    $place = fn (array $row): int => 1 + $people->filter(fn (array $other): bool => $other['completed'] > $row['completed'])->count();
    $stand = $ranked->take(3);
    $stand = $stand->count() === 3 ? collect([$stand[1], $stand[0], $stand[2]]) : $stand;
    $heights = [1 => 'h-32', 2 => 'h-24', 3 => 'h-18'];
@endphp

@if ($ranked->isEmpty())
    <section class="grid grid-cols-[minmax(0,1fr)] gap-6 overflow-clip rounded-bq-panel bg-bq-primary-light px-4 pt-5 text-bq-ink sm:px-7 sm:pt-7 @3xl/page:grid-cols-[minmax(0,1fr)_25rem]" aria-labelledby="staff-title">
        <div class="self-center @3xl/page:pb-7">
            <h2 id="staff-title" class="font-bq-display text-2xl leading-tight font-bold text-balance sm:text-3xl">Siapa yang paling banyak melayani?</h2>
            <p class="mt-2 max-w-[46ch]">{{ $people->isEmpty() ? 'Tambahkan orang yang melayani, lalu pasangkan ke booking. Setelah sesinya selesai, peringkatnya muncul di sini.' : 'Pasangkan staf ke booking. Setelah sesinya selesai pada periode ini, peringkatnya muncul di sini.' }}</p>
            <div class="mt-4.5">
                @if ($people->isEmpty())<x-ui.button variant="primary" icon="plus" :href="route('owner.services', ['tab' => 'staf'])">Tambah staf</x-ui.button>
                @else<x-ui.button variant="primary" :href="route('owner.bookings')">Buka booking</x-ui.button>@endif
            </div>
        </div>
        <div class="grid grid-cols-3 items-end gap-2.5" aria-hidden="true">
            @foreach ([['h-19', 'Sesi', 'selesai'], ['h-29', 'Uang', 'bersih'], ['h-14', 'Jam', 'terisi']] as [$height, $word, $rest])
                <div class="grid justify-items-center gap-2">
                    <span class="grid size-14 place-items-center rounded-bq-panel border-2 border-dashed border-bq-selected-border bg-bq-surface text-bq-primary"><x-owner.icon name="user" class="size-6" /></span>
                    <span class="grid w-full place-content-center rounded-t-bq-control border border-b-0 border-bq-primary-border bg-bq-surface text-center {{ $height }}"><b>{{ $word }}</b><span class="text-bq-small text-bq-text-muted">{{ $rest }}</span></span>
                </div>
            @endforeach
        </div>
    </section>
@else
    <section class="overflow-clip rounded-bq-panel bg-bq-success-bg px-4 pt-5 text-bq-ink sm:px-7 sm:pt-7 @3xl/page:grid @3xl/page:grid-cols-[minmax(0,1fr)_minmax(0,28rem)] @3xl/page:gap-8" aria-labelledby="staff-title">
        <div class="self-center @3xl/page:pb-7">
            <h2 id="staff-title" class="font-semibold">Sesi selesai oleh staf</h2>
            <p class="bq-num font-bq-display text-4xl leading-tight font-bold sm:text-5xl">{{ $number($people->sum('completed')) }} sesi</p>
            <p class="mt-1">{{ $rupiah($people->sum('revenue')) }} bersih dari {{ $ranked->count() === 1 ? 'satu orang' : $ranked->count().' orang' }}.</p>
        </div>
        <ol class="mt-5 grid items-end justify-center gap-2.5 @3xl/page:mt-0 @3xl/page:justify-end" style="grid-template-columns: repeat({{ $stand->count() }}, minmax(0, 9rem))" aria-label="Paling banyak menyelesaikan sesi">
            @foreach ($stand as $row)
                <li class="grid min-w-0 justify-items-center gap-1.5">
                    <x-ui.avatar :name="$row['name']" class="size-14 bg-bq-surface text-bq-section" />
                    <b class="block w-full truncate text-center" title="{{ $row['name'] }}">{{ $row['name'] }}</b>
                    <span @class(['grid w-full place-content-center rounded-t-bq-control text-center', $heights[$place($row)], 'bg-bq-data text-white' => $place($row) === 1, 'bg-bq-surface' => $place($row) !== 1])>
                        <span class="bq-num font-bq-display text-3xl leading-8 font-bold">{{ $number($row['completed']) }}</span><span class="text-bq-small">sesi</span>
                    </span>
                </li>
            @endforeach
        </ol>
    </section>
@endif

@if ($people->isNotEmpty())
    <section class="bq-rows overflow-clip" aria-labelledby="people-title">
        <h2 id="people-title" class="px-4 pt-4 pb-3 text-bq-section text-bq-ink sm:px-5">Semua staf</h2>
        <ul>
            @foreach ($people as $row)
                <li class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-x-3 gap-y-3 border-t border-bq-border px-4 py-3.5 sm:px-5 @3xl/page:grid-cols-[auto_minmax(0,1.2fr)_minmax(0,1fr)_minmax(0,1.2fr)_9rem] @3xl/page:gap-x-5">
                    <span aria-hidden="true" @class(['bq-num grid size-7.5 place-items-center rounded-bq-small font-bq-display font-bold', 'bg-bq-ink text-white' => $row['completed'] > 0, 'bg-bq-surface-2 text-bq-text-muted' => $row['completed'] === 0])>{{ $row['completed'] > 0 ? $place($row) : '–' }}</span>
                    <div class="flex min-w-0 items-center gap-3"><x-ui.avatar :name="$row['name']" /><b class="line-clamp-2 min-w-0 text-bq-ink" title="{{ $row['name'] }}">{{ $row['name'] }}</b></div>
                    <dl class="contents">
                        <div class="@max-3xl/page:col-span-3 @max-3xl/page:row-start-2 @3xl/page:min-w-0">
                            <div class="mb-1.5 flex justify-between gap-3"><dt class="text-bq-small text-bq-text-muted">Sesi selesai</dt><dd class="bq-num font-semibold text-bq-ink">{{ $number($row['completed']) }}</dd></div>
                            <x-ui.fill-line :value="$row['completed'] / $mostSessions * 100" label="" aria-hidden="true" />
                        </div>
                        <div class="@max-3xl/page:col-span-3 @3xl/page:min-w-0">
                            @if ($row['rate'] === null)
                                <dt class="sr-only">Jam kerja terisi</dt><dd class="text-bq-small text-bq-text-muted">Tidak ada jam kerja yang dibuka di periode ini.</dd>
                            @else
                                <div class="mb-1.5 flex justify-between gap-3" title="{{ $row['usedMinutes'] }} dari {{ $row['offeredMinutes'] }} menit"><dt class="text-bq-small text-bq-text-muted">Jam kerja terisi</dt><dd class="bq-num font-semibold text-bq-ink">{{ $percent($row['rate']) }}</dd></div>
                                <x-ui.fill-line soft :value="$row['rate']" label="" aria-hidden="true" />
                            @endif
                        </div>
                        <div class="text-right @max-3xl/page:col-start-3 @max-3xl/page:row-start-1"><dt class="text-bq-small text-bq-text-muted @max-3xl/page:sr-only">Pendapatan bersih</dt><dd class="bq-num font-bq-display text-lg leading-6 font-bold text-bq-ink">{{ $rupiah($row['revenue']) }}</dd></div>
                    </dl>
                </li>
            @endforeach
        </ul>
    </section>
@endif

@if ($none)
    <section class="bq-rows grid grid-cols-2 overflow-clip @2xl/page:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_minmax(0,1fr)]" aria-labelledby="none-title">
        <div class="flex items-center gap-3 p-4 @max-2xl/page:col-span-2 sm:p-5">
            <span aria-hidden="true" class="grid size-13 shrink-0 place-items-center rounded-bq-control bg-bq-surface-2 text-bq-text-muted"><x-owner.icon name="user" class="size-6" /></span>
            <div class="min-w-0"><h2 id="none-title" class="text-bq-section text-bq-ink">{{ $none['name'] }}</h2><p class="text-bq-small text-bq-text-muted">Booking yang tidak dipasangkan dengan siapa pun</p></div>
        </div>
        <div class="border-bq-border p-4 @max-2xl/page:border-t @2xl/page:border-l sm:p-5"><p class="text-bq-text-muted">Sesi selesai</p><p class="bq-num font-bq-display text-3xl leading-9 font-bold text-bq-ink">{{ $number($none['completed']) }}</p></div>
        <div class="min-w-0 bg-bq-success-bg p-4 text-bq-ink sm:p-5"><p>Pendapatan bersih</p><p class="bq-num font-bq-display text-2xl leading-9 font-bold break-words sm:text-3xl">{{ $rupiah($none['revenue']) }}</p></div>
    </section>
@endif

<p class="px-1 text-bq-small text-bq-text-muted">Sesi dan jam terisi menurut tanggal sesi, uang menurut tanggal bayar.@if ($people->isNotEmpty()) Jam terisi dihitung dari jam kerja yang dibuka, bukan dari semua jam buka.@endif</p>
