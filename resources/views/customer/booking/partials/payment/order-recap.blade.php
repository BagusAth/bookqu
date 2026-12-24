{{-- What was ordered, shown when a payment did not go through (design A §7.8). Data comes from the payment page. --}}
@php
    $recapService = $displayBookings->first()?->layanan;
    $recapName = $recapService?->namalayanan ?? 'Reservasi';
@endphp
<aside aria-label="Pesanan Anda" class="sf-card overflow-hidden">
    <div class="flex items-center gap-3.5 p-[18px] pb-0">
        <x-customer.service-picture :src="$recapService?->picture_url" :name="$recapName" class="size-16 shrink-0 rounded-sf-card-small opacity-60 grayscale" />
        <div class="min-w-0">
            <p class="text-[13px] text-sf-muted">Pesanan Anda</p>
            <p class="line-clamp-2 [overflow-wrap:anywhere] text-base font-bold leading-[21px]">{{ $recapName }}</p>
        </div>
    </div>
    <dl class="flex flex-col gap-2.5 p-[18px] text-sm">
        @foreach ($displayBookings as $booking)
            <div class="flex justify-between gap-3">
                <dt class="text-sf-muted">{{ $loop->count > 1 ? 'Sesi '.$loop->iteration : 'Jadwal' }}</dt>
                <dd class="sf-num text-right font-semibold line-through decoration-sf-muted">{{ $sessionRanges[$booking->id]->start->locale('id')->translatedFormat('D, j M Y') }} · {{ $sessionRanges[$booking->id]->displayLabel() }} WIB</dd>
            </div>
        @endforeach
        <div class="flex justify-between gap-3">
            <dt class="shrink-0 text-sf-muted">Nomor pesanan</dt>
            <dd class="sf-num min-w-0 break-all text-right text-[13px] font-semibold tracking-tight">{{ $payment->order_id }}</dd>
        </div>
        <div class="flex justify-between gap-3 border-t border-sf-divider pt-2.5">
            <dt class="text-sf-muted">Total</dt>
            <dd class="sf-num text-right font-bold">{{ $paymentTotal }}</dd>
        </div>
    </dl>
</aside>
