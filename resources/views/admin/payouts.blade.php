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
        @forelse ($payouts as $payout)
            @php
                $payoutTone = match ((string) $payout->status) {
                    'pending', 'approved' => 'warning',
                    'success' => 'success',
                    'failed', 'rejected' => 'danger',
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
                        <dd>
                            {{ $payout->bank_nama ?? '-' }} · <span class="bq-num">{{ $payout->nomor_rekening ?? '-' }}</span>
                            @if ($payout->nomor_rekening && in_array($payout->status, ['pending', 'approved'], true))
                                <x-admin.copy :value="$payout->nomor_rekening" label="nomor rekening" />
                            @endif
                            @if ($payout->payoutAccount?->changed_at && $payout->requested_at && $payout->payoutAccount->changed_at >= $payout->requested_at->copy()->subHours(24))
                                <x-ui.badge tone="warning" class="ml-1">Rekening baru (&lt; 24 jam)</x-ui.badge>
                            @endif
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

                @if ($payout->status === 'pending')
                    <div class="grid items-end gap-4 border-t border-bq-border pt-4 md:grid-cols-[auto_minmax(0,1fr)] md:gap-6">
                        <form method="POST" action="{{ route('admin.payouts.approve', $payout->id) }}">
                            @csrf
                            <x-ui.button type="submit" variant="primary" icon="check" class="max-md:w-full">Setujui pencairan</x-ui.button>
                        </form>
                        <form method="POST" action="{{ route('admin.payouts.reject', $payout->id) }}" class="flex min-w-0 flex-1 flex-wrap items-end gap-2">
                            @csrf
                            <x-ui.field label="Alasan penolakan" for="reject-reason-{{ $payout->id }}" class="min-w-52 flex-1">
                                <x-ui.input id="reject-reason-{{ $payout->id }}" name="rejection_reason" required maxlength="500" />
                            </x-ui.field>
                            <x-ui.button type="submit" variant="danger">Tolak</x-ui.button>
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
                            <x-ui.button type="submit" variant="primary" icon="check">Tandai berhasil</x-ui.button>
                        </form>
                        <form method="POST" action="{{ route('admin.payouts.fail', $payout->id) }}" class="flex flex-wrap items-end gap-2">
                            @csrf
                            <x-ui.field label="Alasan transfer gagal" for="fail-reason-{{ $payout->id }}" class="min-w-52 flex-1">
                                <x-ui.input id="fail-reason-{{ $payout->id }}" name="rejection_reason" required maxlength="500" />
                            </x-ui.field>
                            <x-ui.button type="submit" variant="danger">Transfer gagal</x-ui.button>
                        </form>
                    </div>
                @endif
            </article>
        @empty
            <x-ui.empty class="bq-panel" icon="wallet" title="Belum ada pengajuan pencairan"
                description="{{ $status ? 'Tidak ada pengajuan dengan status ini. Pilih status lain atau tampilkan semua.' : 'Pengajuan pencairan saldo pemilik akan muncul di sini.' }}" />
        @endforelse
    </div>

    {{ $payouts->links() }}
@endsection
