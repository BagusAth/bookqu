{{-- Plans from App\Actions\Subscription\GetPublicPlanCards; the texts of each plan come from x-plan-features. --}}
@php
    $planCopy = [
        'basic' => 'Untuk usaha yang baru mulai menerima booking online.',
        'basic-plus' => 'Untuk usaha ramai dengan beberapa staf.',
        'premium' => 'Untuk tim besar yang ingin memakai domain sendiri.',
    ];
    $planHeadings = ['basic' => 'Yang Anda dapat', 'basic-plus' => 'Semua di Basic, ditambah', 'premium' => 'Semua di Basic+, ditambah'];
@endphp

<section id="pricing" aria-labelledby="pricing-title" class="mx-auto max-w-[1296px] px-4 pt-20 md:px-8 md:pt-24 xl:px-12">
    <x-public.landing.heading id="pricing-title">Mulai gratis, naik paket saat usaha makin ramai</x-public.landing.heading>

    <div class="lp-plans mt-24 grid gap-x-4 gap-y-24 md:mt-28 md:grid-cols-3 lg:gap-x-6">
        @foreach ($planCards as $card)
            <article data-plan="{{ $card['key'] }}" aria-labelledby="plan-{{ $card['key'] }}" @class(['lp-plan relative flex flex-col rounded-[28px] p-6 md:p-5 lg:p-8', 'bg-bq-surface' => ! $card['recommended'], 'lp-plan-main bg-bq-primary text-white' => $card['recommended']])>
                {{-- As many people as the plan has staff who can be booked. --}}
                <div aria-hidden="true" data-reveal class="lp-crew">
                    @foreach (range(1, $card['staff']) as $person)
                        <x-public.landing.person :shirt="['var(--color-bq-data)', '#7567E3', 'var(--color-bq-accent)'][$person % 3]" style="--order: {{ $person }}" />
                    @endforeach
                </div>
                <div class="flex min-h-11 items-center justify-between gap-3">
                    <h3 id="plan-{{ $card['key'] }}" class="text-xl font-bold">{{ $card['label'] }}</h3>
                    @if ($card['recommended'])
                        <span class="rounded-full bg-bq-accent px-3 py-1.5 text-bq-small font-bold text-bq-ink md:max-lg:px-2">Disarankan</span>
                    @elseif ($card['key'] === 'premium' && $isOpen && auth()->guest())
                        <a href="{{ route('early-access') }}#daftar" class="inline-flex min-h-11 items-center rounded-full bg-bq-accent px-4 text-bq-small font-bold text-bq-ink hover:underline">Gratis {{ $trialDays }} hari</a>
                    @endif
                </div>
                <p class="bq-num mt-4 font-bq-display text-[56px] leading-none font-bold tracking-[-.01em] md:text-[44px] lg:text-[56px] xl:text-[64px]">{{ $card['price'] === 0 ? 'Gratis' : \App\Support\Rupiah::format($card['price']) }}</p>
                <p class="mt-2 text-bq-form">{{ $card['price'] === 0 ? 'tanpa batas waktu' : 'per bulan' }}</p>
                <p class="mt-5 text-base md:min-h-18 lg:min-h-12">{{ $planCopy[$card['key']] ?? '' }}</p>
                <a href="{{ $card['action']['url'] }}" @class(['bq-btn mt-6 min-h-14 w-full text-base md:max-lg:px-2', 'bg-white text-bq-primary hover:bg-bq-primary-light' => $card['recommended'] && ! $card['action']['is_active_plan'], 'bq-btn-soft' => ! $card['recommended'] && ! $card['action']['is_active_plan'], 'bg-bq-success-bg text-bq-success' => $card['action']['is_active_plan']])>{{ $card['action']['label'] }}</a>
                <p class="mt-7 text-bq-form font-bold">{{ $planHeadings[$card['key']] ?? '' }}</p>
                <x-plan-features :plan-key="$card['key']" :short="6" :phone-short="3" fee-apart class="mt-3 text-bq-form" />
                @if ($card['platform_fee'] > 0)
                    <p class="mt-3 text-bq-body text-bq-text-muted">Biaya platform {{ \App\Support\Rupiah::format($card['platform_fee']) }} per pembayaran online.</p>
                @endif
            </article>
        @endforeach
    </div>
    <p class="mt-8 text-center text-bq-form text-bq-text-muted">Harga paket belum termasuk biaya pembayaran {{ str_replace('.', ',', (string) config('payment.provider_fee_percent')) }}%.</p>
    @if (collect($planCards)->contains(fn (array $card): bool => $card['action']['show_login']))
        <p class="mt-1 text-center text-bq-form text-bq-text-muted"><a href="{{ route('login') }}" class="inline-flex min-h-11 items-center font-bold text-bq-primary underline underline-offset-4">Sudah punya akun? Masuk</a></p>
    @endif
</section>
