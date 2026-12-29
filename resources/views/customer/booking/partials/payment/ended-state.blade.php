{{-- A payment that failed or ran out of time (BQ-216): nothing is active, what to do with money already sent, and a new start. --}}
@php($restartUrl = $storefrontUrl ?? \App\Support\CustomerBookingRoutes::url('customer.booking.program', $tenant->slug))
<div class="mx-auto max-w-[640px] space-y-3.5">
    <div class="sf-card-raised overflow-hidden">
        <div class="p-6 text-center md:p-8">
            <span class="mx-auto grid size-16 place-items-center rounded-full bg-sf-danger-bg text-sf-danger"><x-customer.icon :name="$icon" :size="28" :stroke="2.2" /></span>
            <h2 class="mt-4 text-[22px] font-bold leading-7 tracking-[-0.4px]">Pembayaran tidak selesai</h2>
            <p class="mx-auto mt-1 max-w-[340px] text-[15px] leading-[22px] text-sf-muted">Jadwal sudah dilepas. Tidak ada pesanan yang aktif.</p>
        </div>
        <div class="sf-ticket-tear" aria-hidden="true"></div>
        <x-customer.order-line muted class="p-[18px] md:px-8" :service="$ticket['service']" :image="$ticket['picture']" :lines="[$ticket['date'].' '.$ticket['year'].' · '.$ticket['time'], $paymentTotal]" />
    </div>
    <div class="sf-card sf-rows overflow-hidden">
        @if ($merchantWaUrl ?? null)
            <x-customer.row icon="cash" title="Uang Anda sudah terpotong?" detail="Kirim bukti ke bisnis lewat WhatsApp" :href="$merchantWaUrl" external />
        @endif
        <div class="sf-row cursor-default">
            <span class="sf-row-icon"><x-customer.icon name="receipt" /></span>
            <span class="min-w-0 grow"><span class="block text-[13px] leading-[18px] text-sf-muted">Nomor pesanan</span><span class="sf-num block break-all text-[15px] font-bold leading-5">{{ $payment->order_id }}</span></span>
            <x-customer.copy :value="$payment->order_id" name="nomor pesanan" />
        </div>
    </div>
    <a href="{{ $restartUrl }}" class="sf-btn sf-btn-lg hidden w-full md:inline-flex">Pilih jadwal lagi</a>
</div>
{{-- The bar sits inside the section, so it shows only while this state is shown. --}}
<x-customer.bottom-bar class="md:hidden" aria-label="Pesan lagi">
    <a href="{{ $restartUrl }}" class="sf-btn sf-btn-lg w-full">Pilih jadwal lagi</a>
</x-customer.bottom-bar>
