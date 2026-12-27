@extends('owner.layouts.app')

@section('title', 'Paket & Tagihan')

{{--
    Paket & Tagihan (owner-portal.md §8.15): the plan in use, what is used of it, what a move changes, and the bills.
    Pemilik only (AC-PKT-03). Figures from App\Actions\Subscription\GetSubscriptionOverview; the lists come from config/plans.php.
--}}

@php
    $cards = [['Layanan', 'layanan', $usage['services']], ['Staf', 'staf', $usage['staff']], ['Booking online bulan ini', 'booking', $usage['bookings']], ['Akun tim', 'akun', $usage['team']]];
    $quota = $usage['bookings'];
    $left = $quota['limit'] !== null ? max(0, $quota['limit'] - $quota['used']) : null;
    $running = collect($comparison)->firstWhere(fn (array $plan): bool => $plan['action'] !== null && ! $plan['isUpgrade'] && (str_starts_with($plan['action'], 'Perpanjang') || str_starts_with($plan['action'], 'Lanjutkan')));
    $upgrade = collect($comparison)->firstWhere('isUpgrade', true);
    // One main action: renewing from 30 days before the end, otherwise the next plan up.
    $renewSoon = $running && $endDate !== null && $daysRemaining <= 30;
    $endsSoon = ! $isFree && $endDate !== null && $daysRemaining <= 7;
    $mainPlan = $renewSoon || session('locked_feature') ? null : ($upgrade['key'] ?? null);
    $purpose = match (true) {
        $isFree && $endDate !== null => 'Paket sebelumnya berakhir '.$endDate.'. Semua data dan pengaturan tetap tersimpan.',
        $isFree => 'Tanpa batas waktu. '.($left !== null ? $quota['used'].' dari '.$quota['limit'].' booking online bulan ini terpakai.' : ''),
        $endDate === null => 'Paket Anda aktif.',
        $daysRemaining === 0 => 'Berakhir hari ini, '.$endDate.'.',
        default => 'Tersisa '.$daysRemaining.' hari, sampai '.$endDate.'.',
    };
@endphp

