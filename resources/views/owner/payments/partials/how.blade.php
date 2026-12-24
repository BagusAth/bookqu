{{-- Cara kerja: the four stops of the money as one line, what a refund does, and the fees of this plan. Nothing to configure (D-016). --}}
@php
    $steps = [
        ['card', 'Pelanggan membayar', 'QRIS, virtual account, atau e-wallet. Slot ditahan selama menunggu, tanpa biaya tambahan untuk pelanggan.', 'Paling lama '.$explanation['deadlineMinutes'].' menit'],
        ['wallet', 'Masuk saldo', 'Rp100.000 menjadi '.$rupiah($explanation['example']['net_amount']).' setelah biaya.', 'Langsung'],
        ['check', 'Anda cairkan', 'Pilih jumlah dan rekening. Tim BookQu memeriksa.', 'Kapan saja'],
        ['external', 'Sampai di rekening', 'Ditransfer oleh tim BookQu, lengkap dengan bukti.', 'Jam kerja'],
    ];
@endphp

<section class="bq-rows p-4 sm:p-6" aria-label="Empat langkah uang Anda">
    {{-- One line through the four stops: down on a phone, across on a wide screen. --}}
    <ol class="grid grid-cols-[minmax(0,1fr)] @3xl/page:grid-cols-4">
        @foreach ($steps as [$icon, $heading, $text, $time])
            <li class="relative flex gap-4 not-last:pb-6 @3xl/page:block @3xl/page:pb-0! @3xl/page:not-last:pr-6">
                @unless ($loop->last)<span aria-hidden="true" class="absolute top-11 bottom-0 left-[1.3125rem] w-0.5 bg-bq-primary-border @3xl/page:top-[1.3125rem] @3xl/page:right-0 @3xl/page:bottom-auto @3xl/page:left-11 @3xl/page:h-0.5 @3xl/page:w-auto"></span>@endunless
                <span @class(['relative grid size-11 shrink-0 place-items-center rounded-full', 'bg-bq-data-bg text-bq-data-text' => $loop->index === 1, 'bg-bq-primary-light text-bq-primary' => $loop->index !== 1])><x-owner.icon :name="$icon" /></span>
                <div class="min-w-0 @3xl/page:mt-4">
                    <p class="text-bq-small font-semibold text-bq-text-muted">{{ $time }}</p>
                    <h2 class="text-bq-section text-bq-ink">{{ $heading }}</h2>
                    <p class="mt-1 text-bq-text-muted">{{ $text }}</p>
                </div>
            </li>
        @endforeach
    </ol>
</section>

<div class="grid grid-cols-[minmax(0,1fr)] gap-4 @3xl/page:grid-cols-2">
    <section class="bq-rows p-5" aria-labelledby="refund-title">
        <h2 id="refund-title" class="text-bq-section text-bq-ink">Kalau ada refund</h2>
        <p class="mt-1 text-bq-text-muted">Uang pelanggan diambil dari saldo Anda. Biaya pembayaran tidak kembali, kecuali refund terjadi karena kesalahan BookQu.</p>
        <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <b class="block text-bq-ink">Batas minta refund</b>
                <p class="text-bq-text-muted">{{ ! $explanation['refundsEnabled'] ? 'Refund tidak aktif' : ($explanation['cancelBeforeHours'] > 0 ? $explanation['cancelBeforeHours'].' jam sebelum jadwal' : 'Sesuai kebijakan booking Anda') }}</p>
            </div>
            <x-ui.button :href="route('owner.settings', ['tab' => 'policy'])">Ubah kebijakan</x-ui.button>
        </div>
    </section>
    <section class="bq-rows p-5" aria-labelledby="fees-title">
        <h2 id="fees-title" class="text-bq-section text-bq-ink">Biaya di paket Anda</h2>
        <dl class="mt-3 grid gap-3">
            @foreach (['Biaya platform' => $explanation['platformFee'], 'Biaya SingaPay' => $explanation['providerFeePercent'].'% dari setiap pembayaran online, dibulatkan ke atas', 'Ditambahkan ke pelanggan' => 'Tidak ada'] as $term => $value)
                <div class="grid gap-x-4 sm:grid-cols-2"><dt class="text-bq-text-muted">{{ $term }}</dt><dd class="font-semibold text-bq-ink">{{ $value }}</dd></div>
            @endforeach
        </dl>
    </section>
</div>
