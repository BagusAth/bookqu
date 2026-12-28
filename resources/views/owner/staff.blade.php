@extends('owner.layouts.app')

@section('title', 'Staf')

{{-- Layanan → Staf (BQ-181 part 5, owner-portal.md §8.6), Variation 4. Data comes from App\Actions\Staff\GetStaffPage. --}}

@section('content')
<div class="bq-page" x-data>
    <x-owner.page-header lift title="Staf" :purpose="$staff === [] ? 'Orang yang melayani pelanggan.' : $usage['active'].' dari '.$usage['max'].' staf aktif di paket Anda. Pelanggan boleh memilih, atau siapa saja.'">
        @if ($staff !== [] && $usage['allowed'])
            <x-slot:action><x-ui.button variant="primary" icon="plus" x-on:click="$dispatch('open-dialog', { id: 'staff-create', trigger: $el })">Tambah staf</x-ui.button></x-slot:action>
        @endif
    </x-owner.page-header>

    @include('owner.services.tabs', ['active' => 'staf'])

    @error('staff')
        <x-ui.banner tone="danger" :title="$message" />
    @enderror
    @include('owner.staff.partials.staff-form', ['member' => null])

    @if ($staff === [])
        <x-owner.first-time title="Biarkan pelanggan memilih orangnya" scene="salon"
            description="Tambahkan orang yang melayani, misalnya barber, terapis, atau fotografer. Tanpa staf, booking tetap berjalan seperti biasa."
            :hints="[['clock', 'Jam kerja tiap orang', 'Hanya bisa dipesan saat bekerja'], ['check', 'Tidak bentrok', 'Satu orang, satu booking dalam satu waktu'], ['services', 'Layanan masing-masing', 'Pelanggan hanya melihat yang cocok']]">
            <x-slot:action><x-ui.button variant="primary" icon="plus" x-on:click="$dispatch('open-dialog', { id: 'staff-create', trigger: $el })">Tambah staf</x-ui.button></x-slot:action>
        </x-owner.first-time>
    @else
        @php $many = fn (array $names): bool => count($names) > 3; @endphp
        @if ($notices['unserved'])
            <x-ui.banner tone="warning" :title="$many($notices['unserved']) ? count($notices['unserved']).' layanan tidak bisa dibooking' : 'Tidak bisa dibooking: '.implode(', ', $notices['unserved'])"
                description="Layanan ini punya staf, tetapi semuanya nonaktif atau di luar batas paket. Aktifkan staf atau lepas staf dari layanan.">
                @includeWhen($many($notices['unserved']), 'owner.staff.partials.service-names', ['names' => $notices['unserved']])
            </x-ui.banner>
        @endif
        @if ($notices['capacity'])
            <x-ui.banner :title="$many($notices['capacity']) ? count($notices['capacity']).' layanan belum memakai semua staf' : 'Stafnya belum terpakai semua: '.implode(', ', $notices['capacity'])"
                description="Jumlah booking per slot lebih kecil dari jumlah stafnya. Ubah layanan di tab Layanan dan naikkan Booking bersamaan atau Kuota peserta supaya staf bisa melayani di jam yang sama.">
                @includeWhen($many($notices['capacity']), 'owner.staff.partials.service-names', ['names' => $notices['capacity']])
            </x-ui.banner>
        @endif
        @unless ($usage['allowed'])
            <x-owner.upgrade-prompt feature="Staf tambahan" plan="yang lebih tinggi" :description="$usage['message']" />
        @endunless

        <ul class="grid grid-cols-[minmax(0,1fr)] gap-4 @3xl/page:grid-cols-2" aria-label="Daftar staf">
            @foreach ($staff as $member)
                @php
                    $names = implode(', ', $member['service_names']);
                    $state = $member['bookable'] ? null : ($member['is_active'] ? 'Di luar batas paket' : 'Nonaktif');
                @endphp
                <li class="min-w-0 rounded-bq-panel bg-bq-surface shadow-bq-card has-[>.bq-inline:not([style*='none'])]:col-span-full">
                    <div class="grid gap-3.5 p-4 sm:p-5">
                        <div class="flex min-w-0 items-center gap-3">
                            @if ($member['image_url'])
                                <img src="{{ $member['image_url'] }}" alt="" loading="lazy" class="size-15 shrink-0 rounded-bq-control object-cover">
                            @else
                                <x-ui.avatar :name="$member['name']" class="size-15 text-bq-section" />
                            @endif
                            <div class="min-w-0 flex-1">
                                <h2 class="truncate text-bq-section" title="{{ $member['name'] }}">{{ $member['name'] }}</h2>
                                <p class="line-clamp-2 text-bq-small text-bq-text-muted" title="{{ $names }}">{{ $names ?: 'Belum punya layanan' }}</p>
                            </div>
                            <x-ui.button :aria-label="'Ubah '.$member['name']" x-on:click="$dispatch('open-dialog', { id: 'staff-edit-{{ $member['id'] }}', trigger: $el })">Ubah</x-ui.button>
                            @unless ($loop->first)
                                <x-ui.menu framed :id="'staff-actions-'.$member['id']" :label="'Tindakan '.$member['name']">
                                    <form method="POST" action="{{ route('owner.services.staff.first', $member['id']) }}" class="grid">
                                        @csrf
                                        @method('PATCH')
                                        <button role="menuitem" tabindex="-1" type="submit">Jadikan urutan pertama</button>
                                    </form>
                                </x-ui.menu>
                            @endunless
                        </div>
                        {{-- The working week: each day with its own hours, or one line when this person follows the opening hours. --}}
                        <ul class="grid grid-cols-7 gap-1 sm:gap-1.5" aria-label="Hari kerja: {{ $member['hours_label'] }}">
                            @foreach ($days as $day => $label)
                                @php
                                    $works = in_array($day, $member['work_days'], true);
                                    $hours = $works ? ($member['working_hours'][$day] ?? null) : null;
                                @endphp
                                <li @class(['rounded-bq-small py-1.5 text-center text-bq-small font-semibold', 'bg-bq-primary-light text-bq-primary' => $works, 'font-normal! text-bq-text-muted' => ! $works])>{{ mb_substr($label, 0, 3) }}@if ($member['working_hours'] !== null)<span class="bq-num block text-bq-phone-nav font-medium text-bq-text">@if ($hours){{ str_replace(':', '.', $hours['start']) }}<span class="sr-only"> sampai </span><span class="block">{{ str_replace(':', '.', $hours['end']) }}</span>@else<span class="font-normal text-bq-text-muted">Libur</span>@endif</span>@endif</li>
                            @endforeach
                        </ul>
                        @if ($member['working_hours'] === null)<p class="-mt-1.5 text-bq-small text-bq-text-muted">Mengikuti jam buka bisnis.</p>@endif
                        @if ($state === null && $member['load'] !== null)
                            <div class="grid gap-1.5 text-bq-small">
                                <p class="flex justify-between gap-3"><span class="text-bq-text-muted">Jam kerja terisi 7 hari ke depan</span><b class="tabular-nums text-bq-ink" title="{{ $member['coming'] }} booking">{{ $member['load'] }}%</b></p>
                                <x-ui.fill-line :value="$member['load']" :label="'Jam kerja '.$member['name'].' terisi '.$member['load'].' persen, '.$member['coming'].' booking'" />
                            </div>
                        @else
                            <p class="flex flex-wrap justify-between gap-x-3 text-bq-small text-bq-text-muted">
                                <span>{{ $member['coming'] > 0 ? $member['coming'].' booking 7 hari ke depan' : 'Belum ada booking 7 hari ke depan' }}</span>
                                @if ($state)<x-ui.status-dot :tone="$member['is_active'] ? 'warning' : 'neutral'">{{ $state }}</x-ui.status-dot>@endif
                            </p>
                        @endif
                    </div>
                    @include('owner.staff.partials.staff-form', ['member' => $member])
                </li>
            @endforeach
        </ul>
        @if ($closed)
            <p class="flex items-start gap-2.5 rounded-bq-panel bg-bq-primary-light px-4 py-3.5 sm:px-5"><x-owner.icon name="info" class="mt-0.5 size-4.5 shrink-0 text-bq-primary" />Semua libur {{ $closed }}, mengikuti tanggal tutup bisnis.</p>
        @endif
        <p class="text-bq-text-muted">Pelanggan melihat staf sesuai urutan ini. Satu staf melayani satu booking dalam satu waktu, di semua layanan.{{ $usage['active'] > $usage['max'] ? ' Staf teratas yang dipakai bila melebihi batas paket.' : '' }}</p>
    @endif
</div>
@endsection
