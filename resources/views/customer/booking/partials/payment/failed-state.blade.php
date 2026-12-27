{{-- Payment failed or cancelled (design A §7.8). The id and the exact block/hidden class are read by partials/payment/scripts. --}}
@php($restartUrl = $storefrontUrl ?? \App\Support\CustomerBookingRoutes::url('customer.booking.program', $tenant->slug))
<section id="state-failed-card" class="{{ $currentState === 'failed' ? 'block' : 'hidden' }}">
    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start lg:gap-6">
        <div class="sf-card-raised overflow-hidden">
            <div class="flex items-start gap-4 p-[18px] md:p-8 md:pb-7">
                <span class="grid size-14 shrink-0 place-items-center rounded-full bg-sf-danger-bg text-sf-danger md:size-16">
                    <x-customer.icon name="alert" :size="26" />
                </span>
                <div class="min-w-0">
                    <h2 class="text-xl font-bold leading-7 md:text-2xl">Pesanan ini sudah ditutup</h2>
                    <p class="mt-1 text-[15px] leading-[23px] text-sf-muted">Pembayaran tidak selesai dan jadwalnya dilepas. Anda bisa memesan lagi.</p>
                    <div class="mt-5 hidden flex-wrap gap-2.5 md:flex">
                        <a href="{{ $restartUrl }}" class="sf-btn sf-btn-lg">Pilih jadwal lagi</a>
                        @if ($merchantWaUrl ?? null)
                            <a href="{{ $merchantWaUrl }}" target="_blank" rel="noopener noreferrer" class="sf-btn-secondary sf-btn-lg">Hubungi bisnis</a>
                        @endif
                    </div>
                </div>
            </div>
            <div class="sf-ticket-tear" aria-hidden="true"></div>
            <div class="p-[18px] md:px-8 md:py-6">
                @include('customer.booking.partials.next-steps', ['steps' => [
                    ['Pilih jadwal lagi', 'Jam yang sama bisa dipilih bila masih kosong.'],
                    ['Isi data dan bayar', 'Bayar sebelum batas waktu yang tertulis di halaman pembayaran.'],
                    ['Sudah terlanjur membayar?', 'Simpan bukti pembayaran dan hubungi bisnis dengan nomor pesanan ini.'],
                ]])
                @if ($merchantWaUrl ?? null)
                    <a href="{{ $merchantWaUrl }}" target="_blank" rel="noopener noreferrer" class="sf-btn-secondary mt-4 w-full md:hidden"><x-customer.icon name="whatsapp" :size="18" />Hubungi bisnis</a>
                @endif
            </div>
        </div>
        @include('customer.booking.partials.payment.order-recap')
    </div>
    {{-- The bar sits inside the section, so it shows only while this state is shown. --}}
    <x-customer.bottom-bar class="md:hidden" aria-label="Pesan lagi">
        <a href="{{ $restartUrl }}" class="sf-btn sf-btn-lg w-full">Pilih jadwal lagi</a>
    </x-customer.bottom-bar>
</section>
