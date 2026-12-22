{{-- What BookQu does for the owner, one picture per promise. Only released features are listed here. --}}
@php
    $features = [
        ['picture' => 'salon', 'title' => 'Booking masuk sendiri', 'body' => 'Pelanggan memilih layanan dan jam kosong kapan saja dari satu link, tanpa menunggu balasan chat.'],
        ['picture' => 'foto', 'title' => 'Jadwal tanpa bentrok', 'body' => 'Semua booking ada di satu kalender. Jam yang sudah terisi tidak bisa dipilih lagi.'],
        ['picture' => 'podcast', 'title' => 'Pembayaran saat memesan', 'body' => 'QRIS, virtual account, dan e-wallet. Statusnya tercatat sendiri di booking pelanggan.'],
    ];
    // Example bars for the report card.
    $sampleHours = [['09', 35], ['10', 55], ['11', 70], ['12', 40], ['13', 60], ['14', 85], ['15', 100], ['16', 75], ['17', 50]];
@endphp

<section id="features" aria-labelledby="features-title" class="mx-auto max-w-[1296px] scroll-mt-20 px-4 pt-20 md:px-8 md:pt-28 xl:px-12">
    <h2 id="features-title" class="text-[28px] font-bold leading-tight tracking-[-.02em] md:text-[40px]">Fitur utama untuk bisnis Anda</h2>
    <ul class="mt-6 grid gap-4 md:mt-8 md:grid-cols-3 md:gap-6">
        @foreach ($features as $feature)
            <li class="overflow-hidden rounded-[22px] bg-bq-surface shadow-bq-card">
                <img src="{{ asset('images/layanan/'.$feature['picture'].'.svg') }}" alt="" loading="lazy" class="h-44 w-full object-cover md:h-48">
                <div class="p-5 md:p-6">
                    <h3 class="text-lg font-bold">{{ $feature['title'] }}</h3>
                    <p class="mt-1.5 text-bq-form text-bq-text-muted">{{ $feature['body'] }}</p>
                </div>
            </li>
        @endforeach
        <li class="grid items-center gap-6 rounded-[22px] bg-bq-surface p-5 shadow-bq-card md:col-span-3 md:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] md:gap-12 md:p-9">
            <div>
                <h3 class="text-xl font-bold md:text-2xl">Tahu jam ramai dan layanan terlaris</h3>
                <p class="mt-2 text-bq-form text-bq-text-muted">Laporan menunjukkan pendapatan, jam ramai dan sepi, layanan terlaris, serta pelanggan baru dan lama. Tersedia mulai paket Basic+, dan bisa diunduh sebagai CSV.</p>
            </div>
            <div role="img" aria-label="Contoh grafik jam ramai, paling ramai pukul 15.00">
                <div class="flex h-36 items-end gap-1.5 md:h-44 md:gap-2.5" aria-hidden="true">
                    @foreach ($sampleHours as [$hour, $height])
                        <span class="flex h-full min-w-0 grow basis-0 flex-col gap-1.5 text-center">
                            <span class="flex min-h-0 grow items-end"><span @class(['w-full rounded-t-lg', 'bg-bq-accent' => $height === 100, 'bg-bq-primary-border' => $height < 100]) style="height: {{ $height }}%"></span></span>
                            <span class="bq-num text-bq-small text-bq-text-muted">{{ $hour }}</span>
                        </span>
                    @endforeach
                </div>
            </div>
        </li>
    </ul>
</section>
