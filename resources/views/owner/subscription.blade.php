@extends('layouts.owner-layout')

@section('title', 'Paket & Tagihan')

{{--
    Paket & Tagihan (BQ-145, owner-portal.md §8.15): current plan, status and end date, usage,
    the plan comparison generated from the plan list (D-032) and billing history with invoices.
    Pemilik only (AC-PKT-03). Data from App\Actions\Subscription\GetSubscriptionOverview.
--}}

@php
    $card = 'bq-panel';
    $toneClass = fn (string $tone): string => match ($tone) {
        'success' => 'bg-bq-success-bg text-bq-success',
        'danger' => 'bg-bq-danger-bg text-bq-danger',
        'warning' => 'bg-bq-warning-bg text-bq-warning',
        default => 'bg-bq-background text-bq-text-muted ring-1 ring-inset ring-bq-border',
    };
    $statusTone = match ($statusLabel) {
        'Aktif' => 'success',
        'Uji coba' => 'warning',
        default => 'info',
    };
    $usageRows = [
        ['Layanan', 'layanan', $usage['services']],
        ['Booking online bulan ini', 'booking', $usage['bookings']],
        ['Akun tim', 'akun', $usage['team']],
    ];
@endphp

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <x-owner.page-header title="Paket & Tagihan" purpose="Paket Anda, apa yang didapat, dan riwayat pembayaran." />

    <div class="grid gap-4 lg:grid-cols-[2fr_1fr] lg:items-start">
        <x-ui.panel :title="'Paket '.$planLabel">
            @if ($statusLabel === 'Gratis')
                <p class="text-sm text-bq-text-muted">Gratis tanpa batas waktu.{{ $endDate ? ' Paket sebelumnya berakhir '.$endDate.'; semua data dan pengaturan tetap tersimpan.' : '' }}</p>
            @else
                <x-ui.figures :value="$daysRemaining.' hari'" :label="'tersisa, sampai '.$endDate"
                    context="Perpanjangan menambah masa aktif dari tanggal berakhir." class="!grid-cols-1" />
            @endif
            <x-ui.status-dot :tone="$statusTone" class="mt-3">{{ $statusLabel }}</x-ui.status-dot>
        </x-ui.panel>
        <x-ui.panel title="Pemakaian">
            <dl class="grid gap-4">
                @foreach ($usageRows as [$title, $unit, $figure])
                    @php
                        $limit = $figure['limit'];
                        $percent = $limit !== null && $limit > 0 ? min(100, (int) round($figure['used'] / $limit * 100)) : 0;
                    @endphp
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                            <dt class="text-sm text-bq-text-muted">{{ $title }}</dt>
                            <dd class="mt-0.5 text-sm font-medium bq-num text-bq-text">
                                @if ($limit === 0)
                                    {{ $figure['used'] > 0 ? $figure['used'].' '.$unit.' dijeda' : 'Mulai Basic+' }}
                                @elseif ($limit === null)
                                    {{ $figure['used'] }} {{ $unit }} · tanpa batas
                                @else
                                    {{ $figure['used'] }} dari {{ $limit }} {{ $unit }}
                                @endif
                            </dd>
                        </div>
                        @if ($limit !== null && $limit > 0)
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-bq-background" aria-hidden="true">
                                <div class="h-full rounded-full {{ $percent >= 100 ? 'bg-bq-warning' : 'bg-bq-primary' }}" style="width: {{ $percent }}%"></div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </dl>
        </x-ui.panel>
    </div>

    @if ($canRedeemCode)
        <x-ui.panel title="Punya kode uji coba?" description="Kode dari tim BookQu membuka Premium gratis untuk sementara.">
            <form method="POST" action="{{ route('owner.subscription.trial-code') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <label class="grid gap-1 text-sm">Kode <x-ui.input name="kode" :value="old('kode')" required maxlength="40" autocomplete="off" /></label>
                <x-ui.button type="submit">Pakai kode</x-ui.button>
            </form>
            <x-owner.field-error name="kode" />
        </x-ui.panel>
    @endif

    {{-- Comparison generated from the plan list (§6, D-032) --}}
    <x-ui.panel title="Bandingkan paket" description="Harga per bulan. Ganti paket berlaku sejak tanggal bayar.">
        <div class="grid gap-3" x-data="{ plan: @js(collect($comparison)->firstWhere('isCurrent', true)['key'] ?? $comparison[0]['key']) }">
            <div class="inline-flex flex-wrap gap-1 rounded-bq-control bg-bq-surface-2 p-1 md:hidden" role="group" aria-label="Pilih paket untuk dibandingkan">
                @foreach ($comparison as $paket)
                    <button type="button" class="rounded-bq-control px-3 py-1.5 text-bq-label"
                        :class="plan === @js($paket['key']) && 'bg-bq-surface text-bq-primary'"
                        :aria-pressed="plan === @js($paket['key'])" @click="plan = @js($paket['key'])">{{ $paket['label'] }}</button>
                @endforeach
            </div>
            <ul class="grid gap-4 md:grid-cols-3">
                @foreach ($comparison as $paket)
                    <li class="{{ $card }} flex-col p-4 {{ $paket['isCurrent'] ? 'ring-2 ring-bq-primary' : '' }}"
                        :class="plan === @js($paket['key']) ? 'flex' : 'hidden md:flex'">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-base font-semibold text-bq-text">{{ $paket['label'] }}</h3>
                            @if ($paket['isCurrent'])
                                <span class="rounded-full bg-bq-primary-light px-2 py-0.5 text-xs font-medium text-bq-primary">Paket Anda</span>
                            @endif
                        </div>
                        @if ($paket['planId'] === null)
                            <p class="mt-1 text-xl font-semibold text-bq-text">Gratis</p>
                        @else
                            <p class="mt-1 text-xl font-semibold bq-num text-bq-text">{{ \App\Support\Rupiah::format($paket['price']) }}<span class="text-sm font-normal text-bq-text-muted">/bulan</span></p>
                            @if ($paket['price'] < $paket['listPrice'])
                                <p class="text-bq-small text-bq-text-muted">Harga khusus pelanggan lama selama 12 bulan, lalu {{ \App\Support\Rupiah::format($paket['listPrice']) }}.</p>
                            @endif
                        @endif
                        <p class="mt-3 text-bq-small text-bq-text-muted">{{ $loop->first ? 'Termasuk:' : 'Semua di '.$comparison[$loop->index - 1]['label'].', ditambah:' }}</p>
                        <x-plan-features :plan-key="$paket['key']" class="mt-2 flex-1 text-bq-text-muted" />
                        @if ($paket['action'] !== null)
                            <a href="{{ route('owner.checkout', $paket['planId']) }}" class="mt-4 bq-btn {{ $paket['isUpgrade'] ? 'bq-btn-primary' : 'bq-btn-secondary' }}">{{ $paket['action'] }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </x-ui.panel>

    <section aria-labelledby="billing-title" class="{{ $card }}">
        <h2 id="billing-title" class="border-b border-bq-border px-4 py-3 text-base font-semibold text-bq-text">Riwayat tagihan</h2>
        @if (count($history) === 0)
            <p class="px-4 py-6 text-sm text-bq-text-muted">Belum ada tagihan.</p>
        @else
            <ul class="divide-y divide-bq-border">
                @foreach ($history as $row)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-medium bq-num text-bq-text">{{ $row['amount'] }}</p>
                            <p class="text-xs text-bq-text-muted">{{ $row['date'] }} · {{ $row['orderId'] }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="bq-badge {{ $toneClass($row['status']['tone']) }}">{{ $row['status']['label'] }}</span>
                            @if ($row['invoiceUrl'])
                                <a href="{{ $row['invoiceUrl'] }}" class="text-sm bq-link">Invoice</a>
                            @elseif ($row['payUrl'])
                                <a href="{{ $row['payUrl'] }}" class="bq-btn bq-btn-primary bq-btn-sm">Bayar sekarang</a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
