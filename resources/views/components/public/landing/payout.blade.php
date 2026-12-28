{{--
    The way of the money, and what the owner receives from one booking as a receipt. The visitor slides the price; every amount
    comes prepared from App\Actions\Payout\GetPayoutExamples ($examples), so the page only picks one.
--}}
@php
    $start = 5;
    $first = $examples[$start];
    $payoutTime = config('support.payout_time');
    $minimum = \App\Support\Rupiah::format(config('payouts.min_amount', 10000));
@endphp

<section id="uang" aria-labelledby="payout-title" x-data="payoutExample(@js($examples), {{ $start }})" class="bg-bq-data-text text-white">
    <div class="mx-auto grid max-w-[1296px] grid-cols-1 gap-x-16 gap-y-10 px-4 py-20 md:px-8 md:py-24 lg:grid-cols-[minmax(0,1fr)_430px] lg:items-center xl:px-12">
        <div>
            <x-public.landing.heading id="payout-title" class="max-w-[15ch]!">Uang Anda, dari pelanggan sampai rekening</x-public.landing.heading>

            <ol class="lp-money mt-8 md:mt-10">
                @foreach ([['phone', 'Pelanggan membayar'], ['wallet', 'Saldo BookQu Anda'], ['card', 'Rekening bank Anda']] as [$icon, $label])
                    <li><span aria-hidden="true"><x-owner.icon :name="$icon" class="size-6" /></span>{{ $label }}</li>
                @endforeach
            </ol>
            <p class="mt-5 max-w-[46ch] text-base">Ajukan pencairan mulai {{ $minimum }}, tim kami memeriksa lalu mentransfernya ke rekening Anda{{ $payoutTime ? ', sampai dalam '.$payoutTime : '' }}.</p>

            <label class="mt-10 grid gap-2 text-base font-bold md:mt-12"><span class="flex flex-wrap items-baseline justify-between gap-x-4">Geser harga layanan Anda <span class="bq-num font-bq-display text-bq-title" x-text="shown.price">{{ $first['price'] }}</span></span>
                <input type="range" min="0" max="{{ count($examples) - 1 }}" step="1" value="{{ $start }}" x-ref="range" x-on:input="slide($event.target.value)" x-on:change="rest()" x-on:keydown="press($event)" x-bind:aria-valuetext="example.price" x-bind:style="{ '--filled': (place / {{ count($examples) - 1 }} * 100) + '%' }" class="lp-range" style="--filled: {{ round($start / (count($examples) - 1) * 100, 2) }}%">
            </label>
            {{-- On a phone the receipt stands below the screen while the finger is on the slider, so the answer is repeated here. --}}
            <p aria-hidden="true" class="flex items-baseline justify-between gap-4 text-base font-bold lg:hidden">Anda menerima <span class="bq-num font-bq-display text-bq-figure" x-text="shown.net">{{ \App\Support\Rupiah::format($first['basic']['net']) }}</span></p>
            <div role="group" aria-label="Paket" class="mt-5 flex w-fit gap-1 rounded-[14px] bg-white/15 p-1 text-bq-form font-semibold">
                @foreach (['basic' => 'Basic', 'paid' => 'Basic+ dan Premium'] as $key => $label)
                    <button type="button" x-on:click="plan = '{{ $key }}'" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" x-bind:aria-pressed="(plan === '{{ $key }}').toString()"
                        class="min-h-11 cursor-pointer rounded-bq-control px-5 transition-colors hover:bg-white/15 focus-visible:outline-3 focus-visible:outline-white aria-pressed:bg-bq-surface aria-pressed:text-bq-data-text">{{ $label }}</button>
                @endforeach
            </div>
        </div>

        <div data-reveal class="lp-printer">
            <span aria-hidden="true" class="lp-printer-slot"></span>
            <div class="lp-printer-out">
                <div class="lp-receipt">
                    <p class="text-lg font-bold" x-text="$store.business.name">Lapangan Juara</p>
                    <p class="text-bq-body text-bq-text-muted">Contoh satu booking online</p>
                    <dl class="mt-6 grid gap-3 text-base">
                        <div class="flex justify-between gap-4"><dt>Pelanggan membayar</dt><dd class="shrink-0 whitespace-nowrap bq-num font-bold" x-text="shown.price">{{ $first['price'] }}</dd></div>
                        <div class="flex justify-between gap-4"><dt>Biaya pembayaran {{ str_replace('.', ',', (string) config('payment.provider_fee_percent')) }}%</dt><dd class="shrink-0 whitespace-nowrap bq-num">-<span x-text="shown.provider">{{ $first['basic']['provider_fee'] }}</span></dd></div>
                        <div class="flex justify-between gap-4"><dt>Biaya platform</dt><dd class="shrink-0 whitespace-nowrap bq-num" x-text="shown.platform">-{{ $first['basic']['platform_fee'] }}</dd></div>
                    </dl>
                    <p class="mt-5 border-t-2 border-dashed border-bq-border-strong pt-5 text-base font-bold">Masuk ke saldo Anda</p>
                    <p class="bq-num mt-1 font-bq-display text-[clamp(48px,14.5vw,64px)] leading-none font-bold tracking-[-.01em] text-bq-data-text md:text-[74px]" aria-hidden="true" x-text="shown.net">{{ \App\Support\Rupiah::format($first['basic']['net']) }}</p>
                    <p class="sr-only" aria-live="polite" x-text="settled">{{ \App\Support\Rupiah::format($first['basic']['net']) }}</p>
                </div>
            </div>
        </div>
    </div>
</section>
