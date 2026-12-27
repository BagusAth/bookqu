{{--
    What the owner gains, in four blocks that each let the visitor do the thing: let two people want the same hour, trade the chats for a
    link, pay, and read the busy hours. resources/js/public/landing/features.js. Only released features are listed here.
--}}
@php
    $chats = ['Kak, jam 7 kosong?', 'Kalau jam 8 ada?', 'Harganya berapa ya?', 'Transfernya ke mana?'];
    $busy = [['09.00', 6], ['11.00', 9], ['13.00', 8], ['15.00', 14], ['17.00', 21], ['19.00', 32], ['21.00', 17]];
@endphp

<section id="features" aria-labelledby="features-title" class="mx-auto max-w-[1296px] px-4 pt-20 md:px-8 md:pt-24 xl:px-12">
    <x-public.landing.heading id="features-title">Jadwal dan pembayaran jadi satu</x-public.landing.heading>
    <div class="lp-bento mt-10 md:mt-14">
        <article class="lp-block bg-bq-surface lg:col-span-7" x-data="sampleRace">
            <h3 class="lp-block-title">Satu jam tidak bisa dipesan dua kali</h3>
            <p class="mt-2 min-h-12 text-base text-bq-text-muted" role="status" x-text="news">Dua orang ingin jam 19.00. Tekan salah satu, siapa yang membayar dahulu?</p>
            <div class="lp-race mt-5">
                @foreach (['Nadia', 'Eka'] as $name)
                    <div class="lp-race-phone" x-bind:data-result="resultOf({{ $loop->index }})">
                        <p class="text-bq-body font-bold">HP {{ $name }}</p>
                        <div aria-hidden="true" class="lp-race-hours bq-num"><span>18.00</span><span data-wanted>19.00</span><span data-next>20.00</span></div>
                        <button type="button" x-on:click="press({{ $loop->index }}, $root)" x-bind:disabled="winner !== null" aria-label="{{ $name }} membayar jam 19.00" class="lp-race-button" x-text="labelOf({{ $loop->index }})">Bayar 19.00</button>
                    </div>
                @endforeach
            </div>
            <button type="button" x-on:click="again()" x-bind:class="winner === null && 'invisible'" class="mt-2 inline-flex min-h-11 cursor-pointer items-center self-start text-bq-form font-bold text-bq-primary underline underline-offset-4">Ulangi</button>
            <x-public.landing.feature-list class="mt-6 grid gap-x-8 md:grid-cols-2">
                <x-public.landing.feature-line>Beberapa jam berurutan dalam satu booking</x-public.landing.feature-line>
                <x-public.landing.feature-line>Kapasitas peserta untuk kelas</x-public.landing.feature-line>
                <x-public.landing.feature-line plan="Basic+">Ruang atau lapangan bersama tidak bentrok</x-public.landing.feature-line>
                <x-public.landing.feature-line plan="Basic+">Pelanggan memilih staf</x-public.landing.feature-line>
                <x-public.landing.feature-line plan="Basic+">Tersambung ke Google Calendar</x-public.landing.feature-line>
            </x-public.landing.feature-list>
        </article>

        <article class="lp-block bg-bq-ink text-white lg:col-span-5" x-data="{ swept: false }">
            <h3 class="lp-block-title">Pertanyaan berulang, cukup satu link</h3>
            <div data-reveal class="lp-chats mt-5" x-bind:data-swept="swept">
                <div aria-hidden="true" class="grid gap-2">
                    @foreach ($chats as $chat)
                        <p class="lp-bubble" style="--order: {{ $loop->index }}">{{ $chat }}</p>
                    @endforeach
                </div>
                <div class="lp-chats-link" x-bind:aria-hidden="(! swept).toString()">
                    <img src="{{ asset('images/bagikan/qr-demo.svg') }}" alt="" class="size-36">
                    <p class="mt-3 max-w-full truncate text-lg font-bold" x-text="$store.business.name">Arena Juara</p>
                    <p class="text-bq-body">Kode ini asli. Pindai untuk membuka demo</p>
                </div>
            </div>
            <button type="button" x-on:click="swept = ! swept" x-text="swept ? 'Lihat chatnya lagi' : 'Ganti dengan satu link'" class="bq-btn mt-5 min-h-12 cursor-pointer self-start bg-white text-bq-form text-bq-ink hover:bg-bq-primary-light">Ganti dengan satu link</button>
            <x-public.landing.feature-list class="mt-6">
                <x-public.landing.feature-line>Link booking, kode QR, dan poster siap cetak</x-public.landing.feature-line>
                <x-public.landing.feature-line>Pelanggan pindah jam sendiri, sesuai batas waktu Anda</x-public.landing.feature-line>
                <x-public.landing.feature-line>Tombol pengingat lewat WhatsApp Anda</x-public.landing.feature-line>
            </x-public.landing.feature-list>
        </article>

        <article class="lp-block bg-bq-accent lg:col-span-5" x-data="sampleLedger">
            <h3 class="lp-block-title">Online atau tunai, semua tercatat</h3>
            <div role="group" aria-label="Coba cara bayar" class="mt-5 flex flex-wrap gap-2">
                @foreach (['QRIS', 'Virtual account', 'E-wallet', 'Tunai'] as $method)
                    <button type="button" x-on:click="pay(@js($method))" class="min-h-11 cursor-pointer rounded-full bg-bq-ink px-4 text-bq-body font-bold text-white transition-colors hover:bg-bq-primary-hover focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-bq-ink">{{ $method }}</button>
                @endforeach
            </div>
            <div class="mt-4 rounded-bq-panel bg-bq-surface p-5">
                <p class="text-bq-small text-bq-text-muted">Tercatat hari ini</p>
                <p class="bq-num font-bq-display text-bq-figure font-bold text-bq-data-text" x-text="$store.business.rupiah(shown)">Rp360.000</p>
                <ul class="lp-ledger mt-3 text-bq-body" role="status">
                    <template x-for="line in lines" x-bind:key="line.id">
                        <li class="lp-ledger-line"><span x-text="line.name"></span><span class="text-bq-text-muted" x-text="line.method"></span><b class="ml-auto text-bq-success">Lunas</b></li>
                    </template>
                </ul>
            </div>
            <x-public.landing.feature-list class="mt-6">
                <x-public.landing.feature-line>QRIS, virtual account, dan e-wallet</x-public.landing.feature-line>
                <x-public.landing.feature-line>Bayar tunai cukup Anda tandai lunas</x-public.landing.feature-line>
                <x-public.landing.feature-line>Refund bisa Anda aktifkan atau matikan</x-public.landing.feature-line>
                <x-public.landing.feature-line>Bukti bayar terkirim otomatis</x-public.landing.feature-line>
            </x-public.landing.feature-list>
        </article>

        <article class="lp-block bg-bq-data-bg lg:col-span-7" x-data="{ at: 5, busy: @js($busy) }">
            <h3 class="lp-block-title">Tahu jam ramai, tahu siapa yang sering datang</h3>
            <p class="mt-2 text-base" role="status"><b class="bq-num">Pukul <span x-text="busy[at][0]">19.00</span></b>, <span class="bq-num" x-text="busy[at][1]">32</span> booking bulan ini</p>
            <div role="group" aria-label="Contoh booking per jam" data-reveal class="lp-chart mt-5">
                @foreach ($busy as [$hour, $count])
                    <button type="button" x-on:click="at = {{ $loop->index }}" x-on:pointerenter="at = {{ $loop->index }}" aria-pressed="{{ $loop->index === 5 ? 'true' : 'false' }}" x-bind:aria-pressed="(at === {{ $loop->index }}).toString()" aria-label="Pukul {{ $hour }}, {{ $count }} booking" class="lp-chart-hour"><span style="height: {{ round($count / 32 * 100) }}%; --order: {{ $loop->index }}" class="lp-chart-bar"></span><span class="bq-num text-bq-small">{{ $hour }}</span></button>
                @endforeach
            </div>
            <x-public.landing.feature-list class="mt-6 grid gap-x-8 md:grid-cols-2">
                <x-public.landing.feature-line plan="Basic+">Laporan jam ramai</x-public.landing.feature-line>
                <x-public.landing.feature-line plan="Basic+">Riwayat dan catatan pelanggan</x-public.landing.feature-line>
                <x-public.landing.feature-line plan="Basic+">Promo, tambahan layanan, dan ulasan</x-public.landing.feature-line>
                <x-public.landing.feature-line plan="Premium">Website usaha dan domain sendiri</x-public.landing.feature-line>
            </x-public.landing.feature-list>
        </article>
    </div>
</section>
