@extends('admin.layouts.app')

@section('title', 'Dashboard Superadmin')

@section('content')
    @php
        $waiting = $pendingPayoutCount + $pendingRefundCount;
        $peak = max([1, ...$revenuePerBulan]);
        $subscriptions = [['Aktif', $subscriptionCounts['active'], 'bg-bq-data'], ['Uji coba', $subscriptionCounts['trial'], 'bg-bq-selected-border'], ['Berakhir', $subscriptionCounts['expired'], 'bg-bq-danger-border'], ['Tanpa langganan', $subscriptionCounts['none'], 'bg-bq-border-strong']];
        $subscriptionTotal = max(1, array_sum($subscriptionCounts));
    @endphp

    <x-owner.page-header :title="$waiting > 0 ? $waiting.' transfer menunggu Anda' : 'Tidak ada transfer yang menunggu'"
        purpose="Ringkasan seluruh bisnis dan langganan di BookQu." />

    @if ($waiting > 0)
        <div class="grid gap-3 md:grid-cols-2">
            @if ($pendingPayoutCount > 0)
                <x-ui.banner tone="warning" icon="wallet"
                    title="{{ $pendingPayoutCount }} pencairan menunggu diperiksa"
                    description="Periksa rekening tujuan, lalu setujui atau tolak.">
                    <x-slot:action>
                        <x-ui.button variant="primary" :href="route('admin.payouts', ['status' => 'pending'])">Periksa pencairan</x-ui.button>
                    </x-slot:action>
                </x-ui.banner>
            @endif
            @if ($pendingRefundCount > 0)
                <x-ui.banner tone="warning" icon="card"
                    title="{{ $pendingRefundCount }} refund menunggu transfer"
                    description="Transfer ke rekening pelanggan, lalu catat referensinya.">
                    <x-slot:action>
                        <x-ui.button variant="primary" :href="route('admin.refunds')">Proses refund</x-ui.button>
                    </x-slot:action>
                </x-ui.banner>
            @endif
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <section aria-labelledby="pendapatan" class="bq-panel bq-panel-pad flex flex-col">
            <h2 id="pendapatan" class="text-bq-body text-bq-text-muted">Pendapatan langganan bulan ini</h2>
            <p class="bq-num mt-1 font-bq-display text-bq-figure font-bold text-bq-ink">{{ \App\Support\Rupiah::format($revenuebulanini) }}</p>
            <p class="text-bq-body text-bq-text-muted">{{ \App\Support\Rupiah::format($totalRevenuePlatform) }} sejak awal</p>
            <ol class="mt-5 flex h-44 grow items-stretch gap-2 md:gap-4" aria-label="Pendapatan langganan enam bulan terakhir">
                @foreach ($revenuePerBulan as $revenue)
                    <li class="flex min-w-0 grow basis-0 flex-col gap-1.5 text-center">
                        <span class="flex min-h-0 grow flex-col justify-end">
                            <span class="bq-num mb-1 truncate text-bq-small text-bq-text-muted">{{ $revenue > 0 ? number_format($revenue / 1000, 0, ',', '.').' rb' : '–' }}</span>
                            <span @class(['min-h-1 rounded-t-lg', 'bg-bq-data' => $loop->last, 'bg-bq-heat-2' => ! $loop->last]) style="height: {{ round($revenue / $peak * 80) }}%"></span>
                        </span>
                        <span @class(['text-bq-small', 'font-bold' => $loop->last, 'text-bq-text-muted' => ! $loop->last])>{{ $labelBulan[$loop->index] }}</span>
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="grid content-start gap-4">
            <section aria-labelledby="bisnis" class="bq-panel bq-panel-pad">
                <h2 id="bisnis" class="text-bq-body text-bq-text-muted">Bisnis terdaftar</h2>
                <p class="bq-num mt-1 font-bq-display text-bq-figure-small font-bold text-bq-ink">{{ number_format($totalTenant, 0, ',', '.') }}</p>
                <p class="text-bq-body text-bq-text-muted">{{ number_format($totalUser, 0, ',', '.') }} akun pemilik</p>
                <div class="mt-4 flex h-2.5 gap-0.5 overflow-hidden rounded-full bg-bq-surface-2" aria-hidden="true">
                    @foreach ($subscriptions as [$label, $count, $color])
                        @if ($count > 0)<span class="{{ $color }}" style="width: {{ $count / $subscriptionTotal * 100 }}%"></span>@endif
                    @endforeach
                </div>
                <dl class="mt-3 flex flex-wrap gap-x-5 gap-y-1.5 text-bq-body">
                    @foreach ($subscriptions as [$label, $count, $color])
                        <div class="flex items-center gap-2"><span class="size-2.5 rounded-full {{ $color }}" aria-hidden="true"></span><dt>{{ $label }}</dt><dd class="bq-num font-bold">{{ number_format($count, 0, ',', '.') }}</dd></div>
                    @endforeach
                </dl>
            </section>
            <x-ui.stat label="Pendaftar early access" :value="number_format($earlyAccessTotal, 0, ',', '.')"
                :context="number_format($earlyAccessLastWeek, 0, ',', '.').' dalam 7 hari terakhir'" :href="route('admin.early-access')" />
        </div>
    </div>

    <x-ui.panel title="Bisnis terbaru" description="10 bisnis yang terakhir mendaftar." flush>
        @if ($tenantTerbaru->isEmpty())
            <x-ui.empty title="Belum ada bisnis terdaftar" description="Bisnis baru akan muncul di sini setelah pemilik mendaftar." />
        @else
            <ul class="divide-y divide-bq-border border-t border-bq-border">
                @foreach ($tenantTerbaru as $tenant)
                    @php
                        $subscriptionStatus = $tenantStates[$tenant->id] ?? 'none';
                        [$subscriptionLabel, $subscriptionTone] = match ($subscriptionStatus) {
                            'trial' => ['Uji coba', 'brand'],
                            'active' => ['Aktif', 'success'],
                            'expired' => ['Berakhir', 'danger'],
                            default => ['Tanpa langganan', 'neutral'],
                        };
                    @endphp
                    <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1 px-4 py-3.5 text-bq-body sm:px-5 md:grid-cols-[minmax(0,3fr)_minmax(0,3fr)_9rem_7rem]">
                        <div class="min-w-0">
                            <p class="truncate text-bq-form font-bold" title="{{ $tenant->namabisnis }}">{{ $tenant->namabisnis ?? 'Tanpa nama' }}</p>
                            <p class="truncate text-bq-text-muted" title="{{ $tenant->slug }}">/{{ $tenant->slug ?? '-' }}</p>
                        </div>
                        <div class="min-w-0 max-md:order-3">
                            <p class="truncate" title="{{ $tenant->user?->namalengkap }}">{{ $tenant->user?->namalengkap ?? 'Belum ada pemilik' }}</p>
                            <p class="truncate text-bq-text-muted" title="{{ $tenant->user?->email }}">{{ $tenant->user?->email }}</p>
                        </div>
                        <div class="max-md:justify-self-end"><x-ui.badge :tone="$subscriptionTone">{{ $subscriptionLabel }}</x-ui.badge></div>
                        <p class="bq-num self-end text-right text-bq-text-muted max-md:order-4 md:self-center">{{ $tenant->created_at?->translatedFormat('j M Y') ?? '-' }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.panel>
@endsection
