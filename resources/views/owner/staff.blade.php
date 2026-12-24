@extends('layouts.owner-layout')

@section('title', 'Staf')

@section('content')
{{-- Layanan → Staf (BQ-181 part 5, owner-portal.md §8.6). Data comes from App\Actions\Staff\GetStaffPage. --}}
<div class="mx-auto max-w-7xl space-y-5" x-data
    @if ($errors->any() && str_starts_with((string) old('_form'), 'staff-')) x-init="$nextTick(() => $dispatch('open-dialog', { id: @js(old('_form')) }))" @endif>
    <x-owner.page-header title="Layanan" purpose="Yang Anda jual: harga, durasi, kapasitas dan tambahan.">
        <x-slot:action>
            <x-ui.button variant="primary" icon="plus" x-on:click="$dispatch('open-dialog', { id: 'staff-create', trigger: $el })">Tambah staf</x-ui.button>
        </x-slot:action>
    </x-owner.page-header>

    @include('owner.services.tabs', ['active' => 'staf'])

    @error('staff')
        <x-ui.banner tone="danger" :title="$message" />
    @enderror
    @if ($notices['unserved'])
        <x-ui.banner tone="warning" title="Tidak bisa dibooking: {{ implode(', ', $notices['unserved']) }}"
            description="Layanan ini punya staf, tetapi semuanya nonaktif atau di luar batas paket. Aktifkan staf atau lepas staf dari layanan." />
    @endif
    @if ($notices['capacity'])
        <x-ui.banner title="Stafnya belum terpakai semua: {{ implode(', ', $notices['capacity']) }}"
            description="Jumlah booking per slot lebih kecil dari jumlah stafnya. Ubah layanan di tab Layanan dan naikkan Booking bersamaan atau Kuota peserta supaya staf bisa melayani di jam yang sama." />
    @endif
    @unless ($usage['allowed'])
        <x-owner.upgrade-prompt feature="Staf tambahan" plan="yang lebih tinggi" :description="$usage['message']" />
    @endunless

    @if ($staff === [])
        <section class="bq-panel">
            <x-ui.empty title="Belum ada staf" description="Tambahkan orang yang melayani pelanggan, misalnya barber atau terapis. Tanpa staf, booking berjalan seperti biasa." icon="customers">
                <x-slot:action><x-ui.button variant="primary" icon="plus" x-on:click="$dispatch('open-dialog', { id: 'staff-create', trigger: $el })">Tambah staf</x-ui.button></x-slot:action>
            </x-ui.empty>
        </section>
    @else
        <x-ui.table :columns="['Staf', 'Layanan', 'Jam kerja', 'Status']" widths="minmax(200px, 2fr) auto auto auto" label="Daftar staf" actions>
            <x-slot:note>
                <x-ui.table-note>Satu staf melayani satu booking dalam satu waktu, di semua layanan. <x-slot:action><span class="bq-num font-semibold">{{ $usage['active'] }} dari {{ $usage['max'] }} staf aktif</span></x-slot:action></x-ui.table-note>
            </x-slot:note>
            @foreach ($staff as $member)
                <x-ui.table.row :two-lines="true" :muted="! $member['bookable']">
                    <x-ui.table.cell phone="main" :title="$member['name']">
                        <button type="button" class="max-w-full truncate text-left font-semibold text-bq-ink hover:text-bq-primary"
                            x-on:click="$dispatch('open-dialog', { id: 'staff-edit-{{ $member['id'] }}', trigger: $el })">{{ $member['name'] }}</button>
                        <x-slot:subtitle><span class="block truncate md:hidden">{{ count($member['service_names']) }} layanan · {{ $member['hours_label'] }}</span></x-slot:subtitle>
                    </x-ui.table.cell>
                    <x-ui.table.cell :title="implode(', ', $member['service_names'])"><span class="whitespace-nowrap">{{ count($member['service_names']) }} layanan</span></x-ui.table.cell>
                    <x-ui.table.cell :title="$member['hours_label']">{{ $member['hours_label'] }}</x-ui.table.cell>
                    <x-ui.table.cell phone="end">
                        @if ($member['bookable'])
                            <x-ui.status-dot tone="success">Bisa dibooking</x-ui.status-dot>
                        @elseif ($member['is_active'])
                            <x-ui.status-dot tone="warning">Di luar batas paket</x-ui.status-dot>
                        @else
                            <x-ui.status-dot tone="neutral">Nonaktif</x-ui.status-dot>
                        @endif
                    </x-ui.table.cell>
                    <x-slot:action>
                        <x-ui.menu :id="'staff-actions-'.$member['id']" :label="'Tindakan '.$member['name']">
                            <button role="menuitem" tabindex="-1" type="button" class="text-bq-primary"
                                x-on:click="$dispatch('open-dialog', { id: 'staff-edit-{{ $member['id'] }}', trigger: $el })">Ubah</button>
                            @unless ($loop->first)
                                <form method="POST" action="{{ route('owner.services.staff.first', $member['id']) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button role="menuitem" tabindex="-1" type="submit" class="text-bq-primary">Jadikan urutan pertama</button>
                                </form>
                            @endunless
                            @if ($member['deletable'])
                                <form id="delete-staff-{{ $member['id'] }}" method="POST" action="{{ route('owner.services.staff.destroy', $member['id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button role="menuitem" tabindex="-1" type="button" class="text-bq-danger"
                                        x-on:click="$dispatch('open-confirm', { title: 'Hapus staf?', message: {{ \Illuminate\Support\Js::from('Hapus '.$member['name'].' dari daftar staf?') }}, formId: $el.form.id, tone: 'danger' })">Hapus</button>
                                </form>
                            @endif
                        </x-ui.menu>
                    </x-slot:action>
                </x-ui.table.row>
            @endforeach
        </x-ui.table>
        <p class="text-bq-small text-bq-text-muted">Pelanggan melihat staf sesuai urutan ini. Jika staf aktif melebihi batas paket, staf teratas yang dipakai.</p>
    @endif
</div>

<x-owner.drawer id="staff-create" title="Tambah staf">
    @include('owner.partials.staff-form', ['member' => null])
</x-owner.drawer>
@foreach ($staff as $member)
    <x-owner.drawer id="staff-edit-{{ $member['id'] }}" title="Ubah staf">
        @include('owner.partials.staff-form', ['member' => $member])
    </x-owner.drawer>
@endforeach
@endsection
