{{-- Price lines of the checkout, used inside a <dl>. Amounts come from the server quote. --}}
<div class="flex justify-between gap-4">
    <dt class="text-sf-muted">Tanggal</dt>
    <dd class="text-right font-bold">{{ $checkoutSummary['date'] }}</dd>
</div>
@if ($checkoutSummary['staff'])
    <div class="flex justify-between gap-4">
        <dt class="text-sf-muted">Staf</dt>
        <dd class="min-w-0 text-right font-bold [overflow-wrap:anywhere]">{{ $checkoutSummary['staff'] }}</dd>
    </div>
@endif
@foreach ($checkoutSummary['sessions'] as $session)
    <div class="sf-num flex justify-between gap-4">
        <dt class="text-sf-muted">{{ $session['time'] }} WIB</dt>
        <dd class="whitespace-nowrap">{{ $session['price'] }}</dd>
    </div>
@endforeach
<div class="flex justify-between gap-4 border-t border-sf-divider pt-2.5">
    <dt class="sf-num text-sf-muted">{{ count($checkoutSummary['sessions']) }} sesi ({{ $selectedMinutes }} menit)</dt>
    <dd class="sf-num whitespace-nowrap" x-text="shown?.base || initialTotal">{{ $checkoutSummary['total'] }}</dd>
</div>
<template x-for="item in shown?.addOns || []" :key="item.id">
    <div class="flex justify-between gap-4">
        <dt class="min-w-0 text-sf-muted [overflow-wrap:anywhere]" x-text="item.name + ' × ' + item.quantity"></dt>
        <dd class="sf-num whitespace-nowrap" x-text="item.amount"></dd>
    </div>
</template>
<div class="flex justify-between gap-4" x-show="shown?.promo" x-cloak>
    <dt class="min-w-0 text-sf-muted [overflow-wrap:anywhere]">Promo <span class="uppercase" x-text="voucherCode"></span></dt>
    <dd class="sf-num whitespace-nowrap text-sf-success" x-text="shown?.promo"></dd>
</div>
