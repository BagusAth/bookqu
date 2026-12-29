{{-- What the total is made of, from the breakdown frozen at checkout. --}}
<dl class="flex flex-col gap-2.5 text-sm">
    @foreach ($displayBookings as $booking)
        <div class="flex justify-between gap-3">
            <dt class="sf-num min-w-0 text-sf-muted [overflow-wrap:anywhere]">{{ $loop->count > 1 ? ($booking->layanan?->namalayanan ?? 'Sesi').' · ' : 'Sesi ' }}{{ $sessionRanges[$booking->id]->displayLabel() }} WIB</dt>
            <dd class="sf-num whitespace-nowrap">{{ $sessionAmounts[$booking->id] ?? '' }}</dd>
        </div>
    @endforeach
    @foreach ($paymentExtras as $extra)
        <div class="flex justify-between gap-3">
            <dt class="min-w-0 text-sf-muted [overflow-wrap:anywhere]">{{ $extra['label'] }}</dt>
            <dd @class(['sf-num whitespace-nowrap', 'text-sf-success' => $extra['discount']])>{{ $extra['amount'] }}</dd>
        </div>
    @endforeach
    <div class="flex justify-between gap-3 border-t border-sf-divider pt-2.5">
        <dt class="font-bold">Total</dt>
        <dd class="sf-num font-bold">{{ $paymentTotal }}</dd>
    </div>
    @foreach (array_filter(['Pemesan' => $displayBookings->first()?->namapelanggan, 'Staf' => $displayBookings->first()?->staffName(), 'Nomor pesanan' => $payment->order_id]) as $label => $value)
        <div class="flex justify-between gap-3">
            <dt class="shrink-0 text-sf-muted">{{ $label }}</dt>
            <dd class="sf-num min-w-0 text-right font-semibold [overflow-wrap:anywhere]">{{ $value }}</dd>
        </div>
    @endforeach
</dl>
