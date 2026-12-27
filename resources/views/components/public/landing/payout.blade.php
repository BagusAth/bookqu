{{--
    What the owner receives from one booking, as a receipt. The visitor slides the price; every amount comes prepared from
    App\Actions\Payout\GetPayoutExamples ($examples), so the page only picks one.
--}}
@php
    $start = 5;
    $first = $examples[$start];
    $payoutTime = config('support.payout_time');
    $steps = [
        ['Pelanggan membayar', 'Lewat QRIS, virtual account, atau e-wallet.'],
        ['Masuk ke saldo BookQu Anda', 'Potongannya terlihat di setiap booking.'],
        ['Cair ke rekening Anda', 'Minimal '.\App\Support\Rupiah::format(config('payouts.min_amount', 10000)).($payoutTime ? ', sampai dalam '.$payoutTime.'.' : '. Setelah Anda ajukan, tim kami memeriksa lalu mentransfernya.')],
    ];
@endphp

<section aria-labelledby="payout-title" x-data="payoutExample(@js($examples), {{ $start }})" class="lp-band mt-20 bg-bq-data-text text-white md:mt-24">
    <div class="mx-auto max-w-[1296px] px-4 py-20 md:px-8 md:py-24 xl:px-12">
        <div class="grid grid-cols-1 gap-x-16 gap-y-12 lg:grid-cols-[minmax(0,1fr)_430px] lg:items-center">
            <div>
                <x-public.landing.heading id="payout-title" class="max-w-[16ch]!">Berapa yang Anda terima dari satu booking?</x-public.landing.heading>
                <label class="mt-10 grid gap-2 text-base font-bold md:mt-14"><span class="flex flex-wrap items-baseline justify-between gap-x-4">Geser harga layanan Anda <span class="bq-num font-bq-display text-bq-title" x-text="example.price">{{ $first['price'] }}</span></span>
                    <input type="range" min="0" max="{{ count($examples) - 1 }}" step="1" value="{{ $start }}" x-model.number="index" x-bind:aria-valuetext="example.price" x-bind:style="{ '--filled': (index / {{ count($examples) - 1 }} * 100) + '%' }" class="lp-range" style="--filled: {{ round($start / (count($examples) - 1) * 100, 2) }}%">
                </label>
                <div role="group" aria-label="Paket" class="mt-5 flex w-fit gap-1 rounded-full bg-white/15 p-1 text-bq-form font-semibold">
                    @foreach (['basic' => 'Basic', 'paid' => 'Basic+ dan Premium'] as $key => $label)
                        <button type="button" x-on:click="plan = '{{ $key }}'" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" x-bind:aria-pressed="(plan === '{{ $key }}').toString()"
                            class="min-h-11 cursor-pointer rounded-full px-5 transition-colors hover:bg-white/15 focus-visible:outline-3 focus-visible:outline-bq-accent aria-pressed:bg-bq-surface aria-pressed:text-bq-data-text">{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            <div data-reveal class="lp-printer">
                <span aria-hidden="true" class="lp-printer-slot"></span>
                <div class="lp-printer-out">
                    <div class="lp-receipt" x-ref="receipt">
                        <p class="text-lg font-bold" x-text="$store.business.name">Arena Juara</p>
                        <p class="text-bq-body text-bq-text-muted">Contoh rincian satu booking online</p>
                        <dl class="mt-6 grid gap-3 text-base">
                            <div class="flex justify-between gap-4"><dt>Pelanggan membayar</dt><dd class="shrink-0 whitespace-nowrap bq-num font-bold" x-text="example.price">{{ $first['price'] }}</dd></div>
                            <div class="flex justify-between gap-4"><dt>Biaya pembayaran {{ str_replace('.', ',', (string) config('payment.provider_fee_percent')) }}%</dt><dd class="shrink-0 whitespace-nowrap bq-num">-<span x-text="example[plan].provider_fee">{{ $first['basic']['provider_fee'] }}</span></dd></div>
                            <div class="flex justify-between gap-4"><dt>Biaya platform</dt><dd class="shrink-0 whitespace-nowrap bq-num" x-text="plan === 'basic' ? '-' + example.basic.platform_fee : 'Tidak ada'">-{{ $first['basic']['platform_fee'] }}</dd></div>
                        </dl>
                        <p class="mt-5 border-t-2 border-dashed border-bq-border-strong pt-5 text-base font-bold">Anda menerima</p>
                        <p class="bq-num mt-1 font-bq-display text-[clamp(48px,14.5vw,64px)] leading-none font-bold tracking-[-.01em] text-bq-data-text md:text-[74px]" aria-hidden="true" x-text="shown">{{ \App\Support\Rupiah::format($first['basic']['net']) }}</p>
                        <p class="sr-only" aria-live="polite" x-text="settled">{{ \App\Support\Rupiah::format($first['basic']['net']) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <ol class="lp-money mt-14 grid gap-7 md:mt-20 md:grid-cols-3 md:gap-0">
            @foreach ($steps as [$title, $text])
                <li class="relative border-l-2 border-white/40 pl-5 md:border-t-2 md:border-l-0 md:pt-6 md:pr-8 md:pl-0">
                    <span aria-hidden="true" class="absolute top-1.5 -left-[7px] size-3 rounded-full bg-white md:-top-[7px] md:left-0"></span>
                    <h3 class="text-lg font-bold">{{ $title }}</h3>
                    <p class="mt-1 text-base">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
