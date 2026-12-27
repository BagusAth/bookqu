{{--
    Temporary offer on the public home (FR-PUBLIC-009). It follows EarlyAccessWindow: when sign-ups close, the section
    disappears by itself. Someone with an account cannot use the offer any more, so only guests see it.
    `$isOpen` and `$closesAtLabel` come from the view composer in AppServiceProvider.
--}}
@if ($isOpen && auth()->guest())
    <section id="early-access" aria-labelledby="early-access-title" class="lp-band mt-20 bg-bq-accent md:mt-24">
        <div class="mx-auto max-w-[1296px] px-4 py-20 md:px-8 md:py-24 xl:px-12">
            <div class="grid items-end gap-x-16 gap-y-8 lg:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)]">
                <div>
                    <p class="text-base font-bold">Early access, sampai {{ $closesAtLabel }}</p>
                    <h2 id="early-access-title" class="mt-3 max-w-[13ch] text-[42px] leading-none font-bold tracking-[-.04em] text-balance md:text-[72px] xl:text-[84px]">Paket Premium gratis {{ $trialDays }} hari</h2>
                </div>
                <div class="lg:pb-2">
                    <p class="text-base md:text-lg">Tanpa kartu kredit, dan kami bantu menyiapkan halaman booking Anda. Setelah {{ $trialDays }} hari, usaha Anda lanjut di paket Basic yang tetap gratis.</p>
                    <a href="{{ route('early-access') }}" class="bq-btn mt-6 min-h-14 bg-bq-ink px-7 text-base text-white hover:bg-bq-primary-hover focus-visible:outline-bq-ink max-sm:w-full">Daftar Premium gratis</a>
                </div>
            </div>
            <x-public.landing.free-days :days="$trialDays" class="mt-12 md:mt-16" />
        </div>
    </section>
@endif
