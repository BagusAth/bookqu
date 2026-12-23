{{-- Cara kerja: the four stops of the money, what a refund does, and the fees of this plan. Nothing to configure (D-016). --}}
@php
    $steps = [
        ['card', 'Pelanggan membayar', 'QRIS, virtual account, atau e-wallet. Slot ditahan selama menunggu, tanpa biaya tambahan untuk pelanggan.', 'Paling lama '.$explanation['deadlineMinutes'].' menit'],
        ['wallet', 'Masuk saldo', 'Rp100.000 menjadi '.$rupiah($explanation['example']['net_amount']).' setelah biaya.', 'Langsung'],
        ['check', 'Anda cairkan', 'Pilih jumlah dan rekening. Tim BookQu memeriksa.', 'Kapan saja'],
        ['external', 'Sampai di rekening', 'Ditransfer oleh tim BookQu, lengkap dengan bukti.', 'Jam kerja'],
    ];
@endphp

<ol class="grid grid-cols-[minmax(0,1fr)] gap-4 @2xl/page:grid-cols-2 @4xl/page:grid-cols-4">
    @foreach ($steps as [$icon, $heading, $text, $time])
        <li @class(['flex gap-4 rounded-bq-panel p-5 @2xl/page:flex-col', 'bg-bq-primary-light' => $loop->index === 1, 'bg-bq-surface shadow-bq-card' => $loop->index !== 1])>
            <span @class(['grid size-11 shrink-0 place-items-center rounded-bq-control text-bq-primary', 'bg-bq-surface' => $loop->index === 1, 'bg-bq-primary-light' => $loop->index !== 1])><x-owner.icon :name="$icon" /></span>
            <div class="flex min-w-0 flex-1 flex-col"><h2 class="text-bq-section text-bq-ink">{{ $heading }}</h2><p class="mt-1 mb-3 text-bq-text-muted">{{ $text }}</p><b class="mt-auto text-bq-primary">{{ $time }}</b></div>
        </li>
    @endforeach
</ol>

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @3xl/page:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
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
