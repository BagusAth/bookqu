{{-- Opening of the public home: what BookQu does, one step to start, and both sides of one booking: the customer's phone and the owner's board. --}}
<section id="hero" aria-labelledby="hero-title" class="relative overflow-hidden bg-linear-to-b from-bq-primary-light to-bq-background">
    <x-public.landing.orbit class="-right-56 -top-40 size-[560px] lg:-right-52 lg:-top-24 lg:size-[820px]" />
    <div class="relative mx-auto grid max-w-[1296px] gap-x-8 gap-y-8 px-4 pb-16 pt-10 md:gap-y-10 md:px-8 md:pt-14 lg:grid-cols-[minmax(0,1fr)_248px] xl:grid-cols-[minmax(0,1fr)_272px] xl:gap-x-10 xl:px-12">
        <div>
            <h1 id="hero-title" class="max-w-[17ch] text-[36px] font-bold leading-[1.08] tracking-[-.035em] text-balance sm:max-w-none md:text-[52px] xl:text-[62px]">Pelanggan memesan sendiri, jadwal Anda tercatat rapi</h1>
            <p class="mt-4 max-w-[560px] text-base text-bq-text-muted md:mt-5 md:text-lg">Jadwal, pembayaran, dan data pelanggan untuk salon, studio, klinik, dan usaha jasa lain.</p>
            <div class="mt-6 flex flex-wrap gap-3 md:mt-7">
                <x-public.landing.account-action class="bq-btn-primary min-h-14 px-7 text-base" />
                <a href="#features" class="bq-btn bq-btn-secondary min-h-14 px-7 text-base">Lihat fitur</a>
            </div>
        </div>

        {{-- The booking of Rini as the customer sees it; the same one is marked "Baru" on the board. --}}
        <div role="img" aria-label="Contoh tampilan di HP pelanggan: booking Podcast 4 orang atas nama Rini, pukul 14.00, sudah dibayar"
            class="hidden self-end lg:row-span-2 lg:block">
            <p class="mb-3 text-center text-bq-body font-semibold">Di HP pelanggan</p>
            <div class="rounded-[38px] border border-bq-primary-border bg-bq-surface p-2.5 shadow-bq">
                <div class="overflow-hidden rounded-[29px] border border-bq-border">
                    <div class="relative">
                        <img src="{{ asset('images/layanan/podcast.svg') }}" alt="" class="h-44 w-full object-cover object-top">
                        <span class="absolute left-1/2 top-2.5 h-1.5 w-16 -translate-x-1/2 rounded-full bg-bq-surface"></span>
                    </div>
                    <div class="px-4 pb-5">
                        <span class="relative -mt-6 grid size-12 place-items-center rounded-full border-4 border-bq-surface bg-bq-data text-white"><x-owner.icon name="check" class="size-5" stroke-width="3" /></span>
                        <p class="mt-2 text-lg font-bold leading-snug">Booking Anda terkonfirmasi</p>
                        <p class="mt-3 text-bq-body font-semibold">Podcast 4 orang</p>
                        <p class="text-bq-small text-bq-text-muted">Hari ini, 2 jam</p>
                        <p class="bq-num mt-3 rounded-bq-control bg-bq-data-bg py-2.5 pl-4 font-bq-display text-bq-figure-small font-bold shadow-[inset_4px_0_0_var(--color-bq-data)]">14.00 - 16.00</p>
                        <div class="mt-4 grid gap-1.5 text-bq-small">
                            <p class="flex justify-between gap-2"><span class="text-bq-text-muted">Atas nama</span><span class="font-semibold">Rini</span></p>
                            <p class="flex justify-between gap-2"><span class="text-bq-text-muted">Bayar QRIS</span><span class="bq-num font-semibold">Rp300.000</span></p>
                            <p class="flex justify-between gap-2"><span class="text-bq-text-muted">Status</span><span class="font-semibold text-bq-success">Lunas</span></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <x-public.landing.board class="self-end border border-bq-primary-border/60 shadow-[0_20px_50px_rgb(87_70_217/0.12)]" />
    </div>
</section>
