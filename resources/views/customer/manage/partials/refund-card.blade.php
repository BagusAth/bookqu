{{-- How far the money is (BQ-216). `refund` comes from GetCustomerRefundForm. --}}
<section aria-labelledby="judul-dana" class="sf-card-raised overflow-hidden">
    @if ($refundState === 'rejected')
        <div class="p-5 md:p-6">
            <span class="grid size-12 place-items-center rounded-sf-card-small bg-sf-warning-bg text-sf-warning"><x-customer.icon name="info" :size="24" /></span>
            <h2 id="judul-dana" class="mt-3.5 text-xl font-bold leading-7 tracking-[-0.3px]">Pengembalian dana tidak disetujui</h2>
            @if ($refund['answer'])
                <div class="mt-3.5 rounded-sf-card-small bg-sf-page px-4 py-3.5">
                    <p class="text-[13px] font-semibold text-sf-muted">Alasan dari {{ $tenant->namabisnis }}</p>
                    <p class="mt-1 text-[15px] leading-[22px] [overflow-wrap:anywhere]">“{{ $refund['answer'] }}”</p>
                </div>
            @endif
            <p class="mt-3.5 flex items-center gap-2 text-sm font-bold text-sf-success"><x-customer.icon name="check" :size="18" :stroke="2.6" />Reservasi Anda tetap berlaku</p>
        </div>
    @else
        <div class="relative p-5 pb-4 md:p-6 md:pb-5">
            <div>
                <span class="sf-pill" data-tone="{{ $refund['tone'] }}">{{ $refund['pill'] }}</span>
                @if (in_array($refund['cause'] ?? null, ['late_success', 'double-payment'], true))
                    <h2 id="judul-dana" class="mt-3 pr-14 text-base font-bold leading-[22px]">Uang Anda akan dikembalikan</h2>
                @else
                    <h2 id="judul-dana" class="sr-only">Pengembalian dana</h2>
                @endif
                <p class="sf-num sf-amount mt-4 whitespace-nowrap font-bold" @if (strlen($refund['amount']) > 13) data-long @endif>{{ $refund['amount'] }}</p>
                @if ($refund['paid'])<p class="sf-num text-sm text-sf-muted">dari {{ $refund['paid'] }} yang Anda bayar</p>@endif
                @if (($refund['cause'] ?? null) === 'late_success')
                    <p class="mt-1 text-sm leading-5 text-sf-muted">Pembayaran masuk setelah batas waktu, jadi jadwalnya sudah dilepas.</p>
                @elseif (($refund['cause'] ?? null) === 'double-payment')
                    <p class="mt-1 text-sm leading-5 text-sf-muted">Reservasi ini sudah dibayar sebelumnya. Reservasi Anda tetap berlaku.</p>
                @endif
            </div>
            <span class="absolute right-5 top-4 grid size-11 place-items-center rounded-sf-card-small bg-sf-success-bg text-sf-success md:right-6 md:top-5"><x-customer.icon name="refund" :size="22" /></span>
        </div>
        <div class="sf-ticket-tear" aria-hidden="true"></div>
        <div class="px-3 py-5"><x-customer.way :steps="$refund['steps']" label="Perjalanan pengembalian dana" /></div>
        @if ($refund['account'])
            <div class="mx-5 mb-5 flex flex-wrap items-center justify-between gap-x-3 rounded-sf-card-small bg-sf-page px-4 py-3 text-sm md:mx-6 md:mb-6">
                <span class="text-sf-muted">Ke rekening</span><strong class="sf-num [overflow-wrap:anywhere]">{{ $refund['account'] }}</strong>
            </div>
        @endif
        @if ($refundState === 'failed')
            <p class="px-5 pb-5 text-sm md:px-6">Transfer belum berhasil. Tim BookQu mencoba lagi dan mengabari Anda lewat email.</p>
        @endif
    @endif
</section>
