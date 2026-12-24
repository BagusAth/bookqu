@extends('layouts.admin-layout')

@section('title', 'Pencairan saldo')

@section('content')
    <x-owner.page-header title="Pencairan saldo"
        purpose="Setujui, transfer manual, lalu catat buktinya. Dana yang ditolak atau gagal otomatis kembali ke saldo pemilik." />

    <nav aria-label="Saring status pencairan" class="flex flex-wrap gap-2">
        @foreach (['' => 'Semua', 'pending' => 'Perlu diperiksa', 'approved' => 'Perlu ditransfer', 'success' => 'Berhasil', 'failed' => 'Gagal', 'rejected' => 'Ditolak'] as $option => $label)
            <a href="{{ route('admin.payouts', array_filter(['status' => $option])) }}" @if ((string) $status === $option) aria-current="page" @endif @class(['bq-chip', 'bq-chip-on' => (string) $status === $option])>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
        @php [$waiting, $handled] = $payouts->getCollection()->partition(fn ($payout): bool => in_array($payout->status, ['pending', 'approved'], true)); @endphp
        @foreach ($waiting as $payout)
            @php
                $isNewAccount = $payout->payoutAccount?->changed_at && $payout->requested_at && $payout->payoutAccount->changed_at >= $payout->requested_at->copy()->subHours(24);
                $target = [['Jumlah', \App\Support\Rupiah::format($payout->jumlah)], ['Bank', $payout->bank_nama ?? '-'], ['Nomor rekening', $payout->nomor_rekening ?? '-'], ['Atas nama', $payout->nama_pemilik_rekening ?? '-']];
                $accountWarning = $isNewAccount ? 'Rekening ini baru ditambahkan atau diubah kurang dari 24 jam sebelum pengajuan. Pastikan pemilik bisnis sendiri yang mengubahnya.' : '';
                $payoutTone = match ((string) $payout->status) {
                    'pending', 'approved' => 'warning',
                    default => 'neutral',
                };
            @endphp
            <article class="bq-panel space-y-4 p-4 md:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0 space-y-1">
                        <p class="font-semibold text-bq-ink">
                            {{ $payout->tenant?->namabisnis ?? 'Bisnis #'.$payout->idtenant }}
                            @if ($payout->tenant?->user?->email)
                                <span class="font-normal text-bq-small text-bq-text-muted">· {{ $payout->tenant->user->email }}</span>
                            @endif
                        </p>
                        <p class="bq-num font-bq-display text-bq-figure-medium font-semibold text-bq-ink">{{ \App\Support\Rupiah::format($payout->jumlah) }}</p>
                        <p class="text-bq-small text-bq-text-muted">Saldo bisnis saat ini <span class="bq-num font-semibold text-bq-text">{{ \App\Support\Rupiah::format($payout->tenant?->saldo_platform ?? 0) }}</span></p>
                    </div>
                    <x-ui.badge :tone="$payoutTone">{{ \App\Domain\Payout\PayoutState::label((string) $payout->status) }}</x-ui.badge>
                </div>

                <dl class="grid gap-x-6 gap-y-3 rounded-bq-panel bg-bq-background p-4 text-bq-form sm:grid-cols-2 lg:grid-cols-4">
                    <div class="min-w-0">
                        <dt class="text-bq-small text-bq-text-muted">Rekening tujuan</dt>
                        <dd>{{ $payout->bank_nama ?? '-' }}
                            <span class="-mt-1.5 flex items-center gap-1"><b class="bq-num truncate" title="{{ $payout->nomor_rekening }}">{{ $payout->nomor_rekening ?? '-' }}</b>@if ($payout->nomor_rekening)<x-admin.copy :value="$payout->nomor_rekening" label="nomor rekening" />@endif</span>
                        </dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-bq-small text-bq-text-muted">Atas nama</dt>
                        <dd class="truncate" title="{{ $payout->nama_pemilik_rekening }}">{{ $payout->nama_pemilik_rekening ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-bq-small text-bq-text-muted">Diajukan</dt>
                        <dd class="bq-num">{{ optional($payout->requested_at)->translatedFormat('j M Y, H.i') ?? '-' }}</dd>
                    </div>
                    @if ($payout->approved_at)
                        <div>
                            <dt class="text-bq-small text-bq-text-muted">Disetujui</dt>
                            <dd class="bq-num">{{ optional($payout->approved_at)->translatedFormat('j M Y, H.i') }}</dd>
                        </div>
                    @endif
                    @if ($payout->transfer_reference)
                        <div class="min-w-0">
                            <dt class="text-bq-small text-bq-text-muted">Referensi transfer</dt>
                            <dd class="bq-num truncate" title="{{ $payout->transfer_reference }}">{{ $payout->transfer_reference }}</dd>
                        </div>
                    @endif
                    @if ($payout->rejection_reason)
                        <div class="min-w-0 sm:col-span-2">
                            <dt class="text-bq-small text-bq-text-muted">Alasan</dt>
                            <dd class="text-bq-danger">{{ $payout->rejection_reason }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($isNewAccount)
                    <div class="flex items-start gap-3 rounded-bq-control bg-bq-warning-bg px-4 py-3 text-bq-body text-bq-warning-copy"><x-owner.icon name="alert" class="mt-0.5 size-5 shrink-0 text-bq-warning" /><p><b class="block text-bq-ink">Rekening baru (&lt; 24 jam)</b>{{ $accountWarning }}</p></div>
                @endif

                @if ($payout->status === 'pending')
                    <div class="grid items-end gap-4 border-t border-bq-border pt-4 md:grid-cols-[auto_minmax(0,1fr)] md:gap-6">
                        <form method="POST" action="{{ route('admin.payouts.approve', $payout->id) }}" id="payout-approve-{{ $payout->id }}" x-data>
                            @csrf
                            <x-ui.button variant="soft" icon="check" class="max-md:w-full" x-on:click="$dispatch('open-confirm', { title: 'Setujui pencairan ini?', message: {{ \Illuminate\Support\Js::from('Untuk '.($payout->tenant?->namabisnis ?? 'Bisnis #'.$payout->idtenant).'. Setelah disetujui, Anda mentransfernya sendiri ke rekening ini.') }}, rows: {{ \Illuminate\Support\Js::from($target) }}, warning: {{ \Illuminate\Support\Js::from($accountWarning) }}, formId: 'payout-approve-{{ $payout->id }}', confirmText: 'Setujui', tone: 'primary', trigger: $el })">Setujui pencairan</x-ui.button>
                        </form>
                        <form method="POST" action="{{ route('admin.payouts.reject', $payout->id) }}" id="payout-reject-{{ $payout->id }}" x-data class="flex min-w-0 flex-1 flex-wrap items-end gap-2">
                            @csrf
                            <x-ui.field label="Alasan penolakan" for="reject-reason-{{ $payout->id }}" class="min-w-52 flex-1">
                                <x-ui.input id="reject-reason-{{ $payout->id }}" name="rejection_reason" required maxlength="500" />
                            </x-ui.field>
                            <x-ui.button variant="ghost" class="text-bq-danger hover:bg-bq-danger-bg" x-on:click="if ($el.form.reportValidity()) $dispatch('open-confirm', { title: 'Tolak pencairan ini?', message: {{ \Illuminate\Support\Js::from('Dana kembali ke saldo pemilik dan alasannya dikirim ke mereka.') }}, rows: [...{{ \Illuminate\Support\Js::from($target) }}, ['Alasan', $el.form.elements.rejection_reason.value]], formId: 'payout-reject-{{ $payout->id }}', confirmText: 'Tolak', tone: 'danger', trigger: $el })">Tolak</x-ui.button>
                        </form>
                    </div>
                @elseif ($payout->status === 'approved')
                    <div class="space-y-4 border-t border-bq-border pt-4">
                        <form method="POST" action="{{ route('admin.payouts.complete', $payout->id) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-2">
                            @csrf
                            <x-ui.field label="Referensi transfer" for="transfer-reference-{{ $payout->id }}" class="min-w-52 flex-1"
                                hint="Isi referensi transfer, unggah bukti, atau keduanya.">
                                <x-ui.input id="transfer-reference-{{ $payout->id }}" name="transfer_reference" maxlength="150" />
                            </x-ui.field>
                            <x-ui.field label="Bukti transfer" for="proof-{{ $payout->id }}" class="min-w-52">
                                <input id="proof-{{ $payout->id }}" type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="block min-h-11 max-w-full py-2 text-bq-body file:mr-3 file:min-h-10 file:cursor-pointer file:rounded-bq-control file:border-0 file:bg-bq-primary-light file:px-4 file:font-bold file:text-bq-primary">
                            </x-ui.field>
                            <x-ui.button type="submit" variant="soft" icon="check">Tandai berhasil</x-ui.button>
                        </form>
                        <form method="POST" action="{{ route('admin.payouts.fail', $payout->id) }}" id="payout-fail-{{ $payout->id }}" x-data class="flex flex-wrap items-end gap-2">
                            @csrf
                            <x-ui.field label="Alasan transfer gagal" for="fail-reason-{{ $payout->id }}" class="min-w-52 flex-1">
                                <x-ui.input id="fail-reason-{{ $payout->id }}" name="rejection_reason" required maxlength="500" />
                            </x-ui.field>
                            <x-ui.button variant="ghost" class="text-bq-danger hover:bg-bq-danger-bg" x-on:click="if ($el.form.reportValidity()) $dispatch('open-confirm', { title: 'Tandai transfer gagal?', message: {{ \Illuminate\Support\Js::from('Dana kembali ke saldo pemilik dan alasannya dikirim ke mereka.') }}, rows: [...{{ \Illuminate\Support\Js::from($target) }}, ['Alasan', $el.form.elements.rejection_reason.value]], formId: 'payout-fail-{{ $payout->id }}', confirmText: 'Transfer gagal', tone: 'danger', trigger: $el })">Transfer gagal</x-ui.button>
                        </form>
                    </div>
                @endif
            </article>
        @endforeach

        @if ($handled->isNotEmpty())
            <x-ui.panel flush :title="$waiting->isNotEmpty() ? 'Sudah selesai' : null">
                <ul class="divide-y divide-bq-border">
                    @foreach ($handled as $payout)
                        <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1 px-4 py-3 text-bq-body sm:px-5 lg:grid-cols-[minmax(0,5fr)_8rem_minmax(0,5fr)_10rem]">
                            <div class="min-w-0">
                                <p class="truncate font-bold text-bq-ink" title="{{ $payout->tenant?->namabisnis }}">{{ $payout->tenant?->namabisnis ?? 'Bisnis #'.$payout->idtenant }}</p>
                                <p class="bq-num text-bq-small text-bq-text-muted">{{ optional($payout->requested_at)->translatedFormat('j M Y, H.i') ?? '-' }}</p>
                            </div>
                            <p class="bq-num text-right font-bold text-bq-ink">{{ \App\Support\Rupiah::format($payout->jumlah) }}</p>
                            <div class="min-w-0 max-lg:order-4 max-lg:col-span-2">
                                <p class="truncate" title="{{ $payout->bank_nama }} {{ $payout->nomor_rekening }}, {{ $payout->nama_pemilik_rekening }}">{{ $payout->bank_nama ?? '-' }} <span class="bq-num">{{ $payout->nomor_rekening ?? '-' }}</span>, {{ $payout->nama_pemilik_rekening ?? '-' }}</p>
                                @if ($payout->rejection_reason)<p class="break-words text-bq-small text-bq-danger">Alasan: {{ $payout->rejection_reason }}</p>@elseif ($payout->transfer_reference)<p class="bq-num break-all text-bq-small text-bq-text-muted">Referensi {{ $payout->transfer_reference }}</p>@endif
                            </div>
                            <div class="max-lg:order-3 max-lg:col-span-2 lg:justify-self-end"><x-ui.badge :tone="$payout->status === 'success' ? 'success' : 'danger'">{{ \App\Domain\Payout\PayoutState::label((string) $payout->status) }}</x-ui.badge></div>
                        </li>
                    @endforeach
                </ul>
            </x-ui.panel>
        @endif

        @if ($payouts->isEmpty())
            <x-ui.empty class="bq-panel" icon="wallet" title="Belum ada pengajuan pencairan"
                description="{{ $status ? 'Tidak ada pengajuan dengan status ini. Pilih status lain atau tampilkan semua.' : 'Pengajuan pencairan saldo pemilik akan muncul di sini.' }}" />
        @endif
    </div>

    {{ $payouts->links() }}
@endsection
