{{--
    Temporary offer inside the pricing of the public home (FR-PUBLIC-009). It follows EarlyAccessWindow: when sign-ups close,
    it disappears by itself. Visitors with an account find the offer on their subscription page, so only guests see it here.
    The closing date and the conditions stand on /early-access only.
    `$isOpen` and `$trialDays` come from the view composer in AppServiceProvider.
--}}
@if ($isOpen && auth()->guest())
    <div id="early-access" class="mt-10 rounded-[28px] bg-bq-primary-light p-5 md:mt-12 md:p-8 lg:p-10">
        <div class="flex flex-wrap items-center justify-between gap-x-10 gap-y-5">
            <div class="min-w-0">
                <h3 class="text-[30px] leading-[1.05] font-bold tracking-[-.035em] text-balance md:text-[44px]">Coba Premium {{ $trialDays }} hari, gratis</h3>
            </div>
            <div class="max-sm:w-full">
                <a href="{{ route('early-access') }}" class="bq-btn bq-btn-primary min-h-14 px-7 text-base max-sm:w-full">Coba Premium gratis</a>
            </div>
        </div>
        <x-public.landing.free-days :days="$trialDays" class="mt-7 md:mt-9" />
    </div>
@endif
