{{-- Everything that is not needed at first sight, one row each. --}}
@if ($paymentTitle)
    <x-customer.row icon="receipt" :title="$paymentTitle" :detail="$isFree ? 'Tidak ada pembayaran' : ($methodLabel ?? 'Pembayaran')">
        <dl class="grid gap-2 text-sm">
            @foreach (array_filter(['Status' => $isFree ? null : $paymentLabel, 'Metode' => $isFree ? null : $methodLabel, 'Total' => $totalLabel, 'Dikembalikan' => $refund['amount'] ?? null, $referenceLabel => $reference]) as $label => $value)
                <div class="flex justify-between gap-3"><dt class="shrink-0 text-sf-muted">{{ $label }}</dt><dd class="sf-num min-w-0 text-right font-semibold [overflow-wrap:anywhere]">{{ $value }}</dd></div>
            @endforeach
        </dl>
        @if ($invoiceUrl)<a href="{{ $invoiceUrl }}" class="mt-2 inline-flex min-h-11 items-center text-sm font-bold text-sf-primary-text">Lihat invoice</a>@endif
    </x-customer.row>
@endif
<x-customer.row icon="user" :title="$booking->namapelanggan ?: 'Data pemesan'" :detail="$booking->email ?: $booking->nomorhp">
    <dl class="grid gap-2 text-sm">
        @foreach (array_filter(['Nama' => $booking->namapelanggan, 'Email' => $booking->email, 'Nomor WhatsApp' => $booking->nomorhp]) as $label => $value)
            <div class="flex justify-between gap-3"><dt class="shrink-0 text-sf-muted">{{ $label }}</dt><dd class="min-w-0 text-right font-semibold [overflow-wrap:anywhere]">{{ $value }}</dd></div>
        @endforeach
    </dl>
</x-customer.row>
@if ($showRefund && $refundBookingCode)
    <x-customer.row icon="refund" title="Ajukan pengembalian dana" detail="Ditinjau oleh bisnis" :href="route('booking.manage.refund', ['booking_code' => $refundBookingCode])" />
@elseif ($refundState === 'open')
    <x-customer.row icon="refund" title="Pengembalian dana" detail="Ditinjau oleh bisnis" open>
        <x-customer.way :steps="$refund['steps']" label="Perjalanan pengembalian dana" />
        <p class="sf-num mt-4 text-[13px] text-sf-muted">Ke rekening {{ $refund['account'] }}</p>
    </x-customer.row>
@endif
@if ($contact)
    <x-customer.row icon="whatsapp" :title="$contact['title']" :detail="$contact['detail']" :href="$merchantWaUrl" external aria-label="Tanya bisnis lewat WhatsApp" />
@elseif ($showRefund && ! $refundBookingCode && $state === 'confirmed' && $tenant->alamat)
    <x-customer.row icon="info" title="Butuh bantuan?" detail="Batal atau pengembalian dana"><p class="text-sm">Datang atau hubungi bisnis di {{ $tenant->alamat }}.</p></x-customer.row>
@endif
