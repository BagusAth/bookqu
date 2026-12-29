{{-- Saldo & pencairan: what can be withdrawn now, the payout on its way, and every movement that explains the balance. --}}
@php
    $main = $accounts->firstWhere('is_default', true) ?? $accounts->first();
    $example = $explanation['example'];
    $blocked = count($eligibilityReasons) > 0;
@endphp

{{-- A blocked owner gets no form that the server would refuse; one just refused keeps the answer in view. --}}
@if (! $blocked || $errors->hasAny(['jumlah', 'payout_account_id', 'request_key']))
    @include('owner.payments.partials.withdraw')
@endif

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
    <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
        <section class="bq-rows overflow-clip" aria-labelledby="balance-title">
            <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-4 bg-bq-success-bg p-5 sm:p-6">
                <div class="min-w-0">
                    <h2 id="balance-title" class="text-bq-body font-semibold text-bq-text">{{ $blocked ? 'Saldo Anda' : 'Bisa dicairkan sekarang' }}</h2>
                    <p class="bq-num mt-1 text-3xl font-bold break-words text-bq-ink sm:text-5xl">{{ $rupiah($summary['available']) }}</p>
                    <p class="mt-1 text-bq-text">Sudah dipotong biaya</p>
                </div>
                @if (! $blocked)
                    <button type="button" class="bq-btn bq-btn-primary max-sm:w-full" x-data x-on:click="$dispatch('open-dialog', { id: 'cairkan', trigger: $el })">Cairkan saldo</button>
                @elseif ($accounts->isEmpty())
                    <x-ui.button variant="primary" class="max-sm:w-full" :href="route('owner.payments', ['tab' => 'rekening', 'buka' => 'rekening-form'])">Tambah rekening</x-ui.button>
                @endif
            </div>
            @if (! $blocked)
                <p class="px-5 py-3 text-bq-text-muted sm:px-6">{{ $main ? 'Ke '.$main->bank_kode.', akhiran '.substr((string) $main->nomor_rekening, -4).', atas nama '.$main->nama_pemilik_rekening : 'Minimal '.$rupiah($payoutRules['min']).'.' }}</p>
            @else
                {{-- No dead button: what is done, what comes next, and anything else that stands in the way. --}}
                @php $next = collect($payoutSteps['steps'])->search(fn (array $step): bool => ! $step['done']); @endphp
                <h3 class="sr-only">Belum dapat mengajukan pencairan</h3>
                @if ($payoutSteps['other'] !== [])
                    <ul class="grid gap-1.5 border-b border-bq-border bg-bq-warning-bg px-5 py-3.5 text-bq-ink sm:px-6">
                        @foreach ($payoutSteps['other'] as $reason)<li class="flex items-start gap-2.5"><x-owner.icon name="lock" class="mt-0.5 size-4.5 shrink-0 text-bq-warning" />{{ $reason }}</li>@endforeach
                    </ul>
                @endif
                @if ($payoutSteps['steps'] !== [])
                <ol class="grid @xl/page:grid-cols-3" aria-label="Langkah pencairan">
                    @foreach ($payoutSteps['steps'] as $index => $step)
                        <li class="flex min-w-0 items-start gap-3 px-5 py-4 not-first:border-t not-first:border-bq-border @xl/page:not-first:border-t-0 @xl/page:not-first:border-l">
                            <span aria-hidden="true" @class(['grid size-7 shrink-0 place-items-center rounded-full text-bq-small font-bold', 'bg-bq-data-bg text-bq-data-text' => $step['done'], 'bq-selected' => ! $step['done'] && $index === $next, 'bg-bq-surface-2 text-bq-text-muted' => ! $step['done'] && $index !== $next])>@if ($step['done'])<x-owner.icon name="check" class="size-4" />@else{{ $index + 1 }}@endif</span>
                            <span class="min-w-0"><b class="block text-bq-ink">{{ $step['label'] }}</b><span class="block text-bq-small text-bq-text-muted">{{ $step['text'] }}</span></span>
                        </li>
                    @endforeach
                </ol>
                @endif
            @endif
        </section>

        @if ($runningPayout)
            <section class="bq-rows grid items-center gap-x-8 gap-y-4 p-4 sm:p-5 @xl/page:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]" aria-labelledby="running-title">
                <div class="min-w-0">
                    <h2 id="running-title" class="text-bq-section text-bq-ink">Pencairan berjalan</h2>
                    <p class="bq-num mt-1 text-2xl font-bold text-bq-ink">{{ $runningPayout['amount'] }}</p>
                    <p class="text-bq-small text-bq-text-muted">Ke {{ $runningPayout['account'] }}.@if ($runningPayout['others'] > 0) {{ $runningPayout['others'] }} pencairan lain juga berjalan.@endif</p>
                </div>
                <ol class="grid grid-cols-3 gap-1.5" aria-label="Tahap pencairan">
                    @foreach ($runningPayout['stages'] as $stage)
                        <li class="min-w-0">
                            <span @class(['mb-2 block h-1.5 rounded-full', 'bg-bq-data' => $stage['done'], 'bg-bq-surface-2' => ! $stage['done']]) aria-hidden="true"></span>
                            <b class="block text-bq-small text-bq-ink">{{ $stage['label'] }}</b>
                            <span class="block text-bq-small text-bq-text-muted">{{ $stage['done'] ? $stage['at'] : 'Menunggu' }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        @if ($ledger['rows']->total() === 0)
            <x-owner.first-time scene="podcast" title="Uang pertama akan tercatat di sini" description="Saldo bertambah begitu pelanggan membayar online. Setiap uang masuk dan keluar punya satu baris."
                :hints="[['wallet', 'Uang masuk', 'Nama pelanggan, layanan, dan biayanya'], ['external', 'Pencairan', 'Dari diajukan sampai ditransfer'], ['download', 'Bukti transfer', 'Bisa diunduh kapan saja']]">
                <x-slot:action><x-ui.button :href="route('owner.booking-page')">Bagikan halaman booking</x-ui.button></x-slot:action>
            </x-owner.first-time>
        @else
            <section class="bq-rows" aria-labelledby="ledger-title">
                <div class="px-4 pt-4 pb-3 sm:px-5"><h2 id="ledger-title" class="text-bq-section text-bq-ink">Keluar masuk saldo</h2></div>
                <ul class="border-t border-bq-border">
                    @foreach ($ledger['rows'] as $row)
                        @php
                            $amount = (float) $row->amount;
                            $fees = (int) $row->fees;
                            $who = $row->booking_code ? $ledgerBookings->get($row->booking_code) : null;
                            $kind = match ($row->kind) { 'payment' => 'Pembayaran booking', 'refund' => 'Refund', 'payout' => 'Pencairan', 'payout_returned' => 'Pencairan dikembalikan', default => $row->kind };
                            $name = $who['customer'] ?? trim($kind.(str_starts_with($row->kind, 'payout') && $row->reference ? ' ke '.$row->reference : ''));
                            $when = \Illuminate\Support\Carbon::parse($row->occurred_at)->timezone('Asia/Jakarta')->locale('id');
                        @endphp
                        <li class="bq-row">
                            @if ($who)
                                <x-ui.service-image :src="$who['picture']" :name="$who['service']" />
                            @else
                                <span class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-primary-light text-bq-primary"><x-owner.icon name="wallet" /></span>
                            @endif
                            <div class="min-w-0 flex-1">
                                @if ($who)
                                    <button type="button" x-data x-on:click="$dispatch('open-booking-panel', { url: {{ \Illuminate\Support\Js::from($who['panel']) }}, trigger: $el })" class="relative block max-w-full cursor-pointer truncate text-left font-semibold text-bq-ink after:absolute after:-inset-y-2 after:inset-x-0 hover:text-bq-primary" title="{{ $name }}, {{ $row->booking_code }}">{{ $name }}</button>
                                @else
                                    <p class="truncate font-semibold text-bq-ink" title="{{ $name }}">{{ $name }}</p>
                                @endif
                                {{-- A long service name is cut; the date has its own line and is never cut. --}}
                                <p class="text-bq-small text-bq-text-muted">
                                    @if ($about = implode(', ', array_filter([$row->kind === 'refund' ? 'Refund' : null, $who ? $who['service'] : $row->booking_code])))<span class="block truncate" title="{{ $about }}">{{ $about }}</span>@endif
                                    <span class="bq-num block">{{ $when->translatedFormat($when->isCurrentYear() ? 'j M H.i' : 'j M Y H.i') }}</span>
                                </p>
                                @if ($row->kind === 'payment' && $fees > 0)
                                    <p class="text-bq-small text-bq-text-muted">Dibayar pelanggan <span class="bq-num">{{ $rupiah($amount + $fees) }}</span>, dipotong biaya <span class="bq-num">{{ $rupiah($fees) }}</span></p>
                                @elseif ($row->kind === 'refund' && $fees > 0)
                                    <p class="text-bq-small text-bq-text-muted">Refund <span class="bq-num">{{ $rupiah($fees - $amount) }}</span>, biaya <span class="bq-num">{{ $rupiah($fees) }}</span> dikembalikan ke saldo</p>
                                @endif
                            </div>
                            <p @class(['bq-num shrink-0 text-bq-body font-bold sm:text-bq-form', 'text-bq-success' => $amount >= 0, 'text-bq-ink' => $amount < 0])>{{ $amount >= 0 ? '+' : '−' }}{{ $rupiah(abs($amount)) }}</p>
                        </li>
                    @endforeach
                </ul>
                <x-ui.pager :paginator="$ledger['rows']" noun="catatan" />
            </section>
        @endif
    </div>

    <aside class="grid grid-cols-[minmax(0,1fr)] gap-4 @2xl/page:@max-4xl/page:grid-cols-2">
        <section class="bq-rows p-4 sm:p-5" aria-labelledby="split-title">
            <h2 id="split-title" class="text-bq-section text-bq-ink">Dari Rp100.000 yang dibayar</h2>
            <div class="mt-3 flex h-6 gap-1" aria-hidden="true">
                <span class="rounded-bq-tiny bg-bq-data" style="flex: {{ (int) $example['net_amount'] }} 1 0"></span>
                <span class="min-w-1.5 rounded-bq-tiny bg-bq-heat-2" style="flex: {{ $example['provider_fee'] + $example['platform_fee'] }} 1 0"></span>
            </div>
            <dl class="mt-3 grid gap-1.5">
                @foreach (['Masuk saldo Anda' => $example['net_amount'], 'Biaya SingaPay '.$explanation['providerFeePercent'].'%' => $example['provider_fee'], 'Biaya BookQu' => $example['platform_fee']] as $term => $value)
                    <div class="flex justify-between gap-3"><dt>{{ $term }}</dt><dd class="bq-num font-semibold text-bq-ink">{{ $rupiah($value) }}</dd></div>
                @endforeach
            </dl>
        </section>

        <section class="bq-rows p-4 sm:p-5" aria-labelledby="counts-title">
            <h2 id="counts-title" class="text-bq-section text-bq-ink">Pembayaran pelanggan</h2>
            <ul class="mt-1.5 -mb-1.5">
                @foreach ([['Berhasil', 'sukses', 'success'], ['Menunggu bayar', 'pending', 'warning'], ['Tidak jadi dibayar', 'gagal', 'neutral'], ['Dikembalikan', 'refund', 'brand']] as [$text, $key, $tone])
                    <li>
                        @if ($key === 'refund')
                            <span class="flex min-h-11 items-center justify-between gap-3"><x-ui.status-dot :$tone class="text-bq-body!">{{ $text }}</x-ui.status-dot><b class="bq-num text-bq-ink">{{ $counts[$key] }}</b></span>
                        @else
                            <a href="{{ route('owner.payments', ['tab' => 'transaksi', 'status' => $key]) }}" class="-mx-2 flex min-h-11 items-center justify-between gap-3 rounded-bq-control px-2 hover:bg-bq-background"><x-ui.status-dot :$tone class="text-bq-body!">{{ $text }}</x-ui.status-dot><b class="bq-num text-bq-ink">{{ $counts[$key] }}</b></a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="bq-rows" aria-labelledby="payouts-title">
            <div class="px-4 pt-4 pb-3 sm:px-5">
                <h2 id="payouts-title" class="text-bq-section text-bq-ink">Riwayat pencairan</h2>
                <p class="text-bq-text-muted">{{ $payouts->total() === 0 ? ($runningPayout ? 'Yang selesai tampil di sini.' : 'Belum ada pencairan.') : ($summary['withdrawn'] > 0 ? $rupiah($summary['withdrawn']).' sudah ditransfer.' : 'Belum ada yang ditransfer.') }}</p>
            </div>
            @if ($payouts->total() > 0)
                <ul class="border-t border-bq-border">
                    @foreach ($payouts as $payout)
                        <li class="px-4 py-3 not-first:border-t not-first:border-bq-border sm:px-5">
                            <div class="flex items-center justify-between gap-3">
                                <b class="bq-num text-bq-ink">{{ $payout['amount'] }}</b>
                                <x-ui.status-dot :tone="$payout['tone']">{{ $payout['label'] }}</x-ui.status-dot>
                            </div>
                            <p class="text-bq-small text-bq-text-muted">{{ $payout['account'] }}, diajukan {{ $payout['requestedAt'] }}</p>
                            @if ($payout['reference'])<p class="text-bq-small break-words text-bq-text-muted">Ref {{ $payout['reference'] }}</p>@endif
                            @if ($payout['rejectionReason'])<p class="text-bq-small break-words text-bq-danger">{{ $payout['rejectionReason'] }}</p>@endif
                            @if ($payout['proofUrl'])<a href="{{ $payout['proofUrl'] }}" class="bq-link inline-flex min-h-11 items-center gap-1.5 font-semibold"><x-owner.icon name="download" class="size-4" />Unduh bukti transfer</a>@endif
                        </li>
                    @endforeach
                </ul>
                @if ($payouts->hasPages())<x-ui.pager :paginator="$payouts" noun="pencairan" />@endif
            @endif
        </section>
    </aside>
</div>
