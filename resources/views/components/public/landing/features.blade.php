{{--
    What the owner no longer does by hand, as four pictures of the same size that show the result at rest. Only released
    features are listed; which plan holds what stands in #pricing.
--}}
@php
    $chats = ['Jam 7 kosong?', 'Berapa harganya?', 'Besok buka?'];
    $payments = [['Nadia', 'QRIS', 'qr'], ['Bayu', 'Virtual account', 'card'], ['Rini', 'E-wallet', 'phone'], ['Oki', 'Tunai', 'wallet']];
    $busy = [['09.00', 6], ['11.00', 9], ['13.00', 8], ['15.00', 14], ['17.00', 21], ['19.00', 32], ['21.00', 17]];
@endphp

<section id="features" aria-labelledby="features-title" class="mx-auto max-w-[1296px] px-4 py-20 md:px-8 md:py-24 xl:px-12">
    <x-public.landing.heading id="features-title">Yang tidak lagi Anda kerjakan sendiri</x-public.landing.heading>
    <div class="lp-bento mt-10 md:mt-14">
        <article class="lp-block bg-bq-surface">
            <h3 class="lp-block-title">Pelanggan tidak datang, uangnya tetap masuk</h3>
            <div class="lp-absent">
                <img src="{{ asset('images/layanan/lapangan.svg') }}" alt="" loading="lazy">
                <div class="lp-absent-ticket">
                    <p class="bq-num font-bq-display text-[40px] leading-none font-bold md:text-[56px] lg:max-xl:text-[34px]">19.00</p>
                    <p class="text-base whitespace-nowrap"><b class="block">Nadia</b>Tidak datang</p>
                    <p class="text-right"><b class="bq-num block font-bq-display text-2xl text-bq-data-text md:text-[32px]">Rp120.000</b><span class="text-bq-body">Sudah dibayar saat memesan</span></p>
                </div>
            </div>
        </article>

        <article class="lp-block bg-bq-primary-light">
            <h3 class="lp-block-title">Pertanyaan yang sama, cukup satu link</h3>
            <div data-reveal class="lp-chats">
                @foreach ($chats as $chat)
                    <p class="lp-bubble" style="--order: {{ $loop->index }}">{{ $chat }}</p>
                @endforeach
                <p class="lp-bubble lp-bubble-mine" style="--order: 4">Pilih jamnya di sini ya<b class="block text-lg wrap-anywhere">bookqu.my.id/<wbr><span x-data x-text="$store.business.slug">lapangan-juara</span></b></p>
            </div>
        </article>

        <article class="lp-block bg-bq-data-bg">
            <h3 class="lp-block-title">Online atau tunai, satu catatan</h3>
            <ul class="lp-ledger">
                @foreach ($payments as [$name, $method, $icon])
                    <li class="lp-ledger-line"><span aria-hidden="true"><x-owner.icon :name="$icon" class="size-5" /></span><b>{{ $method }}</b><span class="text-bq-text-muted max-sm:hidden">{{ $name }}</span><b class="bq-num ml-auto text-bq-data-text" x-data x-text="$store.business.rupiah($store.business.price)">Rp120.000</b></li>
                @endforeach
            </ul>
        </article>

        <article class="lp-block bg-bq-surface" x-data="{ at: 5, busy: @js($busy) }">
            <h3 class="lp-block-title">Tahu jam yang paling ramai</h3>
            <div role="group" aria-label="Contoh booking per jam" data-reveal class="lp-chart">
                @foreach ($busy as [$hour, $count])
                    <button type="button" x-on:click="at = {{ $loop->index }}" x-on:pointerenter="at = {{ $loop->index }}" aria-pressed="{{ $loop->index === 5 ? 'true' : 'false' }}" x-bind:aria-pressed="(at === {{ $loop->index }}).toString()" aria-label="Pukul {{ $hour }}, {{ $count }} booking" class="lp-chart-hour">
                        <span class="lp-chart-count bq-num">{{ $count }}</span><span style="height: {{ round($count / 32 * 78) }}%; --order: {{ $loop->index }}" class="lp-chart-bar"></span><span class="bq-num text-bq-small">{{ $hour }}</span>
                    </button>
                @endforeach
            </div>
        </article>
    </div>

</section>
