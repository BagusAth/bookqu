{{--
    From the sign-up to the day after the trial: the same booking page grows step by step, standing on the free days.
    Then what changes on that day, with the figures of config/plans.php.
--}}
@props(['trialDays', 'plans', 'lockedFeatures', 'registered' => false])

@php
    $after = $trialDays + 1;
    $basic = $plans['basic'];
    $premium = $plans['premium'];
    $steps = [
        ['Buat akun', 'Pakai email yang sama supaya Premium aktif.'],
        ['Kami bantu isi', 'Layanan, harga, dan jam buka, lewat WhatsApp.'],
        ['Bagikan link', 'Lengkap dengan kode QR dan poster.'],
        ['Hari ke-'.$after, 'Lanjut di Basic yang gratis, data tetap ada.'],
    ];

    $limit = fn (int $amount, string $unit = ''): string => $amount === 0 ? 'Tanpa batas' : $amount.$unit;
    $featureNames = ['promos' => 'promo', 'analytics' => 'laporan jam ramai', 'custom-domain' => 'domain sendiri'];
    $providerFee = str_replace('.', ',', (string) config('payment.provider_fee_percent')).'%';
    $rows = [
        ['Booking online', $limit($premium['bookings'], ' per bulan'), $limit($basic['bookings'], ' per bulan')],
        ['Layanan', $limit($premium['services']), $limit($basic['services'])],
        ['Staf yang bisa dibooking', $limit($premium['staff']), $limit($basic['staff'])],
        ['Biaya platform per pembayaran online', \App\Support\Rupiah::format($premium['platform_fee']), \App\Support\Rupiah::format($basic['platform_fee'])],
        ['Biaya pembayaran online', $providerFee, $providerFee],
    ];
    if ($lockedFeatures !== []) {
        $rows[] = [ucfirst(implode(', ', array_map(fn (string $feature): string => $featureNames[$feature], $lockedFeatures))), true, 'Terkunci'];
    }
@endphp

<section aria-labelledby="langkah-title" class="bg-bq-surface">
    <div class="mx-auto max-w-[1296px] px-4 py-16 md:px-8 md:py-24 xl:px-12">
        <x-public.landing.heading id="langkah-title">Dari daftar sampai hari ke-{{ $after }}</x-public.landing.heading>

        <div class="lp-early-stage mt-8 md:mt-10">
            <ol class="lp-early-steps">
                @foreach ($steps as [$title, $text])
                    <li class="lp-early-step">
                        <div>
                            <h3 class="text-xl leading-tight font-bold tracking-[-.02em]">{{ $title }}</h3>
                            <p class="mt-1 text-bq-form text-bq-text-muted">{{ $text }}</p>
                        </div>
                        <div aria-hidden="true" x-data class="lp-early-page">
                            <div class="lp-early-cover">
                                @if (! $loop->first)
                                    <img src="{{ asset('images/layanan/lapangan.svg') }}" x-bind:src="@js(asset('images/layanan')) + '/' + $store.business.picture + '.svg'" alt="" loading="lazy">
                                @endif
                                @if ($loop->index === 1)
                                    <p class="lp-early-chat">Sudah kami isi, silakan dicek</p>
                                @elseif ($loop->index === 2)
                                    <p class="lp-early-link"><x-owner.icon name="link" class="size-4.5" /><span class="truncate"><span class="max-md:hidden lg:max-xl:hidden">bookqu.my.id/</span><span x-text="$store.business.slug">lapangan-juara</span></span></p>
                                @endif
                            </div>
                            <div class="grid grid-cols-[minmax(0,1fr)] gap-2 px-3 pt-3 pb-4 lg:px-3.5">
                                <b class="truncate text-bq-section" x-text="$store.business.name">Lapangan Juara</b>
                                @if ($loop->first)
                                    <span class="lp-early-gap"></span><span class="lp-early-gap"></span>
                                @else
                                    <p class="bq-num flex justify-between gap-2 rounded-bq-small bg-bq-background px-2.5 py-2 text-bq-small font-semibold"><span class="truncate" x-text="$store.business.service">Sewa lapangan</span><span class="max-md:hidden lg:max-xl:hidden" x-text="$store.business.rupiah($store.business.price)">Rp120.000</span></p>
                                    <p class="lp-early-hours">
                                        @foreach ([['17.00', '18.00', '19.00'], ['17.00', '18.00', 'Rini'], ['Dimas', '18.00', 'Rini']][$loop->index - 1] as $slot)
                                            <span data-state="{{ ctype_digit($slot[0]) ? 'free' : 'booked' }}">{{ $slot }}</span>
                                        @endforeach
                                    </p>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
            <div class="lp-early-floor"><x-public.landing.free-days :days="$trialDays" /></div>
        </div>

        <div class="mt-14 grid gap-x-16 gap-y-7 md:mt-16 lg:grid-cols-[minmax(0,1fr)_minmax(0,2.1fr)]">
            <div>
                <h3 id="berubah-title" class="text-[25px] leading-tight font-bold tracking-[-.03em] text-balance md:text-[30px]">Yang berubah di hari ke-{{ $after }}</h3>
                @if ($premium['price'] > 0)
                    <p class="mt-3 max-w-[440px] text-base text-bq-text-muted">Ingin tetap lengkap? {{ $plans['basic-plus']['label'] }} {{ \App\Support\Rupiah::format($plans['basic-plus']['price']) }} atau {{ $premium['label'] }} {{ \App\Support\Rupiah::format($premium['price']) }} per bulan.</p>
                @endif
                <a href="{{ $registered ? route('register') : '#daftar' }}" class="bq-btn bq-btn-primary mt-5 min-h-14 px-7 text-base max-sm:w-full">{{ $registered ? 'Buat akun sekarang' : 'Coba gratis '.$trialDays.' hari' }}</a>
            </div>
            <table aria-labelledby="berubah-title" class="lp-early-compare">
                <thead><tr><td></td><th scope="col">{{ $trialDays }} hari {{ $premium['label'] }}</th><th scope="col">Setelahnya, {{ $basic['label'] }}</th></tr></thead>
                <tbody>
                    @foreach ($rows as [$label, $during, $later])
                        <tr>
                            <th scope="row">{{ $label }}</th>
                            <td>@if ($during === true)<x-owner.icon name="check" class="size-5 text-bq-primary" stroke-width="3" /><span class="sr-only">Termasuk</span>@else{{ $during }}@endif</td>
                            <td>{{ $later }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
