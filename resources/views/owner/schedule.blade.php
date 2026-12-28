@extends('owner.layouts.app')

@section('title', 'Jam Buka & Harga')

@push('head')
    @vite('resources/js/owner/schedule.js')
@endpush

{{-- Jam Buka & Harga (owner-portal.md §8.8), Variation 4: each tab says what it is about; forms open in their place. --}}
@php
    $short = $overview['short'];
    $runwayText = $overview['open_until_label'] ? 'Slot terbuka sampai '.$overview['open_until_label'].'.' : 'Belum ada slot terbuka.';
    [$heading, $purpose] = match ($tab) {
        'prices' => ['Harga', 'Harga dasar diatur di Layanan. Di sini Anda menambah aturan di atasnya.'],
        'closed' => ['Libur dan tutup', 'Pelanggan tidak bisa memesan di tanggal ini.'],
        'slots' => ['Slot', $runwayText.' Satu slot adalah satu waktu mulai yang bisa dipesan.'],
        default => ['Jam Buka & Harga', $runwayText.' '.($overview['auto_open'] > 0
            ? $overview['auto_open'].' dari '.$overview['services'].' layanan dibuka otomatis setiap hari.'
            : 'Slot otomatis belum dinyalakan.')],
    };
@endphp

@section('content')
<div class="bq-page" x-data data-refresh-after-move>
    <x-owner.page-header lift :title="$heading" :purpose="$purpose">
        @if ($tab === 'slots' && $daftarlayanan->isNotEmpty())
            <x-slot:action>
                <x-ui.button variant="primary" icon="plus" x-on:click="$dispatch('open-dialog', { id: 'slot-bulk', trigger: $el })">Buka slot sekaligus</x-ui.button>
            </x-slot:action>
        @elseif ($tab === 'closed')
            <x-slot:action>
                <x-ui.button variant="primary" icon="plus" x-on:click="$dispatch('open-dialog', { id: 'close-date', trigger: $el })">Tutup tanggal</x-ui.button>
            </x-slot:action>
        @endif
    </x-owner.page-header>

    <x-owner.tabs :tabs="$tabs" :active="$tab" />

    {{-- The Slot tab marks these services in its own rows, so there the warning is only for a business without any slot. --}}
    @if ($short !== [] && ($tab === 'hours' || ($tab === 'slots' && $overview['open_until'] === null)) && ! request()->boolean('buat'))
        @php
            $only = count($short) === 1 ? $short[0] : null;
            $target = $only ?? $short[0];
            $manual = collect($short)->where('auto_open', false)->count();
            $reasons = collect($short)->pluck('reason')->unique();
            $title = match (true) {
                $only !== null => $only['service'].': '.$only['problem'],
                $reasons->all() === ['unopened'] => count($short).' layanan belum punya slot',
                $reasons->all() === ['taken'] => count($short).' layanan tidak punya jam kosong 7 hari ke depan',
                $reasons->all() === ['ending'] => 'Slot '.count($short).' layanan hampir habis',
                default => count($short).' layanan perlu slot baru',
            };
        @endphp
        <x-ui.banner tone="warning"
            :title="$title"
            :description="($only ? ($only['next_open_label'] ? 'Jam kosong berikutnya '.$only['next_open_label'].'. ' : '') : collect($short)->pluck('service')->take(3)->join(', ').(count($short) > 3 ? ', dan '.(count($short) - 3).' lainnya' : '').'. ')
                .($manual > 0 ? 'Buka slot baru, atau nyalakan slot otomatis '.($tab === 'hours' ? 'di bawah.' : 'di tab Jam buka.') : 'Slot otomatis dibuka saat jam buka disimpan, lalu tiap malam. Kalau masih kosong, periksa jam buka dan tanggal tutup.')">
            <x-slot:action>
                <x-ui.button :href="route('owner.schedule', ['tab' => 'slots', 'buat' => 1, 'layanan' => $target['service_id']])">Buka slot</x-ui.button>
            </x-slot:action>
        </x-ui.banner>
    @endif

    @include('owner.schedule.' . $tab)
</div>
@endsection
