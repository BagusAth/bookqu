@extends('owner.layouts.app')

@section('title', 'Unit')

{{-- Unit (owner-portal.md §8.7), conflicts first, then a picture card per unit with its day on one line. A form opens under the row of its card. --}}

@section('content')
<div class="bq-page" x-data="{ history: false }" data-refresh-after-move>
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
            <section class="flex flex-wrap items-center gap-x-3.5 gap-y-3 rounded-bq-panel bg-bq-success-bg px-4 py-3 sm:px-5" aria-label="Bentrok jadwal">
                <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-bq-control bg-bq-surface text-bq-success"><x-owner.icon name="check" class="size-5" /></span>
                <div class="min-w-0 flex-1 basis-52">
                    <p class="font-bold text-bq-ink">Tidak ada jadwal yang bentrok mulai hari ini.</p>
                    <p class="text-bq-small text-bq-text">BookQu menutup jam layanan lain saat unitnya dipakai.</p>
                </div>
                @if ($pastConflicts)<x-ui.button x-on:click="history = !history" x-bind:aria-expanded="history" aria-controls="unit-history"><span x-text="history ? 'Tutup riwayat' : 'Lihat riwayat'">Lihat riwayat</span></x-ui.button>@endif
            </section>
        @endif
        @if ($pastConflicts)
            @if ($upcomingConflicts)<div class="flex flex-wrap items-center gap-3"><p class="text-bq-text-muted">Bentrok yang sudah lewat tersimpan sebagai catatan.</p><x-ui.button x-on:click="history = !history" x-bind:aria-expanded="history" aria-controls="unit-history"><span x-text="history ? 'Tutup riwayat' : 'Lihat riwayat'">Lihat riwayat</span></x-ui.button></div>@endif
            <section id="unit-history" x-show="history" x-cloak class="bq-panel" aria-labelledby="unit-history-title">
                <x-ui.panel-head id="unit-history-title" icon="clock" :title="count($pastConflicts).' konflik lampau'" description="Sudah lewat, disimpan untuk catatan." />
                <div class="grid max-h-144 gap-3.5 overflow-y-auto p-4 sm:p-5">
                    @include('owner.units.partials.unit-conflicts', ['conflicts' => $pastConflicts])
                </div>
            </section>
        @endif
        @include('owner.units.partials.unit-form', ['unit' => null])
        <ul class="grid grid-flow-row-dense grid-cols-[minmax(0,1fr)] gap-4 @2xl/page:grid-cols-2 @4xl/page:grid-cols-3" aria-label="Daftar unit">
            @foreach ($units as $unit)
                <li class="contents">
                    @include('owner.units.partials.unit-card')
                    @include('owner.units.partials.unit-form', ['unit' => $unit])
                </li>
            @endforeach
        </ul>
    @endif
    <datalist id="unit-types"><option value="Ruangan"><option value="Lapangan"><option value="Kursi"><option value="Kendaraan"><option value="Alat"></datalist>
</div>
@endsection
