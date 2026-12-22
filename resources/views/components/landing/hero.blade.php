{{-- Opening of the public home: what BookQu does, one step to start, and a sample week that sits half over the band. --}}
@php
    // Example data; it shows the shape of the owner calendar, not a real business.
    $sampleWeek = [
        ['day' => 'Sen', 'slots' => [['09.00', 'Sandi'], ['11.00', 'Nadia'], ['13.00', 'Oki']], 'filled' => 60],
        ['day' => 'Sel', 'slots' => [['10.00', 'Tari'], ['12.00', 'Rini'], ['14.00', 'Caca'], ['16.00', 'Arif']], 'filled' => 80, 'today' => true, 'now' => 1],
        ['day' => 'Rab', 'slots' => [['09.00', 'Arif'], ['11.00', 'Maya']], 'filled' => 40],
        ['day' => 'Kam', 'slots' => [['10.00', 'Nadia'], ['12.00', 'Oki'], ['14.00', 'Tari'], ['16.00', 'Rini']], 'filled' => 80],
        ['day' => 'Jum', 'slots' => [['09.00', 'Rini'], ['11.00', 'Caca'], ['13.00', 'Arif']], 'filled' => 60],
        ['day' => 'Sab', 'slots' => [['10.00', 'Maya'], ['12.00', 'Sandi'], ['14.00', 'Nadia'], ['16.00', 'Oki']], 'filled' => 100],
    ];
@endphp

<section id="hero" aria-labelledby="hero-title">
    <div class="relative overflow-hidden bg-bq-primary text-white">
        <x-landing.orbit class="-right-44 -top-72 size-[560px] md:-right-24 md:-top-[440px] md:size-[860px]" />
        <div class="relative mx-auto max-w-[760px] px-4 pb-44 pt-12 text-center md:pb-60 md:pt-16">
            <h1 id="hero-title" class="text-[34px] font-bold leading-[1.1] tracking-[-.03em] text-balance md:text-[60px]">Kelola booking bisnis Anda lebih mudah</h1>
            <p class="mx-auto mt-5 max-w-[560px] text-base text-white/90 md:text-lg">Jadwal, pembayaran, dan data pelanggan untuk salon, studio, klinik, dan usaha jasa lain.</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <x-landing.account-action class="min-h-14 bg-bq-accent px-7 text-base text-bq-ink hover:bg-[#F5A93A]" />
                <a href="#features" class="bq-btn min-h-14 bg-white/15 px-7 text-base text-white hover:bg-white/25">Lihat fitur</a>
            </div>
        </div>
    </div>

    <div class="relative mx-auto -mt-32 max-w-[1296px] px-4 md:-mt-44 md:px-8 xl:px-12">
        <div class="rounded-[24px] bg-bq-surface p-4 shadow-bq md:p-6" role="img" aria-label="Contoh kalender BookQu selama satu minggu, berisi jam dan nama pelanggan">
            <div class="flex items-center justify-between gap-3">
                <span class="text-lg font-bold">Kalender</span>
                <span class="text-bq-small text-bq-text-muted">Contoh tampilan</span>
            </div>
            <div class="mt-4 grid grid-cols-3 gap-2 md:grid-cols-6 md:gap-2.5">
                @foreach ($sampleWeek as $sample)
                    <div @class(['min-w-0', 'max-md:hidden' => $loop->index > 2])>
                        <div @class(['rounded-bq-control px-2 py-2 text-center text-bq-small font-bold', 'bg-bq-primary text-white' => $sample['today'] ?? false, 'bg-bq-primary-light' => ! ($sample['today'] ?? false)])>
                            {{ $sample['day'] }}
                            <span @class(['mx-auto mt-1.5 block h-1 w-4/5 overflow-hidden rounded-full', 'bg-white/30' => $sample['today'] ?? false, 'bg-bq-primary-border' => ! ($sample['today'] ?? false)])><span @class(['block h-full rounded-full', 'bg-bq-accent' => $sample['today'] ?? false, 'bg-bq-primary' => ! ($sample['today'] ?? false)]) style="width: {{ $sample['filled'] }}%"></span></span>
                        </div>
                        @foreach ($sample['slots'] as [$time, $customer])
                            <div @class(['mt-2 rounded-bq-control px-3 py-2', 'bg-bq-accent-bg' => ($sample['now'] ?? null) === $loop->index, 'bg-bq-background' => ($sample['now'] ?? null) !== $loop->index])>
                                <span class="bq-num block text-base font-bold">{{ $time }}</span>
                                <span class="block truncate text-bq-small text-bq-text-muted">{{ $customer }}</span>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
