@extends('layouts.admin-layout')

@section('title', 'Refund')

@section('content')
    <x-owner.page-header title="Refund"
        purpose="Transfer refund ke rekening pelanggan, lalu catat referensinya atau alasan jika gagal. Pelanggan dan pemilik diberi tahu otomatis." />

    <nav aria-label="Saring status refund" class="flex flex-wrap gap-2">
        @foreach (['' => 'Semua', 'pending' => 'Perlu ditransfer', 'failed' => 'Gagal', 'processed' => 'Sudah ditransfer'] as $option => $label)
            <a href="{{ route('admin.refunds', array_filter(['status' => $option])) }}" @if ($status === $option) aria-current="page" @endif @class(['bq-chip', 'bq-chip-on' => $status === $option])>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
        @php [$waiting, $handled] = $refunds->getCollection()->partition(fn ($refund): bool => $refund->status === 'pending'); @endphp
        @foreach ($waiting as $refund)
            @php $payer = $payments[$refund->id] ?? null; @endphp
            <article class="bq-panel space-y-4 p-4 md:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0 space-y-1">
                        <h2 class="font-semibold break-words text-bq-ink">{{ $payer['customer'] ?? 'Refund #'.$refund->id }}@if ($payer)<span class="font-normal text-bq-text-muted">, {{ $payer['business'] }}</span>@endif</h2>
                        <p class="bq-num font-bq-display text-bq-figure-medium font-semibold text-bq-ink">{{ \App\Support\Rupiah::format($refund->jumlah) }}</p>
                        <p class="text-bq-small text-bq-text-muted">Refund #{{ $refund->id }}, pembayaran #{{ $refund->payment_id }}</p>
                    </div>
                    <x-owner.status-badge type="refund" :status="$refund->status" />
                </div>

                <dl class="grid gap-x-6 gap-y-3 rounded-bq-panel bg-bq-background p-4 text-bq-form sm:grid-cols-2">
                    <div class="min-w-0">
                        <dt class="text-bq-small text-bq-text-muted">Rekening pelanggan</dt>
                        <dd class="bq-num">{{ $refund->refundRequest?->maskedAccount() ?? 'Belum tersedia' }}</dd>
                    </div>
                    @if ($payer && $payer['phone'] !== '')
                        <div class="min-w-0">
                            <dt class="text-bq-small text-bq-text-muted">Nomor pelanggan</dt>
                            <dd class="bq-num">@if ($payer['chatUrl'])<a href="{{ $payer['chatUrl'] }}" target="_blank" rel="noopener noreferrer" class="bq-link inline-flex items-center gap-1.5"><x-owner.icon name="whatsapp" class="size-4" />{{ $payer['phone'] }}</a>@else{{ $payer['phone'] }}@endif</dd>
                        </div>
                    @endif
                </dl>

                    <div class="space-y-4 border-t border-bq-border pt-4">
                        @if ($refund->refundRequest)
                            <form method="POST" action="{{ route('admin.refunds.transfer', $refund) }}">
                                @csrf
                                <x-ui.button type="submit" icon="external">Buka detail untuk transfer</x-ui.button>
                            </form>
                        @else
                            <x-ui.banner tone="warning" title="Rekening belum tersedia" description="Minta nomor rekening ke pelanggan dulu, baru catat transfernya di sini." />
                        @endif
                        <form method="POST" action="{{ route('admin.refunds.update', $refund) }}" class="flex flex-wrap items-end gap-2">
                            @csrf @method('PATCH')
                            <x-ui.field label="Referensi transfer" for="refund-reference-{{ $refund->id }}" class="min-w-52 flex-1">
                                <x-ui.input id="refund-reference-{{ $refund->id }}" name="reference" required maxlength="100" />
                            </x-ui.field>
                            <x-ui.button type="submit" variant="soft" name="status" value="processed" icon="check">Tandai sudah ditransfer</x-ui.button>
                        </form>
                        <form method="POST" action="{{ route('admin.refunds.update', $refund) }}" class="flex flex-wrap items-end gap-2">
                            @csrf @method('PATCH')
                            <x-ui.field label="Alasan gagal" for="refund-reason-{{ $refund->id }}" class="min-w-52 flex-1">
                                <x-ui.input id="refund-reason-{{ $refund->id }}" name="reason" required maxlength="500" />
                            </x-ui.field>
                            <x-ui.button type="submit" variant="ghost" class="text-bq-danger hover:bg-bq-danger-bg" name="status" value="failed">Tandai gagal</x-ui.button>
                        </form>
                    </div>
            </article>
        @endforeach

        @if ($handled->isNotEmpty())
            <x-ui.panel flush :title="$waiting->isNotEmpty() ? 'Sudah diproses' : null">
                <ul class="divide-y divide-bq-border">
                    @foreach ($handled as $refund)
                        @php $payer = $payments[$refund->id] ?? null; @endphp
                        <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1 px-4 py-3 text-bq-body sm:px-5 lg:grid-cols-[minmax(0,4fr)_8rem_minmax(0,5fr)_auto]">
                            <div class="min-w-0">
                                <p class="truncate font-bold text-bq-ink">Refund #{{ $refund->id }}</p>
                                <p class="truncate text-bq-small text-bq-text-muted">{{ $payer ? $payer['customer'].', '.$payer['business'] : 'Pembayaran #'.$refund->payment_id }}</p>
                            </div>
                            <p class="bq-num text-right font-bold text-bq-ink">{{ \App\Support\Rupiah::format($refund->jumlah) }}</p>
                            <div class="min-w-0 max-lg:col-span-2">
                                <p class="bq-num">{{ $refund->refundRequest ? 'Rekening '.$refund->refundRequest->maskedAccount() : 'Rekening tidak tercatat' }}</p>
                                @if ($refund->status === 'failed' && $refund->catatan)<p class="break-words text-bq-small text-bq-danger">Alasan: {{ $refund->catatan }}</p>@elseif ($refund->refund_reference)<p class="bq-num break-all text-bq-small text-bq-text-muted">Referensi {{ $refund->refund_reference }}</p>@endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2 max-lg:col-span-2 lg:justify-self-end">
                                <x-owner.status-badge type="refund" :status="$refund->status" />
                                @if ($refund->status === 'failed')
                                    <form method="POST" action="{{ route('admin.refunds.update', $refund) }}">
                                        @csrf @method('PATCH')
                                        <x-ui.button type="submit" size="sm" name="status" value="pending">Siapkan percobaan ulang</x-ui.button>
                                    </form>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-ui.panel>
        @endif

        @if ($refunds->isEmpty())
            <x-ui.empty class="bq-panel" icon="card" :title="$status !== '' ? 'Tidak ada refund dengan status ini' : 'Belum ada refund'" :description="$status !== '' ? 'Pilih status lain atau tampilkan semua.' : 'Refund yang disetujui pemilik akan muncul di sini untuk ditransfer.'" />
        @endif
    </div>

    {{ $refunds->links() }}
@endsection
