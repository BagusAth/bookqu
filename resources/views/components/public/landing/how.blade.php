{{-- How to begin, in three steps that each show the thing itself. `$isOpen` comes from the view composer: the help offer belongs to early access. --}}
<section id="cara-kerja" aria-labelledby="how-title" class="bg-bq-surface">
    <div class="mx-auto max-w-[1296px] px-4 py-20 md:px-8 md:py-24 xl:px-12">
        <x-public.landing.heading id="how-title">Siap dalam tiga langkah</x-public.landing.heading>
        <ol class="mt-10 grid grid-cols-1 gap-10 md:mt-14 lg:grid-cols-3 lg:gap-6 xl:gap-8">
            <li class="lp-step">
                <h3><span aria-hidden="true">1</span>Isi layanan dan jam buka</h3>
                <div role="group" aria-label="Contoh layanan dan hari buka" class="lp-scene grid content-center gap-2 bg-bq-info-bg p-4 md:p-6">
                    <p class="lp-switch cursor-default! font-bold"><span x-data x-text="$store.business.kind">Lapangan</span><span class="bq-num ml-auto" x-data x-text="$store.business.rupiah($store.business.price)">Rp120.000</span></p>
                    @foreach (['Senin' => true, 'Sabtu' => true, 'Minggu' => false] as $day => $opens)
                        <button type="button" role="switch" x-data="{ on: @js($opens) }" x-on:click="on = ! on" aria-checked="{{ $opens ? 'true' : 'false' }}" x-bind:aria-checked="on.toString()" class="lp-switch">
                            <span class="font-bold">{{ $day }}</span><span class="bq-num ml-auto text-bq-body" x-text="on ? '07.00 - 21.00' : 'Tutup'">{{ $opens ? '07.00 - 21.00' : 'Tutup' }}</span><i aria-hidden="true"></i>
                        </button>
                    @endforeach
                </div>
            </li>
            <li class="lp-step">
                <h3><span aria-hidden="true">2</span>Bagikan link atau kode QR</h3>
                <div aria-hidden="true" data-reveal class="lp-scene lp-places bg-bq-primary-light">
                    <div class="lp-place" style="--order: 0">
                        <span class="size-12 shrink-0 overflow-hidden rounded-full"><img src="{{ asset('images/layanan/lapangan.svg') }}" x-data x-bind:src="@js(asset('images/layanan')) + '/' + $store.business.picture + '.svg'" alt="" class="size-full object-cover"></span>
                        <p class="min-w-0"><b class="block truncate" x-data x-text="$store.business.name">Lapangan Juara</b><span class="line-clamp-2 leading-snug font-semibold wrap-anywhere text-bq-primary">bookqu.my.id/<wbr><span x-data x-text="$store.business.slug">lapangan-juara</span></span></p>
                    </div>
                    <p class="lp-bubble lp-bubble-mine lp-place-chat" style="--order: 1">Pilih jam di sini ya</p>
                    <div class="lp-place-desk" style="--order: 2"><img src="{{ asset('images/bagikan/qr-demo.svg') }}" alt="" class="size-24"><b>Pesan di sini</b></div>
                </div>
            </li>
            <li class="lp-step">
                <h3><span aria-hidden="true">3</span>Terima booking</h3>
                <div aria-hidden="true" data-reveal class="lp-scene grid content-center gap-2.5 bg-bq-data-bg p-4 md:p-6">
                    @foreach ([['Rini', '19.00'], ['Tono', '20.00']] as [$name, $hour])
                        <p class="lp-notice" style="--order: {{ $loop->index }}"><span class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-primary-light text-bq-primary"><x-owner.icon name="mail" class="size-5" /></span><span class="min-w-0 grow">Email dari BookQu<b class="block text-base">Booking baru, <span class="bq-num">{{ $hour }}</span></b>{{ $name }}, <span class="bq-num" x-data x-text="$store.business.rupiah($store.business.price)">Rp120.000</span></span><b class="text-bq-data-text">Lunas</b></p>
                    @endforeach
                </div>
            </li>
        </ol>
        @if ($isOpen)
            <div class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-4 md:mt-12">
                <p class="text-base">Belum sempat? Kirim daftar layanan Anda lewat WhatsApp, kami bantu isi.</p>
                <x-public.landing.whatsapp-link message="Halo BookQu, saya ingin dibantu mengisi layanan saya. Ini daftarnya:" class="bq-btn bq-btn-soft min-h-12 text-bq-form">Kirim lewat WhatsApp</x-public.landing.whatsapp-link>
            </div>
        @endif
    </div>
</section>
