{{--
    Early access page (BQ-175, FR-PUBLIC-009). One offer, one action: the form stands in the first screen and the page
    has no menu. After a sign-up the form makes place for the next step, creating the account; after the closing date the
    page offers the free plan instead. The FAQ texts below also feed the FAQPage structured data.
--}}
@php
    // A form that was just sent back shows its errors, also in a browser that signed up before.
    $signup = $errors->any() ? null : $registered;
    $offersTrial = $isOpen || $signup !== null;
    $providerFee = str_replace('.', ',', (string) config('payment.provider_fee_percent')).'%';
    $basic = $plans['basic'];
    $platformFee = \App\Support\Rupiah::format($basic['platform_fee']);
    $minimumPayout = \App\Support\Rupiah::format(config('payouts.min_amount', 10000));
    $pageUrl = route('early-access');
    $question = 'Halo BookQu, saya ingin bertanya tentang early access.';

    if ($offersTrial) {
        $heading = 'Halaman booking Anda, Premium gratis '.$trialDays.' hari';
        $pageTitle = 'Premium gratis '.$trialDays.' hari untuk usaha jasa, BookQu';
        $pageDescription = 'Aplikasi booking online untuk usaha jasa. Pakai Premium gratis '.$trialDays.' hari tanpa kartu kredit, dan kami bantu menyiapkan halaman booking Anda.';
    } else {
        $heading = 'Halaman booking Anda, mulai gratis dengan Basic';
        $pageTitle = 'Early access sudah ditutup, mulai gratis dengan Basic, BookQu';
        $pageDescription = 'Pendaftaran early access BookQu sudah ditutup. Anda tetap bisa membuat halaman booking dengan paket Basic yang gratis.';
    }

    $faqs = [
        $offersTrial
            ? ['question' => 'Benar-benar gratis?', 'answer' => 'Ya, langganannya gratis '.$trialDays.' hari dan tanpa kartu kredit. Hanya biaya pembayaran '.$providerFee.' yang dipotong dari tiap booking yang dibayar online.']
            : ['question' => 'Apakah paket Basic benar-benar gratis?', 'answer' => 'Ya, tanpa biaya langganan dan tanpa batas waktu. Anda mendapat '.$basic['bookings'].' booking online per bulan dan '.$basic['services'].' layanan. Tiap pembayaran online dipotong biaya platform '.$platformFee.' dan biaya pembayaran '.$providerFee.'.'],
        ['question' => 'Siapa yang memegang uang saya?', 'answer' => 'Penyedia pembayaran memproses uangnya, lalu tercatat sebagai saldo Anda di BookQu. Anda mengajukan pencairan mulai '.$minimumPayout.', lalu tim kami memeriksa dan mentransfernya.'],
        ['question' => 'Pelanggan harus memasang aplikasi?', 'answer' => 'Tidak. Pelanggan membuka link Anda di browser, tanpa akun.'],
    ];
    if ($offersTrial) {
        array_splice($faqs, 1, 0, [['question' => 'Kapan '.$trialDays.' harinya dimulai?', 'answer' => 'Sejak Anda membuat akun dengan email yang didaftarkan.'.($isOpen ? ' Daftar dan buat akun sebelum '.$closesAtLabel.'.' : '')]]);
        $faqs[] = ['question' => 'Bantuannya seperti apa?', 'answer' => 'Anda mengirim daftar layanan, harga, dan jam buka lewat WhatsApp. Kami bantu mengisinya, lalu Anda memeriksanya.'];
    }

    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebPage',
                '@id' => $pageUrl.'#webpage',
                'url' => $pageUrl,
                'name' => $pageTitle,
                'description' => $pageDescription,
                'inLanguage' => 'id-ID',
                'isPartOf' => ['@type' => 'WebSite', 'name' => 'BookQu', 'url' => url('/')],
            ],
            [
                '@type' => 'Organization',
                'name' => 'BookQu',
                'url' => url('/'),
                'logo' => asset('images/logo.png'),
                'email' => 'bookquind@gmail.com',
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => array_map(fn (array $faq): array => [
                    '@type' => 'Question',
                    'name' => $faq['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
                ], $faqs),
            ],
        ],
    ];
@endphp

