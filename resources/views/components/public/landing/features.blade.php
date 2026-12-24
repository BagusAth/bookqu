{{-- What BookQu does for the owner, one small example of the screen per promise. Only released features are listed here. --}}
@php
    // Example data for the three pictures and the report card.
    $sampleTimes = [['09.00', 'full'], ['10.00', 'free'], ['11.00', 'full'], ['13.00', 'chosen'], ['14.00', 'free'], ['15.00', 'free']];
    $sampleDays = ['Kam' => [['09.00', 'Nadia'], null, ['11.00', 'Oki']], 'Jum' => [['09.00', 'Maya'], ['10.00', 'Sandi'], null], 'Sab' => [null, ['10.00', 'Caca'], ['11.00', 'Hendi']]];
    $sampleHours = [['09', 35], ['10', 55], ['11', 70], ['12', 40], ['13', 60], ['14', 85], ['15', 100], ['16', 75], ['17', 50]];
@endphp

<section id="features" aria-labelledby="features-title" class="mx-auto max-w-[1296px] scroll-mt-20 px-4 pt-10 md:px-8 md:pt-14 xl:px-12">
    <h2 id="features-title" class="text-[28px] font-bold leading-tight tracking-[-.02em] md:text-[40px]">Fitur utama untuk bisnis Anda</h2>
    <ul class="mt-6 grid gap-4 md:mt-8 md:grid-cols-3 md:gap-6">
        <li class="overflow-hidden rounded-[22px] bg-bq-surface shadow-bq-card">
            <div role="img" aria-label="Contoh pelanggan memilih pukul 13.00 untuk layanan potong rambut" class="grid h-52 content-center bg-bq-primary-light px-5 md:px-3 lg:px-6">
                <div class="rounded-bq-panel bg-bq-surface p-3 shadow-bq-card">
                    <div class="flex items-center gap-2.5">
                        <img src="{{ asset('images/layanan/salon.svg') }}" alt="" loading="lazy" class="size-10 shrink-0 rounded-[10px] object-cover">
                        <div class="min-w-0"><p class="truncate text-bq-body font-bold">Potong rambut</p><p class="truncate text-bq-small text-bq-text-muted">Pilih jam, 45 menit</p></div>
                    </div>
                    <div class="bq-num mt-3 grid grid-cols-3 gap-1.5 text-center text-bq-small font-semibold">
                        @foreach ($sampleTimes as [$time, $state])
                            <span @class(['rounded-[9px] py-1.5', 'bg-bq-surface-2 text-bq-text-muted line-through' => $state === 'full', 'border border-bq-border-strong' => $state === 'free', 'bq-selected' => $state === 'chosen'])>{{ $time }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="p-5 lg:p-6">
                <h3 class="text-lg font-bold">Booking masuk sendiri</h3>
                <p class="mt-1.5 text-bq-form text-bq-text-muted">Pelanggan memilih layanan dan jam kosong kapan saja dari satu link, tanpa menunggu balasan chat.</p>
            </div>
        </li>
        <li class="overflow-hidden rounded-[22px] bg-bq-surface shadow-bq-card">
            <div role="img" aria-label="Contoh kalender tiga hari dengan jam yang sudah terisi dan jam kosong" class="grid h-52 grid-cols-3 content-center gap-2 bg-bq-data-soft px-5 md:gap-1.5 md:px-3 lg:gap-2 lg:px-6">
                @foreach ($sampleDays as $day => $slots)
                    <div class="grid min-w-0 gap-1.5">
                        <p class="text-center text-bq-small font-bold">{{ $day }}</p>
                        @foreach ($slots as $slot)
                            @if ($slot)
                                <span class="block h-11 min-w-0 rounded-[10px] bg-bq-data-bg py-1 pl-3 text-bq-small leading-[18px] shadow-[inset_4px_0_0_var(--color-bq-data)] md:max-lg:pl-2"><span class="bq-num block font-bold">{{ $slot[0] }}</span><span class="block truncate">{{ $slot[1] }}</span></span>
                            @else
                                <span class="grid h-11 place-items-center rounded-[10px] border border-dashed border-bq-border-strong bg-bq-surface text-bq-small text-bq-text-muted">Kosong</span>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            </div>
            <div class="p-5 lg:p-6">
                <h3 class="text-lg font-bold">Jadwal tanpa bentrok</h3>
                <p class="mt-1.5 text-bq-form text-bq-text-muted">Semua booking ada di satu kalender. Jam yang sudah terisi tidak bisa dipilih lagi.</p>
            </div>
        </li>
        <li class="overflow-hidden rounded-[22px] bg-bq-surface shadow-bq-card">
            <div role="img" aria-label="Contoh pembayaran QRIS Rp150.000 yang sudah lunas" class="grid h-52 content-center bg-bq-primary-light px-5 md:px-3 lg:px-6">
                <div class="flex items-center gap-4 rounded-bq-panel bg-bq-surface p-4 shadow-bq-card md:max-lg:gap-2.5 md:max-lg:p-3">
                    <span class="grid size-24 shrink-0 place-items-center rounded-bq-control border border-bq-border md:max-lg:size-16"><x-owner.icon name="qr" class="size-16! md:max-lg:size-11!" stroke-width="1.5" /></span>
                    <div class="min-w-0">
                        <p class="text-bq-small text-bq-text-muted">Bayar QRIS</p>
                        <p class="bq-num font-bq-display text-bq-figure-small font-bold md:max-lg:text-xl">Rp150.000</p>
                        <span class="mt-1.5 inline-flex items-center gap-1.5 rounded-full bg-bq-success-bg px-2.5 py-1 text-bq-small font-bold text-bq-success"><x-owner.icon name="check" class="size-3.5" stroke-width="3" />Lunas</span>
                    </div>
                </div>
            </div>
            <div class="p-5 lg:p-6">
                <h3 class="text-lg font-bold">Pembayaran saat memesan</h3>
                <p class="mt-1.5 text-bq-form text-bq-text-muted">QRIS, virtual account, dan e-wallet. Statusnya tercatat sendiri di booking pelanggan.</p>
            </div>
        </li>
        <li class="grid items-center gap-6 rounded-[22px] bg-bq-surface p-5 shadow-bq-card md:col-span-3 md:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] md:gap-12 md:p-9">
            <div>
                <h3 class="text-xl font-bold md:text-2xl">Tahu jam ramai dan layanan terlaris</h3>
                <p class="mt-2 text-bq-form text-bq-text-muted">Laporan menunjukkan pendapatan, jam ramai dan sepi, layanan terlaris, serta pelanggan baru dan lama. Tersedia mulai paket Basic+, dan bisa diunduh sebagai CSV.</p>
            </div>
            <div role="img" aria-label="Contoh grafik jam ramai, paling ramai pukul 15.00">
                <div class="flex h-36 items-end gap-1.5 md:h-44 md:gap-2.5" aria-hidden="true">
                    @foreach ($sampleHours as [$hour, $height])
                        <span class="flex h-full min-w-0 grow basis-0 flex-col gap-1.5 text-center">
                            <span class="flex min-h-0 grow items-end"><span @class(['w-full rounded-t-lg', 'bg-bq-data' => $height === 100, 'bg-bq-heat-2' => $height < 100]) style="height: {{ $height }}%"></span></span>
                            <span class="bq-num text-bq-small text-bq-text-muted">{{ $hour }}</span>
                        </span>
                    @endforeach
                </div>
            </div>
        </li>
    </ul>
</section>
