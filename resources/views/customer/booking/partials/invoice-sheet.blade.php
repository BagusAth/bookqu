{{-- The invoice itself: who, what and how much. Shown in the fold of the paid page and on the invoice page; this part is printed. --}}
<div class="mb-[18px] flex flex-wrap items-start justify-between gap-2.5">
    <div class="min-w-0">
        <h2 id="judul-invoice" class="text-xl font-bold">Invoice pembayaran</h2>
        <p class="sf-num mt-1 text-[13px] text-sf-muted [overflow-wrap:anywhere]">Bukti pembayaran reservasi · No. {{ $invoice['number'] }} · {{ $invoice['date'] }}</p>
    </div>
    <span class="sf-pill" data-tone="{{ $isPaid ? 'success' : 'neutral' }}">{{ $statusLabel }}</span>
</div>
<div class="grid gap-2.5 md:grid-cols-2">
    @foreach (['Pemesan' => [$invoice['name'], collect([$invoice['email'], $invoice['phone']])->filter()->implode(' · ')], 'Bisnis' => [$tenant->namabisnis, $tenant->alamat]] as $label => [$who, $detail])
        <div class="min-w-0 rounded-sf-card-small bg-sf-page px-4 py-3.5 [overflow-wrap:anywhere]">
            <p class="text-xs font-bold text-sf-muted">{{ $label }}</p>
            <p class="mt-1.5 text-[15px] font-bold">{{ $who }}</p>
            @if ($detail)<p class="mt-0.5 text-[13px] text-sf-muted">{{ $detail }}</p>@endif
        </div>
    @endforeach
</div>

<p class="mt-[18px] text-xs font-bold text-sf-muted">Jadwal dan rincian · {{ $invoice['sessionDate'] }}</p>
<ul>
    @foreach ($invoice['sessions'] as $session)
        <li class="flex justify-between gap-4 border-b border-sf-disabled py-3 print:break-inside-avoid">
            <div class="min-w-0 [overflow-wrap:anywhere]">
                <p class="text-[15px] font-semibold">{{ $session['service'] }}</p>
                @if ($session['staff'])<p class="mt-0.5 text-[13px] text-sf-muted">Staf: {{ $session['staff'] }}</p>@endif
                <p class="sf-num mt-0.5 text-[13px] text-sf-muted">{{ $session['time'] }} WIB @if ($session['minutes'] !== null) · {{ $session['minutes'] }} menit @endif · {{ $session['code'] }}</p>
            </div>
            <span class="sf-num shrink-0 text-[15px] font-semibold">{{ $session['amount'] }}</span>
        </li>
    @endforeach
    @foreach ($invoice['extras'] as $item)
        <li class="flex justify-between gap-4 border-b border-sf-disabled py-3">
            <span class="min-w-0 text-[15px] [overflow-wrap:anywhere]">{{ $item['label'] }}</span>
            <span @class(['sf-num shrink-0 text-[15px] font-semibold', 'text-sf-success' => $item['discount']])>{{ $item['amount'] }}</span>
        </li>
    @endforeach
</ul>
@if ($invoice['note'])
    <p class="py-3 text-[13px] text-sf-muted">{{ $invoice['note'] }}</p>
@endif
<div class="mt-3.5 flex flex-wrap items-baseline justify-between gap-x-3">
    <span class="text-[15px] font-bold">Total pembayaran</span>
    <span class="sf-num text-[26px] font-bold">{{ $invoice['amount'] }}</span>
</div>
@unless ($invoice['isFree'])<p class="mt-0.5 text-right text-[13px] text-sf-muted">{{ $invoice['method'] }}</p>@endunless
@if ($invoice['refund'])
    <div class="mt-3 flex items-baseline justify-between gap-3 border-t border-sf-divider pt-3 text-[15px]">
        <span>Pengembalian dana <span class="text-[13px] text-sf-muted">· {{ $invoice['refund']['status'] }}</span></span>
        <span class="sf-num font-bold">{{ $invoice['refund']['amount'] }}</span>
    </div>
@endif
