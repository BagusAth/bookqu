{{--
    Temporary offer inside the pricing of the public home (FR-PUBLIC-009). It follows EarlyAccessWindow: when sign-ups close,
    it disappears by itself. Visitors with an account find the offer on their subscription page, so only guests see it here.
    `$isOpen`, `$closesAtLabel` and `$trialDays` come from the view composer in AppServiceProvider.
--}}
@if ($isOpen && auth()->guest())
    <div id="early-access" class="mt-10 rounded-[28px] bg-bq-primary-light p-5 md:mt-12 md:p-8 lg:p-10">
        <div class="flex flex-wrap items-end justify-between gap-x-10 gap-y-5">
            <div class="min-w-0">
                <h3 class="text-[30px] leading-[1.05] font-bold tracking-[-.035em] text-balance md:text-[44px]">Coba Premium {{ $trialDays }} hari, gratis</h3>
                <p class="mt-3 max-w-[56ch] text-base">Tanpa kartu kredit, dan setelahnya Anda lanjut di Basic yang gratis.</p>
            </div>
            <div class="max-sm:w-full">
                <a href="{{ route('early-access') }}" class="bq-btn bq-btn-primary min-h-14 px-7 text-base max-sm:w-full">Coba Premium gratis</a>
                <p class="mt-2 text-bq-small text-bq-text-muted">Daftar sampai {{ $closesAtLabel }}</p>
            </div>
        </div>
        <x-public.landing.free-days :days="$trialDays" class="mt-7 md:mt-9" />
    </div>
@endif
