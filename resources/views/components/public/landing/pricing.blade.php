{{-- Plans from App\Actions\Subscription\GetPublicPlanCards; the texts of each plan come from x-plan-features. --}}
@php
    $planCopy = [
        'basic' => 'Untuk mulai menerima booking online.',
        'basic-plus' => 'Untuk usaha dengan beberapa staf yang mulai ramai.',
        'premium' => 'Untuk tim besar dan merek sendiri.',
    ];
    $planHeadings = ['basic-plus' => 'Semua di Basic, ditambah', 'premium' => 'Semua di Basic+, ditambah'];
@endphp

<section id="pricing" aria-labelledby="pricing-title" class="mx-auto max-w-[1296px] scroll-mt-20 px-4 pt-20 md:px-8 md:pt-28 xl:px-12">
    <h2 id="pricing-title" class="text-[28px] font-bold leading-tight tracking-[-.02em] md:text-[40px]">Pilih paket sesuai kebutuhan</h2>
    <p class="mt-2 text-base text-bq-text-muted">Mulai gratis dengan Basic, lalu naikkan paket saat bisnis Anda berkembang.</p>

    <div class="mt-6 grid gap-4 md:mt-8 md:grid-cols-3 lg:gap-6">
        @foreach ($planCards as $card)
            <article data-plan="{{ $card['key'] }}" aria-labelledby="plan-{{ $card['key'] }}" @class(['flex flex-col rounded-[22px] bg-bq-surface p-6 md:p-4 lg:p-7', 'shadow-bq-card' => ! $card['recommended'], 'shadow-[0_16px_40px_rgb(87_70_217/0.14)] outline-2 -outline-offset-1 outline-bq-primary' => $card['recommended']])>
                <div class="flex min-h-8 items-center justify-between gap-3">
                    <h3 id="plan-{{ $card['key'] }}" class="text-lg font-bold">{{ $card['label'] }}</h3>
                    @if ($card['recommended'])
                        <span class="rounded-full bg-bq-primary-light px-3 py-1.5 text-bq-small font-bold text-bq-primary md:max-lg:px-2">Disarankan</span>
                    @endif
                </div>
                <p class="mt-2 flex flex-wrap items-baseline gap-x-2">
                    <span class="text-[32px] font-bold leading-tight tracking-[-.02em] md:text-[27px] lg:text-[32px] xl:text-[36px]">{{ $card['price'] === 0 ? 'Gratis' : \App\Support\Rupiah::format($card['price']) }}</span>
                    <span class="text-bq-body text-bq-text-muted">{{ $card['price'] === 0 ? 'tanpa langganan' : 'per bulan' }}</span>
                </p>
                @if ($card['platform_fee'] > 0)
                    <p class="mt-1 text-bq-body font-semibold">Biaya {{ \App\Support\Rupiah::format($card['platform_fee']) }} per transaksi pembayaran online</p>
                @endif
                <p class="mt-1 text-bq-body text-bq-text-muted">{{ $planCopy[$card['key']] ?? '' }}</p>
                @isset($planHeadings[$card['key']])
                    <p class="mt-5 text-bq-body font-bold">{{ $planHeadings[$card['key']] }}</p>
                @endisset
                <x-plan-features :plan-key="$card['key']" :short="6" fee-apart @class(['text-bq-form', 'mt-5' => ! isset($planHeadings[$card['key']]), 'mt-3' => isset($planHeadings[$card['key']])]) />
                <div class="mt-auto pt-7">
                    <a href="{{ $card['action']['url'] }}" @class(['bq-btn min-h-13 w-full text-base md:max-lg:px-2', 'bq-btn-primary' => $card['recommended'] && ! $card['action']['is_active_plan'], 'bq-btn-soft' => ! $card['recommended'] && ! $card['action']['is_active_plan'], 'bg-bq-success-bg text-bq-success' => $card['action']['is_active_plan']])>{{ $card['action']['label'] }}</a>
                </div>
            </article>
        @endforeach
    </div>
    @if (collect($planCards)->contains(fn (array $card): bool => $card['action']['show_login']))
        <p class="mt-6 text-center text-bq-form text-bq-text-muted"><a href="{{ route('login') }}" class="inline-flex min-h-11 items-center font-bold text-bq-primary underline underline-offset-4">Sudah punya akun? Masuk</a></p>
    @endif
</section>
