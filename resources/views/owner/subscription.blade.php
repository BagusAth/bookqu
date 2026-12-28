@extends('owner.layouts.app')

@section('title', 'Paket & Tagihan')

{{--
    Paket & Tagihan (owner-portal.md §8.15): the plan in use, what is used of it, what a move changes, and the bills.
    Pemilik only (AC-PKT-03). Figures from App\Actions\Subscription\GetSubscriptionOverview; the lists come from config/plans.php.
--}}

@php
    $rupiah = fn (float|int $value): string => \App\Support\Rupiah::format($value);
    $cards = [['services', 'layanan', $usage['services']], ['bookings', 'booking online bulan ini', $usage['bookings']], ['customers', 'akun tim', $usage['team']], ['user', 'staf', $usage['staff']]];
    $quota = $usage['bookings'];
    $left = $quota['limit'] !== null ? max(0, $quota['limit'] - $quota['used']) : null;
    $running = collect($comparison)->firstWhere(fn (array $plan): bool => $plan['action'] !== null && ! $plan['isUpgrade'] && (str_starts_with($plan['action'], 'Perpanjang') || str_starts_with($plan['action'], 'Lanjutkan')));
    $upgrade = collect($comparison)->firstWhere('isUpgrade', true);
    $isTrial = $statusLabel === 'Uji coba';
    // One main action: a bill that waits for its payment, else renewing from 30 days before the end, for a free plan the next plan up in the band, otherwise the next plan up in the table.
    $renewSoon = $running && $endDate !== null && $daysRemaining <= 30;
    $endsSoon = ! $isFree && $endDate !== null && $daysRemaining <= 7;
    $mainPlan = $openBill || $renewSoon || $isFree || session('locked_feature') ? null : ($upgrade['key'] ?? null);
    $purpose = match (true) {
        $isFree && $endDate !== null => 'Paket sebelumnya berakhir '.$endDate.'. Semua data dan pengaturan tetap tersimpan.',
        $isFree => 'Tanpa batas waktu.',
        $endDate === null => 'Paket Anda aktif.',
        $endsSoon => $planLabel.' berakhir '.($daysRemaining === 0 ? 'hari ini' : $endDate.', tinggal '.$daysRemaining.' hari').'.',
        default => 'Tersisa '.$daysRemaining.' hari, sampai '.$endDate.'.',
    };
@endphp

