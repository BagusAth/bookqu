{{-- What signing up leads to: the link and QR code of the business, and the first paid bookings. Example data only. --}}
@php($card = 'rounded-[22px] bg-bq-surface text-bq-ink shadow-bq')
<div class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-3.5">
    <div class="{{ $card }} col-span-2 flex items-center gap-4 px-5 py-4.5">
        <img src="{{ asset('images/layanan/lapangan.svg') }}" alt="" class="size-14 shrink-0 rounded-full object-cover">
        <p class="min-w-0"><b class="block truncate text-xl">Lapangan Juara</b><span class="block truncate font-semibold text-bq-primary">bookqu.my.id/lapangan-juara</span></p>
        <span class="ml-auto hidden shrink-0 self-start rounded-full border border-bq-border-strong px-3 py-1 text-bq-small font-semibold text-bq-text-muted xl:block">Contoh tampilan</span>
    </div>
    <div class="{{ $card }} row-span-2 grid place-items-center gap-2.5 p-4 text-center font-bold">
        <img src="{{ asset('images/bagikan/qr-demo.svg') }}" alt="" class="w-full max-w-32 wide:max-w-40">Pesan di sini
    </div>
    @foreach ([['Rini', '19.00'], ['Tono', '20.00']] as [$name, $hour])
        <div class="{{ $card }} flex items-center justify-between gap-3 px-5 py-4">
            <p class="min-w-0 text-bq-form"><b class="block truncate text-[17px]">{{ $name }}, <span class="bq-num">{{ $hour }}</span></b><span class="bq-num">Rp120.000</span></p>
            <b class="rounded-full bg-bq-data-bg px-3 py-1 text-bq-body text-bq-data-text">Lunas</b>
        </div>
    @endforeach
</div>
