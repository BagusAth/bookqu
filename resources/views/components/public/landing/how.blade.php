{{-- How BookQu works in three steps, each shown by the thing itself: the opening days, the places of the link, and the phone of the owner. --}}
<section id="cara-kerja" aria-labelledby="how-title" class="mt-20 bg-bq-surface md:mt-24">
    <div class="mx-auto max-w-[1296px] px-4 py-20 md:px-8 md:py-24 xl:px-12">
        <x-public.landing.heading id="how-title" class="max-w-[17ch]!">Siap menerima booking dalam tiga langkah</x-public.landing.heading>
        <ol class="lp-steps mt-12 grid grid-cols-1 gap-14 lg:mt-14 lg:grid-cols-3 lg:gap-8">
            <li class="lp-step">
                <div role="group" aria-label="Contoh hari buka" class="lp-scene grid content-center gap-2 bg-bq-data-soft p-5 lg:p-8">
                    @foreach (['Senin' => true, 'Jumat' => true, 'Sabtu' => true, 'Minggu' => false] as $day => $isOpen)
                        <button type="button" role="switch" x-data="{ on: @js($isOpen) }" x-on:click="on = ! on" aria-checked="{{ $isOpen ? 'true' : 'false' }}" x-bind:aria-checked="on.toString()" style="--order: {{ $loop->index }}" class="lp-switch">
                            <span class="font-bold">{{ $day }}</span><span class="bq-num ml-auto text-bq-body" x-text="on ? '07.00 - 21.00' : 'Tutup'">{{ $isOpen ? '07.00 - 21.00' : 'Tutup' }}</span><i aria-hidden="true"></i>
                        </button>
                    @endforeach
                </div>
                <h3 class="lp-step-title mt-7 text-xl font-bold tracking-[-.02em] md:text-2xl">1. Isi layanan dan jam buka</h3>
                <p class="mt-2 text-base text-bq-text-muted">Tulis nama, harga, dan durasi. Jam kosong muncul sendiri mengikuti jam buka Anda.</p>
            </li>
            <li class="lp-step">
                <div aria-hidden="true" data-reveal class="lp-scene lp-places bg-bq-primary-light">
                    <div class="lp-place" style="--order: 0">
                        <span class="size-12 shrink-0 overflow-hidden rounded-full"><img src="{{ asset('images/layanan/lapangan.svg') }}" alt="" class="size-full object-cover"></span>
                        <p class="min-w-0"><b class="block truncate" x-data x-text="$store.business.name">Arena Juara</b><span class="block truncate font-semibold text-bq-primary">bookqu.my.id/<span x-data x-text="$store.business.slug">arena-juara</span></span></p>
                    </div>
                    <p class="lp-bubble lp-bubble-mine lp-place-chat" style="--order: 1">Pilih jam di sini ya</p>
                    <div class="lp-place-desk" style="--order: 2"><img src="{{ asset('images/bagikan/qr-demo.svg') }}" alt="" class="size-24"><b>Pesan di sini</b></div>
                </div>
                <h3 class="lp-step-title mt-7 text-xl font-bold tracking-[-.02em] md:text-2xl">2. Bagikan satu link</h3>
                <p class="mt-2 text-base text-bq-text-muted">Taruh di bio Instagram, kirim lewat WhatsApp, atau cetak kode QR-nya untuk meja kasir.</p>
            </li>
            <li class="lp-step">
                <div aria-hidden="true" data-reveal class="lp-scene grid content-start justify-items-center gap-2.5 bg-bq-primary p-5 text-white lg:p-7">
                    <p class="bq-num font-bq-display text-[72px] leading-none font-bold">09.41</p>
                    @foreach ([['Rini', '19.00'], ['Tono', '20.00']] as [$name, $hour])
                        <p class="lp-notice" style="--order: {{ $loop->index }}"><x-owner.icon name="bell" class="size-5 shrink-0 text-bq-primary" /><span class="min-w-0 grow"><b class="block">Booking baru, <span class="bq-num">{{ $hour }}</span></b>{{ $name }}, <span class="bq-num" x-data x-text="$store.business.rupiah($store.business.price)">Rp120.000</span></span><b class="text-bq-data-text">Lunas</b></p>
                    @endforeach
                </div>
                <h3 class="lp-step-title mt-7 text-xl font-bold tracking-[-.02em] md:text-2xl">3. Terima booking</h3>
                <p class="mt-2 text-base text-bq-text-muted">Jam itu tertutup, pembayarannya tercatat, dan kabarnya masuk ke email Anda.</p>
            </li>
        </ol>
    </div>
</section>