@section('content')
<div class="bq-page">
    <x-owner.page-header :title="'Anda memakai '.$planLabel.($isFree ? ', gratis' : ($statusLabel === 'Uji coba' ? ', uji coba' : ''))" :purpose="$purpose" lift>
        <x-slot:action>
            @if ($renewSoon)<x-ui.button variant="primary" :href="route('owner.checkout', $running['planId'])">{{ $running['action'] === 'Perpanjang' ? 'Perpanjang sekarang' : $running['action'] }}</x-ui.button>@endif
        </x-slot:action>
    </x-owner.page-header>

    @if ($endsSoon)
        <x-ui.banner tone="warning" :title="$planLabel.' berakhir '.($daysRemaining === 0 ? 'hari ini' : $endDate.', tinggal '.$daysRemaining.' hari')" description="Perpanjang sebelum itu supaya fiturnya tidak berhenti. Setelah lewat, bisnis Anda memakai Basic dan semua data tetap tersimpan." />
    @endif

    @if (session('locked_feature'))
        @include('owner.partials.locked-feature', ['feature' => session('locked_feature'), 'message' => session('error')])
    @endif

    @if ($isFree && $left !== null && $quota['limit'] > 0)
        @php $quotaPercent = min(100, (int) round($quota['used'] / $quota['limit'] * 100)); @endphp
        <section @class(['flex flex-wrap items-center gap-x-8 gap-y-4 rounded-bq-panel p-4 sm:p-5', 'bg-bq-warning-bg' => $quotaPercent >= 80, 'bg-bq-primary-light max-md:bg-bq-surface max-md:shadow-bq-card' => $quotaPercent < 80]) aria-labelledby="quota-title">
            <div class="min-w-0 flex-1 basis-72">
                <div class="flex flex-wrap justify-between gap-x-3"><h2 id="quota-title" class="font-bold text-bq-ink">{{ $left === 0 ? 'Booking online bulan ini habis' : 'Sisa '.$left.' booking online sampai '.now()->locale('id')->endOfMonth()->translatedFormat('j F') }}</h2><b class="bq-num text-bq-ink">{{ $quota['used'] }} dari {{ $quota['limit'] }} terpakai</b></div>
                <div class="my-2.5 h-3 overflow-hidden rounded-full bg-bq-surface max-md:bg-bq-surface-2" aria-hidden="true"><span @class(['block h-full rounded-full', 'bg-bq-accent' => $quotaPercent >= 80, 'bg-bq-data' => $quotaPercent < 80]) style="width: {{ $quotaPercent }}%"></span></div>
                <p>Kalau habis, halaman booking mengarahkan pelanggan ke WhatsApp Anda sampai tanggal 1. Booking yang Anda catat sendiri tidak dihitung.</p>
            </div>
            @if ($upgrade && $upgrade['planId'])<a class="bq-link inline-flex min-h-11 items-center font-semibold" href="{{ route('owner.checkout', $upgrade['planId']) }}">Naik ke {{ $upgrade['label'] }}, {{ \App\Support\Rupiah::format($upgrade['price']) }}</a>@endif
        </section>
    @endif

    <dl class="grid grid-cols-2 gap-3 @2xl/page:grid-cols-4 sm:gap-4" aria-label="Pemakaian">
        @foreach ($cards as [$title, $unit, $figure])
            @php $limit = $figure['limit']; $percent = $limit ? min(100, (int) round($figure['used'] / $limit * 100)) : 0; $over = $limit ? max(0, $figure['used'] - $limit) : 0; @endphp
            <div class="bq-rows p-4">
                <dt class="text-bq-text-muted">{{ $title }}</dt>
                <dd class="bq-num text-bq-form font-bold text-bq-ink">
                    @if ($limit === 0){{ $figure['used'] > 0 ? $figure['used'].' '.$unit.' dijeda' : 'Mulai Basic+' }}@elseif ($limit === null){{ $figure['used'] }} {{ $unit }}<span class="block text-bq-small font-normal text-bq-text-muted">Tanpa batas</span>@else{{ $figure['used'] }} dari {{ $limit }} {{ $unit }}@endif
                    @if ($limit)<x-ui.fill-line :value="$percent" :label="$percent.' persen terpakai'" :now="$over > 0" class="mt-2.5" />@endif
                    @if ($over > 0)<span class="mt-1.5 block text-bq-small font-semibold text-bq-warning">{{ $over }} di atas batas paket</span>@endif
                </dd>
            </div>
        @endforeach
    </dl>

    @if ($earlyAccessOffer)
        <section class="flex flex-wrap items-center gap-x-6 gap-y-3 rounded-bq-panel bg-bq-primary-light p-4 sm:p-5" aria-labelledby="early-access-title">
            <div class="min-w-0 flex-1 basis-72"><h2 id="early-access-title" class="text-bq-section text-bq-ink">Premium gratis 30 hari untuk Anda</h2><p class="text-bq-text-muted">Anda terdaftar di early access. Bisa dipakai satu kali; setelah itu bisnis Anda kembali ke Basic dan semua data tetap tersimpan.</p></div>
            <form method="POST" action="{{ route('owner.subscription.early-access') }}">@csrf<x-ui.button type="submit">Mulai Premium gratis</x-ui.button></form>
        </section>
    @endif

    @if ($canRedeemCode)
        <section class="bq-rows flex flex-wrap items-end gap-x-6 gap-y-3 p-4 sm:p-5" aria-labelledby="code-title">
            <div class="min-w-0 flex-1 basis-64 self-center"><h2 id="code-title" class="text-bq-section text-bq-ink">Punya kode uji coba?</h2><p class="text-bq-text-muted">Kode dari tim BookQu membuka Premium gratis untuk sementara.</p></div>
            <form method="POST" action="{{ route('owner.subscription.trial-code') }}" class="flex flex-1 basis-72 items-start gap-2">
                @csrf
                <div class="min-w-0 flex-1"><x-ui.input name="kode" :value="old('kode')" required maxlength="40" autocomplete="off" autocapitalize="characters" aria-label="Kode uji coba" placeholder="Tulis kode" /><x-owner.field-error name="kode" /></div>
                <x-ui.button type="submit">Pakai kode</x-ui.button>
            </form>
        </section>
    @endif

    @foreach ($comparison as $paket)
        @continue($paket['changes'] === [])
        <x-owner.inline-form :id="'pindah-'.$paket['key']" :title="'Pindah ke '.$paket['label']"
            :description="$paket['planId'] === null || $paket['price'] <= 0 ? 'Berlaku sendiri bila '.$planLabel.' tidak diperpanjang'.($endDate ? ' setelah '.$endDate : '').'. Tidak perlu melakukan apa pun.' : \App\Support\Rupiah::format($paket['price']).' per bulan. Berlaku sejak hari Anda membayar, sisa hari '.$planLabel.' tidak ikut pindah.'">
            <div class="overflow-x-auto">
                <table class="w-full max-w-3xl">
                    <thead><tr class="text-left text-bq-small text-bq-text-muted"><th class="py-2 pr-3 font-medium"><span class="sr-only">Yang dibandingkan</span></th><th class="py-2 pr-3 font-medium">Sekarang, {{ $planLabel }}</th><th class="py-2 font-medium">Nanti, {{ $paket['label'] }}</th></tr></thead>
                    <tbody>@foreach ($paket['changes'] as $row)<tr class="border-t border-bq-border"><th scope="row" class="py-2.5 pr-3 text-left font-semibold text-bq-ink">{{ $row['label'] }}</th><td class="py-2.5 pr-3">{{ $row['now'] }}</td><td @class(['py-2.5 font-semibold max-sm:whitespace-nowrap', 'text-bq-danger' => str_contains($row['then'], 'dijeda'), 'text-bq-text-muted' => $row['then'] === 'Tidak ada', 'text-bq-success' => ! $row['lost'], 'text-bq-ink' => $row['lost'] && $row['then'] !== 'Tidak ada' && ! str_contains($row['then'], 'dijeda')])>@if ($row['then'] === 'Tidak ada')<x-owner.icon name="x" class="mr-1.5 inline size-4 align-[-3px]" />@endif{{ $row['then'] }}</td></tr>@endforeach</tbody>
                </table>
            </div>
            <p class="mt-4 flex max-w-3xl gap-2.5 rounded-bq-control bg-bq-success-bg px-4 py-3 text-bq-success"><x-owner.icon name="check" class="mt-0.5 size-4.5 shrink-0" /><span>Data tidak ada yang dihapus. Yang dijeda aktif lagi begitu Anda kembali ke {{ $planLabel }}.</span></p>
            <x-slot:footer>
                <x-ui.button :variant="$paket['action'] ? 'primary' : 'secondary'" x-on:click="hide()">{{ $paket['action'] ? 'Tetap '.$planLabel : 'Tutup' }}</x-ui.button>
                @if ($paket['action'] && $paket['planId'])<x-ui.button :href="route('owner.checkout', $paket['planId'])">Pilih {{ $paket['label'] }}</x-ui.button>@endif
            </x-slot:footer>
        </x-owner.inline-form>
    @endforeach

    <section id="paket" class="scroll-mt-20" aria-label="Bandingkan paket">
        <ul class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @3xl/page:grid-cols-3 @3xl/page:items-stretch">
            @foreach ($comparison as $paket)
                <li @class(['flex flex-col rounded-bq-panel p-5 shadow-bq-card', 'border border-bq-selected-border bg-bq-primary-light @max-3xl/page:order-first' => $paket['isCurrent'], 'bg-bq-surface' => ! $paket['isCurrent']])>
                    <div class="flex items-center justify-between gap-2"><h2 class="text-bq-section text-bq-ink">{{ $paket['label'] }}</h2>@if ($paket['isCurrent'])<span class="rounded-full bg-bq-surface px-3 py-1 text-bq-small font-bold text-bq-primary">Paket Anda</span>@endif</div>
                    <p class="bq-num mt-2 text-4xl font-bold text-bq-ink">{{ $paket['planId'] === null || $paket['price'] <= 0 ? 'Gratis' : \App\Support\Rupiah::format($paket['price']) }}@if ($paket['planId'] !== null && $paket['price'] > 0)<span class="font-sans text-bq-body font-normal text-bq-text-muted"> per bulan</span>@endif</p>
                    @if ($paket['price'] < $paket['listPrice'])<p class="text-bq-text-muted">Harga khusus pelanggan lama selama 12 bulan, lalu {{ \App\Support\Rupiah::format($paket['listPrice']) }}.</p>@endif
                    <p class="mt-4 text-bq-text-muted">{{ $loop->first ? 'Termasuk:' : 'Semua di '.$comparison[$loop->index - 1]['label'].', ditambah:' }}</p>
                    <x-plan-features :plan-key="$paket['key']" :short="4" class="mt-2 mb-5 flex-1 text-bq-text" />
                    @if ($paket['changes'] !== [])
                        <x-ui.button x-data x-on:click="$dispatch('open-dialog', { id: 'pindah-{{ $paket['key'] }}', trigger: $el })">Lihat yang berubah</x-ui.button>
                    @elseif ($paket['action'] !== null)
                        <x-ui.button :variant="$paket['key'] === $mainPlan ? 'primary' : 'secondary'" :href="route('owner.checkout', $paket['planId'])">{{ $paket['action'] }}</x-ui.button>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    <section class="bq-rows" aria-labelledby="billing-title">
        <h2 id="billing-title" class="px-4 py-4 text-bq-section text-bq-ink sm:px-5">Tagihan</h2>
        @if (count($history) === 0)
            <p class="border-t border-bq-border px-4 py-4 text-bq-text-muted sm:px-5">Belum ada tagihan. Setiap pembayaran paket dan invoicenya tersimpan di sini.</p>
        @else
            <ul class="border-t border-bq-border">
                @foreach ($history as $row)
                    <li class="bq-row flex-wrap">
                        <div class="min-w-0 flex-1 basis-44"><b class="block text-bq-ink">{{ $row['plan'] }}, 1 bulan</b><span class="block truncate text-bq-small text-bq-text-muted" title="{{ $row['orderId'] }}">{{ $row['date'] }}, {{ $row['orderId'] }}</span></div>
                        <x-ui.status-dot :tone="$row['status']['tone']">{{ $row['status']['label'] }}</x-ui.status-dot>
                        <b class="bq-num text-bq-ink">{{ $row['amount'] }}</b>
                        @if ($row['invoiceUrl'])<x-ui.button :href="$row['invoiceUrl']" aria-label="Lihat invoice {{ $row['orderId'] }}">Invoice</x-ui.button>@elseif ($row['payUrl'])<x-ui.button :href="$row['payUrl']">Bayar sekarang</x-ui.button>@endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
