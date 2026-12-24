@extends('owner.layouts.app')

@section('title', 'Unit')

{{-- Unit (owner-portal.md §8.7), Variation 4: conflicts first, then each unit with its day on one line. Forms open in their place. --}}

@section('content')
<div class="bq-page" x-data data-refresh-after-move>
    <x-owner.page-header lift title="Unit" purpose="Ruangan dan alat yang dipakai layanan. Satu unit tidak bisa dipakai dua booking sekaligus.">
        @if ($units !== [])
            <x-slot:action><x-ui.button variant="primary" icon="plus" x-on:click="$dispatch('open-dialog', { id: 'unit-create', trigger: $el })">Tambah unit</x-ui.button></x-slot:action>
        @endif
    </x-owner.page-header>

    @if ($units === [])
        <x-owner.first-time title="Cegah satu ruangan dipesan dua kali" scene="ruang"
            description="Tambahkan ruang, lapangan, atau alat, lalu hubungkan ke layanan yang memakainya. Bila dua layanan berbagi satu ruang, BookQu menutup salah satunya sendiri.">
            <x-slot:action><x-ui.button variant="primary" icon="plus" x-on:click="$dispatch('open-dialog', { id: 'unit-create', trigger: $el })">Tambah unit</x-ui.button></x-slot:action>
        </x-owner.first-time>
        @include('owner.units.partials.unit-form', ['unit' => null])
    @else
        @if ($upcomingConflicts)
            <section class="grid gap-3.5 rounded-bq-panel border-l-4 border-bq-accent bg-bq-surface p-4 shadow-bq-card sm:px-5" aria-labelledby="conflict-title">
                <div>
                    <h2 id="conflict-title" class="flex items-center gap-2.5 text-bq-section">Konflik mendatang <span class="bq-count">{{ count($upcomingConflicts) }}</span></h2>
                    <p class="text-bq-text-muted">Satu unit dipakai dua booking. Pindahkan salah satunya{{ $upcomingConflicts[0]['is_today'] ? ' sekarang' : ' sebelum harinya' }}.</p>
                </div>
                <div class="grid gap-3.5">@include('owner.units.partials.unit-conflicts', ['conflicts' => array_slice($upcomingConflicts, 0, 1), 'upcoming' => true])</div>
                @if (count($upcomingConflicts) > 1)
                    <details class="group">
                        <summary class="bq-link inline-flex min-h-11 cursor-pointer list-none items-center gap-1.5 [&::-webkit-details-marker]:hidden"><span class="group-open:hidden">Lihat {{ count($upcomingConflicts) - 1 }} konflik lainnya</span><span class="hidden group-open:inline">Ringkas</span><x-owner.icon name="chevron-down" class="size-4 transition-transform group-open:rotate-180" /></summary>
                        <div class="grid gap-3.5 border-t border-bq-border pt-3.5">@include('owner.units.partials.unit-conflicts', ['conflicts' => array_slice($upcomingConflicts, 1), 'upcoming' => true])</div>
                    </details>
                @endif
            </section>
        @else
            <p class="flex items-center gap-2.5 rounded-bq-panel bg-bq-success-bg px-4 py-3.5 font-semibold text-bq-success sm:px-5"><x-owner.icon name="check" class="size-4.5" />Tidak ada jadwal yang bentrok mulai hari ini.</p>
        @endif
        @include('owner.units.partials.unit-form', ['unit' => null])
        <ul class="bq-rows overflow-clip" aria-label="Daftar unit">
            @foreach ($units as $unit)
                @php
                    $usage = $unit['usage_today'];
                    $hours = $usage ? rtrim(rtrim(number_format($usage['usedMinutes'] / 60, 1, ',', ''), '0'), ',') : '0';
                    $serviceNames = implode(', ', $unit['service_names']);
                @endphp
                <li @class(['not-first:border-t not-first:border-bq-border'])>
                    <div class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-x-3 gap-y-2.5 px-3.5 py-3.5 sm:gap-x-4 sm:px-5 @3xl/page:grid-cols-[auto_minmax(0,1fr)_minmax(0,1.3fr)_auto]">
                        <x-ui.service-image :src="$unit['image_url']" :name="($unit['service_names'][0] ?? '').' '.$unit['name']" @class(['size-13 rounded-bq-control', 'opacity-50 grayscale' => ! $unit['is_active']]) />
                        <div class="min-w-0">
                            <h2 class="truncate text-bq-body font-bold text-bq-ink" title="{{ $unit['name'] }}">{{ $unit['name'] }}</h2>
                            <p class="truncate text-bq-small text-bq-text-muted" title="{{ $unit['type'] }}{{ $unit['lokasi'] ? ', '.$unit['lokasi'] : '' }}, {{ $unit['kapasitas'] }} orang">{{ $unit['type'] }}{{ $unit['lokasi'] ? ', '.$unit['lokasi'] : '' }}, {{ $unit['kapasitas'] }} orang</p>
                            <p class="truncate text-bq-small text-bq-text-muted" title="{{ $serviceNames }}">{{ $serviceNames ?: 'Belum dipakai layanan' }}</p>
                        </div>
                        <div class="col-span-3 row-start-2 @3xl/page:col-span-1 @3xl/page:col-start-3 @3xl/page:row-start-1">
                            @if (! $unit['is_active'])
                                <p class="text-bq-text-muted">Nonaktif, tidak menjaga jam apa pun.</p>
                            @elseif ($unit['today'] && $usage['offeredMinutes'] > 0)
                                <div class="relative h-7 overflow-clip rounded-bq-small bg-bq-background" role="img" aria-label="Dipakai {{ $hours }} jam hari ini: {{ collect($unit['today']['blocks'])->pluck('label')->join(', ') ?: 'belum ada booking' }}">
                                    @foreach ($unit['today']['blocks'] as $block)
                                        <span @class(['absolute inset-y-0 rounded-bq-small border-x-2 border-bq-background', 'bg-bq-border-strong' => $block['state'] === 'done', 'bg-bq-accent' => $block['state'] === 'now', 'bg-bq-data' => $block['state'] === 'later']) style="left: {{ $block['left'] }}%; width: {{ $block['width'] }}%" title="{{ $block['label'] }}"></span>
                                    @endforeach
                                </div>
                                <p class="mt-1 flex justify-between text-bq-small text-bq-text-muted tabular-nums" aria-hidden="true"><span>{{ $unit['today']['from'] }}</span><span>Dipakai {{ $hours }} jam hari ini</span><span>{{ $unit['today']['to'] }}</span></p>
                            @else
                                <p class="text-bq-text-muted">Tidak ada slot hari ini.</p>
                            @endif
                        </div>
                        <x-ui.button class="col-start-3 row-start-1 @3xl/page:col-start-4" :aria-label="'Ubah '.$unit['name']" x-on:click="$dispatch('open-dialog', { id: 'unit-edit-{{ $unit['id'] }}', trigger: $el })">Ubah</x-ui.button>
                    </div>
                    @include('owner.units.partials.unit-form', ['unit' => $unit])
                </li>
            @endforeach
        </ul>
        @if ($pastConflicts)
            <details class="group bq-panel">
                <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 font-semibold sm:px-5 [&::-webkit-details-marker]:hidden">
                    {{ count($pastConflicts) }} konflik lampau <x-owner.icon name="chevron-down" class="size-4 transition-transform group-open:rotate-180" />
                </summary>
                <div class="grid gap-4 px-4 pb-4 sm:px-5">
                    <p class="text-bq-text-muted">Sudah lewat, disimpan untuk catatan.</p>
                    @include('owner.units.partials.unit-conflicts', ['conflicts' => $pastConflicts])
                </div>
            </details>
        @endif
    @endif
    <datalist id="unit-types"><option value="Ruangan"><option value="Lapangan"><option value="Kursi"><option value="Kendaraan"><option value="Alat"></datalist>
</div>
@endsection
