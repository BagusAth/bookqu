@extends('owner.layouts.app')

@section('title', 'Laporan')

{{--
    Laporan (owner-portal.md §8.13, FR-ANALYTICS-007): one period shared by every tab, the heading says what happened, and a CSV
    per tab. Figures come from App\Actions\Report\GetReport; below Basic+ the page is an offer without data (AC-LAP-03).
--}}

@php
    $rupiah = fn (float|int $value): string => \App\Support\Rupiah::format($value);
    $number = fn (int|float $value): string => number_format($value, 0, ',', '.');
    $percent = fn (float|int $value): string => str_replace(',0', '', number_format((float) $value, 1, ',', '.')).'%';
    // Short money for chart labels: 8,1 jt.
    $short = fn (float|int $value): string => match (true) {
        abs($value) >= 1000000000 => str_replace(',0', '', number_format($value / 1000000000, 1, ',', '.')).' M',
        abs($value) >= 1000000 => str_replace(',0', '', number_format($value / 1000000, 1, ',', '.')).' jt',
        abs($value) >= 1000 => number_format($value / 1000, 0, ',', '.').' rb',
        default => (string) (int) $value,
    };
    // Change against the previous period in whole percent; null when there is nothing to compare with.
    $delta = fn (int|float|null $current, int|float|null $previous): ?int => $previous === null || (float) $previous == 0.0 ? null : (int) round(((float) $current - (float) $previous) / abs((float) $previous) * 100);
    $tab = $report['tab'];
    $period = $report['period'];
    $summary = $report['summary'];
    $comparison = $report['comparison'];
    $offer = $report['locked'] || ($tab === 'staf' && $report['staffLocked']);
    $dayNames = ['Sen' => 'Senin', 'Sel' => 'Selasa', 'Rab' => 'Rabu', 'Kam' => 'Kamis', 'Jum' => 'Jumat', 'Sab' => 'Sabtu', 'Min' => 'Minggu'];
    $heading = 'Laporan';
    if (! $offer && ! $report['neverBooked']) {
        $moneyDelta = in_array($tab, ['ringkasan', 'pendapatan'], true) ? $delta($comparison['current']['net'] ?? $summary['revenue'], $comparison['net'] ?? null) : null;
        $heading = match (true) {
            $moneyDelta !== null && $tab === 'ringkasan' => 'Pendapatan '.($moneyDelta === 0 ? 'sama dengan' : ($moneyDelta > 0 ? 'naik ' : 'turun ').abs($moneyDelta).'% dari').' periode sebelumnya',
            $moneyDelta !== null => $rupiah($summary['revenue']).' bersih, '.($moneyDelta === 0 ? 'tetap' : ($moneyDelta > 0 ? 'naik ' : 'turun ').abs($moneyDelta).'%'),
            // Nothing to compare with: the figure alone, never "naik" from zero.
            in_array($tab, ['ringkasan', 'pendapatan'], true) && $summary['revenue'] > 0 => $rupiah($summary['revenue']).' bersih di periode ini',
            in_array($tab, ['ringkasan', 'pendapatan'], true) && (float) $summary['revenue'] === 0.0 => 'Belum ada pemasukan di periode ini',
            // One cell of the map below: the day and hour with the highest share of seats taken.
            // Many cells can be equally full: then the heading says so and names one of them.
            $tab === 'okupansi' && ($report['occupancy']['busiestTies'] ?? 0) > 0 => ($report['occupancy']['busiestRate'] === 100 ? 'Banyak jam penuh' : 'Beberapa jam sama ramainya').', termasuk '.$dayNames[$report['occupancy']['busiestDay']].' pukul '.$report['occupancy']['busiestHour'],
            $tab === 'okupansi' && $report['occupancy']['busiestDay'] !== null => 'Paling ramai '.$dayNames[$report['occupancy']['busiestDay']].' pukul '.$report['occupancy']['busiestHour'].', '.$report['occupancy']['busiestRate'].'% terisi',
            $tab === 'layanan' && $summary['topService'] !== null => $summary['topService'].' paling banyak dipesan',
            $tab === 'pelanggan' => $number($report['customers']['new']).' pelanggan baru, '.$number($report['customers']['returning']).' datang lagi',
            default => rtrim($report['conclusion'], '.'),
        };
    }
    $date = fn (string $day, string $format): string => \Carbon\Carbon::parse($day)->locale('id')->translatedFormat($format);
    $sameYear = substr($period['from'], 0, 4) === substr($period['to'], 0, 4);
    $purpose = $report['locked'] || $report['neverBooked'] || $offer ? ($report['neverBooked'] ? 'Terisi setelah booking pertama masuk.' : 'Contoh tampilan, bukan data Anda.')
        : $date($period['from'], $sameYear ? 'j M' : 'j M Y').' sampai '.$date($period['to'], 'j M Y').(match (true) {
            array_key_exists('net', $comparison) && (float) $comparison['net'] === 0.0 => '. Belum ada pemasukan di '.$comparison['label'].' untuk dibandingkan.',
            // A running period is compared only up to today, so the two stretches are equally long.
            $comparison['until'] !== null => '. Perbandingan memakai '.$date($period['from'], 'j M Y').' – '.$date($comparison['until'], 'j M Y').' dengan '.$comparison['label'].'.',
            default => ', dibanding '.$comparison['label'].'.',
        });
@endphp

