{{--
    What the plans cost and where they differ. The figures stand in the same place for every plan and a mint pill marks what
    grows, so the difference is seen before it is read; on a phone the three plans share one table. Figures and buttons come from
    App\Actions\Subscription\GetPublicPlanCards, the complete lists from x-plan-features.
--}}
@php
    $limit = fn (int $value): string => $value === 0 ? 'Tanpa batas' : number_format($value, 0, ',', '.');
    $rows = array_filter([
        ['calendar', 'Booking online per bulan', array_map(fn (array $card): string => $limit($card['bookings']), $planCards)],
        ['services', 'Layanan', array_map(fn (array $card): string => $limit($card['services']), $planCards)],
        ['user', 'Staf yang bisa dipesan', array_map(fn (array $card): string => $limit($card['staff']), $planCards)],
        ['wallet', 'Biaya platform per pembayaran online', array_map(fn (array $card): string => \App\Support\Rupiah::format($card['platform_fee']), $planCards)],
        ['chart', 'Promo dan laporan jam ramai', array_column($planCards, 'reports')],
        ['globe', 'Website dan domain sendiri', array_column($planCards, 'own_website')],
    ], fn (array $row): bool => ! in_array($row[2], [array_fill(0, count($planCards), false)], true));
    $planCopy = ['basic' => 'Cukup untuk 1 sampai 2 booking online sehari', 'basic-plus' => 'Untuk jadwal yang ramai', 'premium' => 'Untuk tim besar'];
    $planHeadings = ['basic' => 'Isi paket Basic', 'basic-plus' => 'Semua di Basic, ditambah', 'premium' => 'Semua di Basic+, ditambah'];
@endphp

<section id="pricing" aria-labelledby="pricing-title" class="mx-auto max-w-[1296px] px-4 py-20 md:px-8 md:py-24 xl:px-12">
    <x-public.landing.heading id="pricing-title">Mulai gratis, naik paket saat makin ramai</x-public.landing.heading>

    <x-public.landing.early-access />

    <div class="lp-plans mt-4 md:mt-5" style="--rows: {{ count($rows) }}">
        @foreach ($planCards as $card)
            @php($column = $loop->index)
            <article data-plan="{{ $card['key'] }}" aria-labelledby="plan-{{ $card['key'] }}" @class(['lp-plan', 'lp-plan-main' => $card['recommended']])>
                <div class="lp-plan-head">
                    <div class="lp-plan-name">
                        <h3 id="plan-{{ $card['key'] }}" class="font-bold md:text-xl">{{ $card['label'] }}</h3>
                        @if ($card['recommended'])
                            <span class="lp-plan-badge bg-bq-primary-light text-bq-primary">Disarankan</span>
                        @elseif ($card['key'] === 'premium' && $isOpen && auth()->guest())
                            <a href="{{ route('early-access') }}#daftar" class="lp-plan-badge bg-bq-accent hover:underline">Gratis {{ $trialDays }} hari</a>
                        @endif
                    </div>
                    <p class="lp-plan-price bq-num">{{ $card['price'] === 0 ? 'Gratis' : \App\Support\Rupiah::format($card['price']) }}</p>
                    <p class="text-bq-small text-bq-text-muted md:text-bq-form">{{ $card['price'] === 0 ? 'tanpa batas waktu' : 'per bulan' }}</p>
                    <p class="mt-4 text-base max-md:hidden">{{ $planCopy[$card['key']] ?? '' }}</p>
                </div>
                <a href="{{ $card['action']['url'] }}" @class(['bq-btn lp-plan-action', 'bq-btn-primary' => $card['recommended'] && ! $card['action']['is_active_plan'], 'bq-btn-soft' => ! $card['recommended'] && ! $card['action']['is_active_plan'], 'bg-bq-success-bg text-bq-success' => $card['action']['is_active_plan']])>{{ $card['action']['label'] }}</a>
                <dl class="lp-plan-figures">
                    @foreach ($rows as [$icon, $label, $values])
                        @php($grows = $column > 0 && $values[$column] !== $values[$column - 1])
                        <div @class(['lp-plan-row', 'lp-plan-grows' => $grows])>
                            <dt><x-owner.icon :name="$icon" class="size-4.5 shrink-0 md:size-5" /><span>{{ $label }}</span></dt>
                            <dd class="bq-num">
                                @if (is_bool($values[$column]))
                                    <span>@if ($values[$column])<x-owner.icon name="check" class="size-5" stroke-width="3" /><span class="sr-only">Ada</span>@else<i aria-hidden="true"></i><span class="sr-only">Tidak ada</span>@endif</span>
                                @else
                                    <span>{{ $values[$column] }}</span>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </article>
        @endforeach
    </div>

    <details class="lp-question lp-contents mt-4 rounded-[28px] bg-bq-surface md:mt-5">
        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-center gap-2 rounded-[28px] font-bold text-bq-primary focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-bq-primary [&::-webkit-details-marker]:hidden">Lihat semua isi paket<x-owner.icon name="chevron-down" class="size-5" /></summary>
        <div class="grid gap-8 px-5 pt-3 pb-8 md:grid-cols-3 md:gap-5 lg:gap-6 lg:px-8">
            @foreach ($planCards as $card)
                <div>
                    <h3 class="text-bq-form font-bold">{{ $planHeadings[$card['key']] ?? $card['label'] }}</h3>
                    <x-plan-features :plan-key="$card['key']" fee-apart class="mt-3 text-bq-form" />
                </div>
            @endforeach
        </div>
    </details>

    <p class="mt-6 text-center text-bq-form text-bq-text-muted">Semua paket: {{ str_replace('.', ',', (string) config('payment.provider_fee_percent')) }}% dari tiap pembayaran online.</p>
    @if (collect($planCards)->contains(fn (array $card): bool => $card['action']['show_login']))
        <p class="mt-1 text-center text-bq-form"><a href="{{ route('login') }}" class="inline-flex min-h-11 items-center font-bold text-bq-primary underline underline-offset-4">Sudah punya akun? Masuk</a></p>
    @endif
</section>
