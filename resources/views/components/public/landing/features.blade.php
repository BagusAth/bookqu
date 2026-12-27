{{--
    What the owner no longer does by hand, as four pictures that show the result at rest. Only released features are listed.
    Some belong to a paid plan: one sentence says so, and the plans themselves stand in #pricing.
--}}
@php
    $chats = ['Jam 7 kosong?', 'Berapa harganya?', 'Besok buka?'];
    $payments = [['Nadia', 'QRIS', 'qr'], ['Bayu', 'Virtual account', 'card'], ['Rini', 'E-wallet', 'phone'], ['Oki', 'Tunai', 'wallet']];
    $busy = [['09.00', 6], ['11.00', 9], ['13.00', 8], ['15.00', 14], ['17.00', 21], ['19.00', 32], ['21.00', 17]];
    $more = [['user', 'Pelanggan memilih staf'], ['whatsapp', 'Pengingat lewat WhatsApp Anda'], ['tag', 'Promo'], ['star', 'Ulasan'], ['calendar', 'Google Calendar'], ['customers', 'Akun kasir'], ['globe', 'Website usaha']];
@endphp

<section id="features" aria-labelledby="features-title" class="mx-auto max-w-[1296px] px-4 py-20 md:px-8 md:py-24 xl:px-12">
    <x-public.landing.heading id="features-title">Yang tidak lagi Anda kerjakan sendiri</x-public.landing.heading>
    <div class="lp-bento mt-10 md:mt-14">
        <article class="lp-block bg-bq-surface lg:col-span-7">
            <h3 class="lp-block-title max-w-[22ch]!">Jamnya sudah dibayar, walau orangnya tidak datang</h3>
            <div class="lp-absent">
                <img src="{{ asset('images/layanan/lapangan.svg') }}" alt="" loading="lazy">
                <div class="lp-absent-ticket">
                    <p class="bq-num font-bq-display text-[40px] leading-none font-bold md:text-[56px]">19.00</p>
                    <p class="min-w-0 text-base"><b class="block">Nadia</b>Tidak datang</p>
                    <p class="text-right"><b class="bq-num block font-bq-display text-2xl text-bq-data-text md:text-[32px]">Rp120.000</b><span class="text-bq-body">Dibayar online saat memesan</span></p>
                </div>
            </div>
        </article>

        <article class="lp-block bg-bq-primary-light lg:col-span-5">
            <h3 class="lp-block-title">Pertanyaan yang sama, cukup satu link</h3>
            <div data-reveal class="lp-chats mt-7">
                @foreach ($chats as $chat)
                    <p class="lp-bubble" style="--order: {{ $loop->index }}">{{ $chat }}</p>
                @endforeach
                <p class="lp-bubble lp-bubble-mine" style="--order: 4">Pilih jamnya di sini ya<b class="block text-lg break-all">bookqu.my.id/<span x-data x-text="$store.business.slug">arena-juara</span></b></p>
            </div>
        </article>

        <article class="lp-block bg-bq-data-bg lg:col-span-5">
            <h3 class="lp-block-title">Online atau tunai, satu catatan</h3>
            <ul class="mt-7 rounded-bq-panel bg-bq-surface px-4 py-1 md:px-5">
                @foreach ($payments as [$name, $method, $icon])
                    <li class="lp-ledger-line"><span aria-hidden="true"><x-owner.icon :name="$icon" class="size-5" /></span><b>{{ $method }}</b><span class="text-bq-text-muted max-sm:hidden">{{ $name }}</span><b class="bq-num ml-auto text-bq-data-text" x-data x-text="$store.business.rupiah($store.business.price)">Rp120.000</b></li>
                @endforeach
            </ul>
        </article>

        <article class="lp-block bg-bq-surface lg:col-span-7" x-data="{ at: 5, busy: @js($busy) }">
            <h3 class="lp-block-title">Tahu jam yang paling ramai</h3>
            <div role="group" aria-label="Contoh booking per jam" data-reveal class="lp-chart mt-7">
                @foreach ($busy as [$hour, $count])
                    <button type="button" x-on:click="at = {{ $loop->index }}" x-on:pointerenter="at = {{ $loop->index }}" aria-pressed="{{ $loop->index === 5 ? 'true' : 'false' }}" x-bind:aria-pressed="(at === {{ $loop->index }}).toString()" aria-label="Pukul {{ $hour }}, {{ $count }} booking" class="lp-chart-hour">
                        <span class="lp-chart-count bq-num">{{ $count }}</span><span style="height: {{ round($count / 32 * 78) }}%; --order: {{ $loop->index }}" class="lp-chart-bar"></span><span class="bq-num text-bq-small">{{ $hour }}</span>
                    </button>
                @endforeach
            </div>
            <p class="mt-6 flex items-center gap-3 border-t border-bq-border pt-5 text-base"><span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-full bg-bq-primary-light font-bold text-bq-primary">D</span><span><b>Dina</b>, <span class="bq-num">6</span> kali datang</span></p>
        </article>
    </div>

    <div class="mt-5 flex flex-wrap items-center gap-2.5 md:gap-3">
        <p class="mr-1 text-base font-bold max-md:w-full">Juga ada</p>
        <ul class="contents">
            @foreach ($more as [$icon, $label])
                <li class="inline-flex min-h-11 items-center gap-2.5 rounded-bq-control bg-bq-surface pr-4 pl-3 text-bq-form font-semibold"><x-owner.icon :name="$icon" class="size-5 shrink-0 text-bq-primary" />{{ $label }}</li>
            @endforeach
        </ul>
    </div>
    <p class="mt-6 text-base text-bq-text-muted">Booking dan pembayaran ada di paket gratis, laporan dan fitur tambahan di paket berbayar. <a href="#pricing" class="inline-flex min-h-11 items-center font-bold text-bq-primary underline underline-offset-4">Bandingkan paket</a></p>
</section>