<x-public.landing.layout :title="$pageTitle" :description="$pageDescription" :canonical="$pageUrl" visit="visit_early_access" :og-image="asset('images/bagikan/bookqu.png')">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    </x-slot:head>

    <header class="bg-bq-primary-light">
        <div class="mx-auto flex h-16 max-w-[1296px] items-center justify-between gap-4 px-4 md:px-8 lg:h-19 xl:px-12">
            <x-public.landing.brand />
            <x-public.landing.whatsapp-link :message="$question" class="inline-flex min-h-11 items-center gap-2 text-bq-form font-bold text-bq-ink underline-offset-4 hover:underline" />
        </div>
    </header>

    <main id="konten">
        <section aria-labelledby="hero-title" class="lp-early">
            <div class="relative mx-auto grid max-w-[1296px] grid-cols-[minmax(0,1fr)] items-start gap-x-10 px-4 md:px-8 lg:grid-cols-[minmax(0,1fr)_440px] xl:grid-cols-[minmax(0,1fr)_500px] xl:gap-x-16 xl:px-12">
                <div class="flex flex-col lg:min-h-full">
                    <p class="text-bq-form font-semibold text-bq-text-muted md:text-base">Aplikasi booking online untuk usaha jasa</p>
                    <h1 id="hero-title" class="mt-2 text-[33px] leading-[1.06] font-bold tracking-[-.04em] text-balance md:mt-2.5 md:text-[50px] md:leading-[1.04] lg:max-xl:text-[42px]">{{ $heading }}</h1>
                    <p class="mt-2.5 max-w-[530px] text-base md:mt-3.5 md:text-[17px] md:leading-[26px]">Pelanggan memilih jam dan membayar sendiri{{ $offersTrial ? ', kami bantu menyiapkan halamannya' : '' }}.</p>
                    <x-public.early-access.example />
                </div>

                <div class="pb-11 max-lg:mt-4">
                    <x-public.early-access.example strip />
                    <div id="daftar" class="relative scroll-mt-28 rounded-[28px] bg-bq-surface p-4.5 shadow-bq-card md:px-8 md:py-6.5 lg:scroll-mt-6">
                        @if ($signup)
                            <x-public.early-access.registered :signup="$signup" :trial-days="$trialDays" />
                        @elseif (! $isOpen)
                            <h2 class="text-[27px] leading-[1.1] font-bold tracking-[-.03em] text-balance md:text-[32px]">Pendaftaran early access sudah ditutup</h2>
                            <p class="mt-3 text-base text-bq-text-muted">Ditutup {{ $closesAtLabel }}. Anda tetap bisa memulai dengan paket Basic yang gratis.</p>
                            <a href="{{ route('register') }}" class="bq-btn bq-btn-primary mt-6 min-h-14 w-full text-base">Buat akun gratis</a>
                        @elseif ($isKnownEmail)
                            <x-public.early-access.known-email :closes-at-label="$closesAtLabel" :trial-days="$trialDays" />
                        @else
                            <x-public.early-access.form :closes-at-label="$closesAtLabel" :trial-days="$trialDays" />
                        @endif
                    </div>
                </div>
            </div>
        </section>

        @if ($offersTrial)
            <x-public.early-access.days :trial-days="$trialDays" :plans="$plans" :locked-features="$lockedFeatures" :registered="$signup !== null" />
        @endif

        <x-public.early-access.demo-card :first="! $offersTrial" />

        <section aria-labelledby="faq-title">
            <div class="mx-auto grid max-w-[1296px] gap-6 px-4 py-16 md:px-8 md:py-24 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.9fr)] lg:gap-14 xl:px-12">
                <div>
                    <x-public.landing.heading id="faq-title">{{ $offersTrial ? 'Pertanyaan tentang Premium gratis' : 'Pertanyaan sebelum mulai' }}</x-public.landing.heading>
                    <x-public.landing.whatsapp-link :message="$question" class="mt-4 inline-flex min-h-11 items-center gap-2 text-base font-bold text-bq-primary underline-offset-4 hover:underline" />
                </div>
                <div class="border-b border-bq-border-strong">
                    @foreach ($faqs as $faq)
                        <x-public.landing.question :question="$faq['question']" :open="$loop->first">{{ $faq['answer'] }}</x-public.landing.question>
                    @endforeach
                </div>
            </div>
        </section>
    </main>

    <x-public.early-access.footer />
</x-public.landing.layout>