@section('content')
<div class="bq-page">
    <x-owner.page-header :title="'Anda memakai '.$planLabel.($isFree ? ', gratis' : ($isTrial ? ', uji coba' : ''))" :purpose="$purpose" lift />

    @if ($openBill)
        <section class="flex flex-wrap items-center gap-x-4 gap-y-3 rounded-bq-panel bg-bq-accent-bg p-4 sm:px-5" aria-labelledby="open-bill-title">
            <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-bq-control bg-bq-surface text-bq-warning"><x-owner.icon name="card" /></span>
            <div class="min-w-0 flex-1 basis-52"><h2 id="open-bill-title" class="font-bold text-bq-ink">Tagihan {{ $openBill['amount'] }} belum dibayar</h2><p class="text-bq-small text-bq-text">Paket {{ $openBill['plan'] }}, dibuat {{ $openBill['date'] }}. Paketnya aktif begitu Anda membayar.</p></div>
            <a href="{{ $openBill['payUrl'] }}" class="bq-btn bg-bq-primary text-white hover:bg-bq-primary-hover max-sm:w-full">Bayar sekarang</a>
        </section>
    @endif

    @if (session('locked_feature'))
        @include('owner.partials.locked-feature', ['feature' => session('locked_feature'), 'message' => session('error')])
    @endif

    @if (! $isFree)
        <section @class(['rounded-bq-panel p-4 sm:p-6', 'bg-bq-accent-bg' => $endsSoon, 'bg-bq-primary-light max-md:bg-bq-surface max-md:shadow-bq-card' => ! $endsSoon]) aria-labelledby="period-title">
            <div class="flex flex-wrap items-center justify-between gap-x-8 gap-y-3">
                <div class="min-w-0 flex-1 basis-72">
                    <p class="font-semibold text-bq-ink">{{ $isTrial ? 'Uji coba '.$planLabel.', gratis' : $planLabel.($running && $running['isCurrent'] ? ', '.$rupiah($running['price']).' per bulan' : '') }}</p>
                    <h2 id="period-title" class="bq-num font-bq-display text-bq-figure font-bold text-bq-ink sm:text-[3.25rem]/14">{{ $endDate === null ? 'Aktif' : ($daysRemaining === 0 ? 'Hari terakhir' : $daysRemaining.' hari lagi') }}</h2>
                    @if ($endDate !== null)
                        <p class="max-w-2xl text-pretty">
                            @if ($isTrial)Berakhir {{ $endDate }}. Setelah itu bisnis Anda memakai Basic dan semua data tetap tersimpan.
                            @elseif ($endsSoon)Berakhir {{ $endDate }}. Perpanjang sebelum itu supaya fiturnya tidak berhenti. Setelah lewat, bisnis Anda memakai Basic dan semua data tetap tersimpan.
                            @elseif ($running && ! $running['isCurrent'])Berakhir {{ $endDate }}. Perpanjangan berikutnya memakai paket {{ $running['label'] }}.
                            @else Berakhir {{ $endDate }}. Memperpanjang menambah dari tanggal itu.@endif
                        </p>
                    @endif
                </div>
                @if ($running)<a href="{{ route('owner.checkout', $running['planId']) }}" @class(['bq-btn max-sm:w-full', 'bq-btn-secondary' => ! $renewSoon || $openBill, 'bg-bq-primary text-white hover:bg-bq-primary-hover' => $renewSoon && ! $openBill])>{{ $running['action'] === 'Perpanjang' && $renewSoon ? 'Perpanjang sekarang' : $running['action'] }}</a>@endif
            </div>
            @if (count($timeline) > 1)
                {{-- A scale in days: the first stop is today, the last the end of the plan. --}}
                <ol class="relative mt-5 h-10" aria-label="Perjalanan paket sampai {{ $endDate }}">
                    <li aria-hidden="true" @class(['absolute inset-x-0 top-1.25 h-1 rounded-full', 'bg-bq-primary' => ! $endsSoon, 'bg-bq-warning-dot' => $endsSoon])></li>
                    @foreach ($timeline as $stop)
                        <li @class(['absolute top-0 flex flex-col gap-1.5', 'items-center -translate-x-1/2' => ! $loop->first && ! $loop->last, 'items-end -translate-x-full' => $loop->last]) style="left: {{ $stop['at'] }}%">
                            <span aria-hidden="true" @class(['block size-3.5 rounded-full ring-2', 'bg-bq-accent ring-bq-warning-dot' => $loop->first, 'bg-bq-surface' => ! $loop->first, 'ring-bq-primary' => ! $loop->first && ! $endsSoon, 'ring-bq-warning-dot' => ! $loop->first && $endsSoon])></span>
                            <span @class(['block text-bq-small whitespace-nowrap text-bq-ink', 'font-bold' => $loop->first || $loop->last, 'font-medium' => ! $loop->first && ! $loop->last])>@if ($loop->first)<span class="max-sm:sr-only">Hari ini</span><span aria-hidden="true" class="sm:hidden">Kini</span>@else{{ $stop['label'] }}@endif</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    @elseif ($left !== null && $quota['limit'] > 0)
        @php $quotaPercent = min(100, (int) round($quota['used'] / $quota['limit'] * 100)); $tight = $quotaPercent >= 80; @endphp
        <section @class(['rounded-bq-panel p-4 sm:p-6', 'bg-bq-accent-bg' => $tight, 'bg-bq-primary-light max-md:bg-bq-surface max-md:shadow-bq-card' => ! $tight]) aria-labelledby="quota-title">
            <div class="flex flex-wrap items-center justify-between gap-x-8 gap-y-3">
                <div class="min-w-0 flex-1 basis-72">
                    <p class="font-semibold text-bq-ink">{{ $planLabel }}, gratis selamanya</p>
                    <h2 id="quota-title" class="bq-num font-bq-display text-bq-figure font-bold text-balance text-bq-ink sm:text-[3.25rem]/14">{{ $left === 0 ? 'Booking online habis' : $left.' booking online lagi' }}</h2>
                    <p class="max-w-2xl text-pretty">{{ $left === 0 ? 'Halaman booking sekarang mengarahkan pelanggan ke WhatsApp Anda sampai tanggal 1.' : 'Sampai '.now()->locale('id')->endOfMonth()->translatedFormat('j F').'. Kalau habis, halaman booking mengarahkan pelanggan ke WhatsApp Anda sampai tanggal 1.' }} Booking yang Anda catat sendiri tidak dihitung.</p>
                </div>
                @if ($upgrade && $upgrade['planId'])<a href="{{ route('owner.checkout', $upgrade['planId']) }}" @class(['bq-btn max-sm:w-full', 'bq-btn-secondary' => session('locked_feature') || $openBill, 'bg-bq-primary text-white hover:bg-bq-primary-hover' => ! session('locked_feature') && ! $openBill])>Naik ke {{ $upgrade['label'] }}, {{ $rupiah($upgrade['price']) }}</a>@endif
            </div>
            <div class="mt-5 h-3.5 overflow-hidden rounded-full bg-bq-surface max-md:bg-bq-surface-2" aria-hidden="true"><span @class(['block h-full rounded-full', 'bg-bq-accent' => $tight, 'bg-bq-data' => ! $tight]) style="width: {{ $quotaPercent }}%"></span></div>
            <p class="mt-2 flex justify-between gap-3 text-bq-small text-bq-ink"><b class="bq-num">{{ $quota['used'] }} terpakai</b><span class="bq-num">{{ $quota['limit'] }} per bulan</span></p>
        </section>
    @endif

    <dl class="grid grid-cols-2 gap-3 sm:gap-4 @3xl/page:grid-cols-4" aria-label="Pemakaian">
        @foreach ($cards as [$icon, $unit, $figure])
            @php $limit = $figure['limit']; $over = $limit ? max(0, $figure['used'] - $limit) : 0; @endphp
            <div class="bq-rows flex flex-col justify-between gap-3.5 p-4 sm:p-5">
                <div class="flex min-h-7 items-center justify-between gap-3 sm:min-h-9.5">
                    <span aria-hidden="true" class="hidden size-9.5 shrink-0 place-items-center rounded-bq-control bg-bq-primary-light text-bq-primary sm:grid"><x-owner.icon :name="$icon" class="size-5" /></span>
                    @if ($limit === null)<x-ui.badge tone="success">Tanpa batas</x-ui.badge>
                    @elseif ($limit === 0)<x-ui.badge>Mulai Basic+</x-ui.badge>
                    @elseif ($limit <= 12)<span aria-hidden="true" class="flex w-full max-w-24 gap-0.75">@for ($place = 1; $place <= $limit; $place++)<span @class(['h-2.5 flex-1 rounded-sm', 'bg-bq-accent' => $over > 0, 'bg-bq-data' => $over === 0 && $place <= $figure['used'], 'bg-bq-surface-2 shadow-[inset_0_0_0_1px_var(--color-bq-border)]' => $over === 0 && $place > $figure['used']])></span>@endfor</span>
                    @else<x-ui.fill-line class="max-w-24" :value="$figure['used'] / $limit * 100" :label="$figure['used'].' dari '.$limit.' terpakai'" :now="$over > 0" />@endif
                </div>
                <div class="flex flex-col-reverse justify-end">
                    <dt class="text-bq-text-muted">{{ $unit }}</dt>
                    <dd class="bq-num font-bq-display text-3xl font-bold text-bq-ink">{{ $limit ? $figure['used'].' dari '.$limit : ($limit === 0 && $figure['used'] === 0 ? 'Belum ada' : $figure['used']) }}</dd>
                </div>
                @if ($over > 0 || ($limit === 0 && $figure['used'] > 0))<p class="-mt-2 text-bq-small font-semibold text-bq-warning">{{ $limit === 0 ? 'Dijeda sampai Anda naik paket' : $over.' di atas batas paket' }}</p>@endif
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

    @php $shownFirst = $upgrade['key'] ?? collect($comparison)->firstWhere('isCurrent', true)['key'] ?? $comparison[0]['key']; @endphp
    <section id="paket" class="bq-rows scroll-mt-20 overflow-clip" aria-labelledby="compare-title" x-data="{ plan: @js($shownFirst) }">
        <div class="grid gap-3 p-4 sm:p-5 @3xl/page:hidden">
            <h2 class="text-bq-section text-bq-ink">Bandingkan paket</h2>
            <x-ui.segmented label="Paket yang ditampilkan" name="bandingkan" :options="array_column($comparison, 'label', 'key')" :selected="$shownFirst" x-on:change="plan = $event.target.value" class="w-full [&_label]:flex-1 [&_span]:w-full [&_span]:justify-center" />
            @foreach ($comparison as $paket)
                <div x-show="plan === @js($paket['key'])" @if ($paket['key'] !== $shownFirst) x-cloak @endif>
                    <p class="flex flex-wrap items-baseline gap-x-2 text-bq-text-muted"><b class="bq-num font-bq-display text-bq-figure-small text-bq-ink">{{ $paket['isFreePlan'] ? 'Gratis' : $rupiah($paket['price']) }}</b>{{ $paket['isFreePlan'] ? 'selamanya' : 'per bulan' }}@if ($paket['isCurrent'])<x-ui.badge tone="brand" class="ml-auto self-center">Paket Anda</x-ui.badge>@endif</p>
                    @if ($paket['price'] < $paket['listPrice'])<p class="text-bq-small text-bq-text-muted">Harga khusus pelanggan lama selama 12 bulan, lalu {{ $rupiah($paket['listPrice']) }}.</p>@endif
                </div>
            @endforeach
        </div>
        {{-- One table: from 768 px three plans side by side, below that the plan chosen above. --}}
        <table class="w-full text-left @3xl/page:table-fixed">
            <caption class="sr-only">Isi tiap paket</caption>
            <thead class="@max-3xl/page:hidden">
                <tr>
                    <th scope="col" class="w-[34%] p-5 align-bottom"><span id="compare-title" class="block text-bq-section text-bq-ink">Bandingkan paket</span><span class="block text-bq-small font-normal text-bq-text-muted">Hanya fitur yang memang ada</span></th>
                    @foreach ($comparison as $paket)
                        <th scope="col" @class(['p-5 align-top', 'bg-bq-primary-light' => $paket['isCurrent']])>
                            <span class="flex flex-wrap items-center justify-between gap-2"><span class="text-bq-section text-bq-ink">{{ $paket['label'] }}</span>@if ($paket['isCurrent'])<span class="-my-1 rounded-bq-small bg-bq-surface px-2.5 py-1 text-bq-small font-semibold text-bq-primary">Paket Anda</span>@endif</span>
                            <span class="bq-num block font-bq-display text-bq-figure-small font-bold text-bq-ink">{{ $paket['isFreePlan'] ? 'Gratis' : $rupiah($paket['price']) }}</span>
                            <span class="block text-bq-small font-normal text-bq-text-muted">{{ $paket['isFreePlan'] ? 'selamanya' : 'per bulan' }}</span>
                            @if ($paket['price'] < $paket['listPrice'])<span class="mt-1 block text-bq-small font-normal text-bq-text-muted">Harga khusus pelanggan lama selama 12 bulan, lalu {{ $rupiah($paket['listPrice']) }}.</span>@endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($matrix as $row)
                    <tr class="border-t border-bq-border">
                        <th scope="row" class="px-4 py-3 font-medium text-bq-ink sm:px-5 @3xl/page:font-semibold">{{ $row['label'] }}</th>
                        @foreach ($comparison as $paket)
                            @php $cell = $row['cells'][$paket['key']]; @endphp
                            <td @class(['px-4 py-3 text-bq-ink sm:px-5 @max-3xl/page:text-right @max-3xl/page:font-bold @max-3xl/page:whitespace-nowrap', 'font-bold @3xl/page:bg-bq-primary-light' => $paket['isCurrent']]) x-bind:class="plan !== @js($paket['key']) && '@max-3xl/page:hidden'">
                                @if ($cell === true)<x-owner.icon name="check" class="inline size-5 text-bq-success" /><span class="sr-only">Ada</span>
                                @elseif ($cell === false)<span aria-hidden="true" class="font-normal text-bq-text-muted">–</span><span class="sr-only">Tidak ada</span>
                                @else<span class="bq-num">{{ $cell }}</span>@endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                <tr class="border-t border-bq-border @max-3xl/page:hidden">
                    <td></td>
                    @foreach ($comparison as $paket)<td @class(['px-5 py-3.5', 'bg-bq-primary-light' => $paket['isCurrent']])>@include('owner.subscription.plan-action')</td>@endforeach
                </tr>
            </tbody>
        </table>
        @foreach ($comparison as $paket)
            @continue($paket['changes'] === [] && ($paket['action'] === null || $paket['isCurrent']))
            <div class="border-t border-bq-border px-4 py-3.5 sm:px-5 @3xl/page:hidden" x-show="plan === @js($paket['key'])" @if ($paket['key'] !== $shownFirst) x-cloak @endif>@include('owner.subscription.plan-action')</div>
        @endforeach
        <details class="group border-t border-bq-border">
            <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-2.5 font-semibold text-bq-primary hover:bg-bq-primary-light sm:px-5 [&::-webkit-details-marker]:hidden">Semua isi tiap paket<x-owner.icon name="chevron-down" class="size-5 group-open:rotate-180" /></summary>
            <div class="grid gap-6 border-t border-bq-border px-4 py-5 sm:px-5 @3xl/page:grid-cols-3">
                @foreach ($comparison as $paket)
                    <div x-bind:class="plan !== @js($paket['key']) && '@max-3xl/page:hidden'">
                        <h3 class="font-bold text-bq-ink">{{ $paket['label'] }}</h3>
                        <p class="mb-2.5 text-bq-small text-bq-text-muted">{{ $loop->first ? 'Termasuk:' : 'Semua di '.$comparison[$loop->index - 1]['label'].', ditambah:' }}</p>
                        <x-plan-features :plan-key="$paket['key']" class="text-bq-text" />
                    </div>
                @endforeach
            </div>
        </details>
    </section>

    @foreach ($comparison as $paket)
        @continue($paket['changes'] === [])
        <x-owner.inline-form icon="shuffle" :id="'pindah-'.$paket['key']" :title="'Pindah ke '.$paket['label']"
            :description="$paket['isFreePlan'] ? 'Berlaku sendiri bila '.$planLabel.' tidak diperpanjang'.($endDate ? ' setelah '.$endDate : '').'. Tidak perlu melakukan apa pun.' : \App\Support\Rupiah::format($paket['price']).' per bulan. Berlaku sejak hari Anda membayar, sisa hari '.$planLabel.' tidak ikut pindah.'">
            @php
                $rows = collect($paket['changes']);
                $gone = $rows->where('then', 'Tidak ada');
                $smaller = $rows->where('lost', true)->where('then', '!=', 'Tidak ada');
                $kept = $rows->where('lost', false);
            @endphp
            <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @3xl/page:grid-cols-2">
                @if ($smaller->isNotEmpty())
                    <section class="overflow-clip rounded-bq-control border border-bq-border">
                        <h3 class="bg-bq-surface-2 px-4 py-2.5 font-bold text-bq-ink">Batasnya berubah</h3>
                        <table class="w-full">
                            <thead class="sr-only"><tr><th>Yang dibandingkan</th><th>Sekarang, {{ $planLabel }}</th><th>Nanti, {{ $paket['label'] }}</th></tr></thead>
                            <tbody>@foreach ($smaller as $row)<tr class="not-first:border-t not-first:border-bq-border"><th scope="row" class="px-4 py-2.5 text-left font-semibold text-bq-ink">{{ $row['label'] }}</th><td class="py-2.5 pr-2 text-right text-bq-text-muted max-sm:hidden">{{ $row['now'] }}<x-owner.icon name="chevron-right" class="ml-2 inline size-4 align-[-3px]" /></td><td @class(['py-2.5 pr-4 text-right font-bold whitespace-nowrap', 'text-bq-danger' => str_contains($row['then'], 'dijeda'), 'text-bq-ink' => ! str_contains($row['then'], 'dijeda')])>{{ $row['then'] }}</td></tr>@endforeach</tbody>
                        </table>
                    </section>
                @endif
                @if ($gone->isNotEmpty())
                    <section class="rounded-bq-control border border-bq-border">
                        <h3 class="rounded-t-bq-control bg-bq-surface-2 px-4 py-2.5 font-bold text-bq-ink">Tidak ada di {{ $paket['label'] }}</h3>
                        <ul class="grid gap-x-4 gap-y-2.5 px-4 py-3.5 sm:grid-cols-2">@foreach ($gone as $row)<li class="flex items-start gap-2.5 text-bq-ink"><x-owner.icon name="x" class="mt-0.5 size-4.5 shrink-0 text-bq-text-muted" />{{ $row['label'] }}</li>@endforeach</ul>
                    </section>
                @endif
            </div>
            @if ($kept->isNotEmpty())<p class="mt-4 text-bq-text"><b class="text-bq-ink">Tetap sama:</b> {{ $kept->pluck('label')->implode(', ') }}.</p>@endif
            <p class="mt-4 flex gap-2.5 rounded-bq-control bg-bq-success-bg px-4 py-3 text-bq-success"><x-owner.icon name="check" class="mt-0.5 size-4.5 shrink-0" /><span>Data tidak ada yang dihapus. Yang dijeda aktif lagi begitu Anda kembali ke {{ $planLabel }}.</span></p>
            <x-slot:footer>
                <x-ui.button :variant="$paket['action'] ? 'primary' : 'secondary'" x-on:click="hide()">{{ $paket['action'] ? 'Tetap '.$planLabel : 'Tutup' }}</x-ui.button>
                @if ($paket['action'] && $paket['planId'])<x-ui.button :href="route('owner.checkout', $paket['planId'])">Pilih {{ $paket['label'] }}</x-ui.button>@endif
            </x-slot:footer>
        </x-owner.inline-form>
    @endforeach

    <section id="tagihan" class="bq-rows scroll-mt-20 overflow-clip" aria-labelledby="billing-title">
        @if (is_array($history) || $history->total() === 0)
            <div class="flex items-center gap-3 p-4 sm:p-5">
                <span aria-hidden="true" class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-primary-light text-bq-primary"><x-owner.icon name="card" /></span>
                <div class="min-w-0"><h2 id="billing-title" class="font-bold text-bq-ink">Belum ada tagihan</h2><p class="text-bq-small text-bq-text-muted">Setiap pembayaran paket dan invoicenya tersimpan di sini.</p></div>
            </div>
        @else
            <h2 id="billing-title" class="px-4 py-4 text-bq-section text-bq-ink sm:px-5">Tagihan</h2>
            <ul class="border-t border-bq-border">
                @foreach ($history as $row)
                    <li @class(['bq-row flex-wrap', 'bg-bq-accent-bg' => $row['payUrl']])>
                        <span aria-hidden="true" @class(['grid size-11 shrink-0 place-items-center rounded-bq-control', 'bg-bq-success-bg text-bq-success' => $row['invoiceUrl'], 'bg-bq-surface text-bq-warning' => $row['payUrl'], 'bg-bq-surface-2 text-bq-text-muted' => ! $row['invoiceUrl'] && ! $row['payUrl']])><x-owner.icon :name="$row['invoiceUrl'] ? 'check' : ($row['payUrl'] ? 'clock' : 'x')" /></span>
                        <div class="min-w-0 flex-1 basis-40"><b class="block text-bq-ink">{{ $row['plan'] }}, 1 bulan</b><span class="block truncate text-bq-small text-bq-text-muted" title="{{ $row['orderId'] }}">{{ $row['date'] }}, {{ $row['orderId'] }}</span></div>
                        <x-ui.status-dot class="@3xl/page:w-48" :tone="$row['status']['tone']">{{ $row['status']['label'] }}</x-ui.status-dot>
                        <b class="bq-num font-bq-display text-lg/6 text-bq-ink @3xl/page:w-32 @3xl/page:text-right">{{ $row['amount'] }}</b>
                        <span class="flex justify-end @3xl/page:w-40">@if ($row['invoiceUrl'])<x-ui.button :href="$row['invoiceUrl']" aria-label="Lihat invoice {{ $row['orderId'] }}">Invoice</x-ui.button>@elseif ($row['payUrl'])<x-ui.button :href="$row['payUrl']">Bayar sekarang</x-ui.button>@endif</span>
                    </li>
                @endforeach
            </ul>
            @if ($history->hasPages())<x-ui.pager :paginator="$history" noun="tagihan" />@endif
        @endif
    </section>
</div>
@endsection