@section('content')
<div class="bq-page">
    <x-owner.page-header :title="$heading" :purpose="$purpose" lift>
        @unless ($offer || $report['neverBooked'])
            <x-slot:action>
                <x-ui.button icon="calendar" x-data x-on:click="$dispatch('open-dialog', { id: 'periode', trigger: $el })">{{ $period['label'] }}</x-ui.button>
                <x-ui.button icon="download" :href="route('owner.analytics.export', ['tab' => $tab] + $period['query'])">Ekspor CSV</x-ui.button>
            </x-slot:action>
        @endunless
    </x-owner.page-header>

    <x-owner.tabs :tabs="$report['tabs']" :active="$tab" label="Bagian laporan" />

    @if ($tab === 'staf' && $offer)
        <x-owner.upgrade-prompt stage feature="Laporan per staf" plan="Premium" title="Lihat siapa yang paling sibuk" :points="['Booking selesai per orang', 'Pendapatan per orang', 'Jam kerja yang sudah terisi']" />
    @elseif ($offer)
        <x-owner.upgrade-prompt stage feature="Laporan" plan="Basic+" title="Lihat jam mana yang menghasilkan" description="Data booking Anda sudah tersimpan, jadi langsung terisi begitu dibuka." :points="['Jam ramai dan jam sepi', 'Layanan dan pelanggan yang paling menghasilkan', 'Ekspor ke CSV']">
            {{-- An invented business: shapes only, so nobody reads a figure as theirs. --}}
            <x-slot:art>
                <div class="rounded-bq-panel bg-bq-surface p-5"><x-ui.bars label="Contoh grafik" :items="collect([42, 58, 51, 77, 66, 90, 72])->map(fn (int $value): array => ['label' => '', 'value' => $value, 'text' => '', 'now' => false])->all()" /></div>
                <div class="rounded-bq-panel bg-bq-surface p-5"><div class="grid grid-cols-7 gap-1.5">@foreach ([0, 1, 1, 2, 3, 4, 3, 1, 1, 2, 2, 4, 4, 2, 0, 1, 2, 1, 3, 4, 3, 1, 0, 1, 2, 2, 3, 1, 0, 1, 1, 1, 2, 3, 2] as $level)<span @class(['h-7 rounded-bq-small', ['bg-bq-surface-2', 'bg-bq-heat-1', 'bg-bq-heat-2', 'bg-bq-heat-3', 'bg-bq-heat-4'][$level]])></span>@endforeach</div></div>
            </x-slot:art>
        </x-owner.upgrade-prompt>
    @elseif ($report['neverBooked'])
        <x-owner.first-time scene="video" title="Butuh sekitar satu minggu data" description="Setelah itu Anda bisa melihat jam yang ramai, layanan yang paling menghasilkan, dan pelanggan yang datang lagi."
            :hints="[['chart', 'Pendapatan', 'Naik atau turun dari bulan lalu'], ['clock', 'Jam ramai', 'Dan jam yang bisa diisi promo'], ['customers', 'Pelanggan', 'Yang baru dan yang kembali']]">
            <x-slot:action><x-ui.button variant="primary" :href="route('owner.booking-page')">Bagikan halaman booking</x-ui.button></x-slot:action>
        </x-owner.first-time>
    @else
        <x-owner.inline-form id="periode" icon="calendar" title="Periode laporan" description="Selalu dibandingkan dengan periode sebelumnya yang sama panjang." :initially-open="$period['key'] === 'kustom' && ! request()->filled('dari')">
            <nav class="flex flex-wrap gap-2" aria-label="Pilih periode">
                @foreach (\App\Support\ReportPeriod::PRESETS as $key => $label)
                    @continue($key === 'kustom')
                    <a href="{{ route('owner.analytics', ['tab' => $tab, 'periode' => $key]) }}" @if ($period['key'] === $key) aria-current="true" @endif @class(['bq-chip border border-bq-border', 'bq-chip-on' => $period['key'] === $key])>{{ $label }}</a>
                @endforeach
            </nav>
            <form id="pilih-periode" method="GET" action="{{ route('owner.analytics') }}" class="mt-4 grid max-w-xl grid-cols-[minmax(0,1fr)] gap-3 sm:grid-cols-2"
                x-data="{ from: @js($period['from']), to: @js($period['to']), get days() { return this.from && this.to ? Math.round((new Date(this.to) - new Date(this.from)) / 86400000) + 1 : 0 } }">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input type="hidden" name="periode" value="kustom">
                <x-ui.field label="Dari" for="periode-dari"><x-ui.input id="periode-dari" type="date" name="dari" x-model="from" required /></x-ui.field>
                <x-ui.field label="Sampai" for="periode-sampai"><x-ui.input id="periode-sampai" type="date" name="sampai" x-model="to" x-bind:min="from" required /></x-ui.field>
                <p class="sm:col-span-2" x-bind:class="days < 1 || days > 366 ? 'font-medium text-bq-danger' : 'text-bq-text-muted'" aria-live="polite" x-text="days < 1 ? 'Tanggal akhir harus sesudah tanggal awal.' : days + ' hari. Paling lama 366 hari.'"></p>
                <template x-teleport="#periode footer"><span class="contents"><x-ui.button x-on:click="$dispatch('close-dialog', { id: 'periode' })">Batal</x-ui.button><x-ui.button type="submit" form="pilih-periode" variant="primary" x-bind:disabled="days < 1 || days > 366">Terapkan</x-ui.button></span></template>
            </form>
            <x-slot:footer></x-slot:footer>
        </x-owner.inline-form>

        @include('owner.analytics.partials.'.match ($tab) {
            'ringkasan' => 'summary', 'pendapatan' => 'revenue', 'okupansi' => 'occupancy', 'layanan' => 'services', 'pelanggan' => 'customers', 'staf' => 'staff',
        })
    @endif
</div>
@endsection
