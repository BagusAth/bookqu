{{--
    Early access page (BQ-175, FR-PUBLIC-009). One offer, one action: the form stands in the first screen and the page
    has no menu. After a sign-up the form makes place for the next step, creating the account. The FAQ texts below also
    feed the FAQPage structured data.
--}}
@php
    $pageTitle = 'Premium gratis '.$trialDays.' hari untuk usaha jasa, BookQu';
    $pageDescription = 'Pakai Premium gratis '.$trialDays.' hari tanpa kartu kredit, dan kami bantu siapkan halaman booking usaha Anda. Setelah itu lanjut di paket Basic yang gratis.';
    $pageUrl = route('early-access');
    $registered = session('early_access_registered');

    $faqs = [
        ['question' => 'Apakah perlu kartu kredit?', 'answer' => 'Tidak. Anda hanya mengisi formulir dan membuat akun.'],
        ['question' => 'Apa yang terjadi setelah '.$trialDays.' hari?', 'answer' => 'Usaha Anda lanjut di paket Basic yang gratis. Tidak ada data yang dihapus. Fitur di luar Basic terkunci, dan terbuka lagi kalau Anda berlangganan.'],
        ['question' => 'Kapan '.$trialDays.' harinya mulai dihitung?', 'answer' => 'Untuk akun baru, sejak akun dibuat. Pakai email yang sama dengan formulir ini supaya Premium aktif.'],
        ['question' => 'Bantuan apa yang saya dapat?', 'answer' => 'Tim kami membantu mengisi layanan, harga, dan jam buka lewat WhatsApp, sampai link Anda siap dibagikan.'],
        ['question' => 'Sampai kapan saya bisa mendaftar?', 'answer' => 'Sampai '.$closesAtLabel.'. Buat akunnya sebelum waktu itu juga.'],
    ];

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

    $steps = [['Buat akun', 'Data Anda sudah terisi. Pakai email yang sama supaya Premium langsung aktif.'], ['Kami bantu isi', 'Layanan, harga, dan jam buka, lewat WhatsApp.'], ['Bagikan link', 'Pelanggan pertama bisa langsung memesan.'], ['Hari ke-'.($trialDays + 1), 'Usaha Anda lanjut di paket Basic yang gratis. Semua data tetap ada.']];
    $question = 'Halo BookQu, saya ingin bertanya tentang early access.';
@endphp

<x-public.landing.layout :title="$pageTitle" :description="$pageDescription" :canonical="$pageUrl" visit="visit_early_access" :og-image="asset('images/bagikan/bookqu.png')">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    </x-slot:head>

    <header class="bg-bq-accent">
        <div class="mx-auto flex h-20 max-w-[1296px] items-center justify-between gap-4 px-4 md:px-8 xl:px-12">
            <x-public.landing.brand />
            <x-public.landing.whatsapp-link :message="$question" class="inline-flex min-h-11 items-center gap-2 text-bq-form font-bold text-bq-ink underline-offset-4 hover:underline" />
        </div>
    </header>

    <main id="konten">
        <section aria-labelledby="hero-title" class="overflow-hidden bg-bq-accent">
            <div class="mx-auto grid max-w-[1296px] items-start gap-x-10 gap-y-8 px-4 pt-2 md:px-8 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] lg:items-stretch lg:gap-x-16 xl:px-12">
                <div class="flex flex-col">
                    <p class="text-bq-form font-bold md:text-base">Early access{{ $isOpen ? ', sampai '.$closesAtLabel : ' sudah ditutup' }}</p>
                    <h1 id="hero-title" class="mt-3 text-[36px] font-bold leading-[1.02] tracking-[-.04em] text-balance md:text-[52px]">Paket Premium gratis {{ $trialDays }}&nbsp;hari, dan kami bantu siapkan halaman Anda</h1>
                    <p class="mt-4 max-w-[520px] text-base">Tanpa kartu kredit. Setelah {{ $trialDays }} hari, usaha Anda lanjut di paket Basic yang gratis.</p>
                    {{-- The booking page of this business appears part by part as the form fills up, and stands complete after the sign-up. --}}
                    <div aria-hidden="true" x-data="{ done: @js((bool) $registered) }" class="mt-auto hidden pt-6 lg:block">
                        <p class="mb-4 text-center text-bq-form font-semibold" x-text="done ? 'Begini nanti halaman booking Anda. Tinggal buat akun.' : $store.business.filled === 1 ? 'Begini nanti halaman booking Anda. Tinggal kirim.' : 'Isi formulir, dan halaman booking Anda mulai terbentuk'">Contoh halaman booking Anda</p>
                        <x-public.landing.phone class="lp-draft">
                            <img src="{{ asset('images/layanan/lapangan.svg') }}" x-bind:src="@js(asset('images/layanan')) + '/' + $store.business.picture + '.svg'" alt="" class="h-32 w-full object-cover">
                            <div class="grid gap-3 p-5">
                                <p class="lp-draft-part min-h-8 truncate px-1 text-xl font-bold" x-bind:data-on="done || $store.business.named || null"><span x-text="$store.business.named ? $store.business.name : @js($registered['business_name'] ?? 'Nama usaha')">{{ $registered['business_name'] ?? 'Nama usaha' }}</span></p>
                                <div class="bq-num grid grid-cols-3 gap-2 text-center text-bq-form font-bold">
                                    @foreach (['15.00', '16.00', '17.00', '18.00', '19.00', '20.00'] as $hour)
                                        <span class="lp-draft-part py-2.5 data-on:bg-bq-primary-light data-on:text-bq-primary" x-bind:data-on="done || $store.business.filled >= {{ $loop->index < 3 ? '.4' : '.6' }} || null"><b>{{ $hour }}</b></span>
                                    @endforeach
                                </div>
                                <p class="lp-draft-part py-3.5 text-center text-bq-form font-bold data-on:bg-bq-primary data-on:text-white" x-bind:data-on="done || $store.business.filled >= .8 || null"><span>Pesan sekarang</span></p>
                            </div>
                            <p class="lp-notice lp-draft-notice" x-bind:data-on="done || $store.business.filled === 1 || null"><x-owner.icon name="bell" class="size-5 shrink-0 text-bq-primary" /><span class="min-w-0"><b class="block">Contoh booking baru</b>Rini, pukul 19.00</span></p>
                        </x-public.landing.phone>
                    </div>
                </div>

                <div id="daftar" class="scroll-mt-6 self-start rounded-[28px] bg-bq-surface p-5 max-lg:mb-14 md:p-8 lg:mb-10 lg:py-6">
                    @if ($registered)
                        <div role="status">
                            <span class="lp-pop grid size-14 place-items-center rounded-full bg-bq-data text-white"><x-owner.icon name="check" class="size-7" stroke-width="3" /></span>
                            <h2 class="mt-5 text-[28px] leading-tight font-bold tracking-[-.02em] md:text-[34px]">Tinggal buat akun</h2>
                            <p class="mt-3 text-base text-bq-text-muted">Pendaftaran early access Anda sudah kami terima. Data di bawah ikut terisi saat Anda membuat akun, dan Premium langsung aktif {{ $trialDays }} hari.</p>
                        </div>
                        <dl class="mt-6 border-t border-bq-border-strong text-base">
                            @foreach (['Usaha' => $registered['business_name'], 'Jenis' => $registered['business_type'], 'Email' => $registered['email']] as $label => $value)
                                <div class="flex justify-between gap-4 border-b border-bq-border-strong py-3"><dt class="text-bq-text-muted">{{ $label }}</dt><dd class="min-w-0 text-right font-bold break-words">{{ $value }}</dd></div>
                            @endforeach
                        </dl>
                        <div class="mt-7 grid gap-3">
                            <a href="{{ route('register') }}" class="bq-btn bq-btn-primary min-h-14 text-base">Buat akun sekarang</a>
                            <x-public.landing.whatsapp-link message="Halo BookQu, saya sudah mendaftar early access dan ingin dibantu membuat halaman booking." class="bq-btn bq-btn-secondary min-h-14 text-base">Bantu saya lewat WhatsApp</x-public.landing.whatsapp-link>
                        </div>
                    @elseif (! $isOpen)
                        <h2 class="text-xl font-bold md:text-2xl">Pendaftaran early access sudah ditutup</h2>
                        <p class="mt-3 text-base text-bq-text-muted">Ditutup {{ $closesAtLabel }}. Anda tetap bisa membuat akun dan memakai paket Basic yang gratis.</p>
                        <a href="{{ route('register') }}" class="bq-btn bq-btn-primary mt-6 min-h-14 w-full text-base">Buat akun gratis</a>
                    @else
                        <form method="POST" action="{{ route('early-access.store') }}" x-data="earlyAccessForm" class="relative grid gap-3">
                            @csrf
                            <h2 class="text-xl font-bold md:text-2xl">Daftar Premium gratis</h2>
                            @if ($errors->any())
                                <x-ui.banner tone="danger" :title="'Ada '.$errors->count().' data yang perlu diperbaiki.'" description="Periksa pesan di bawah tiap kolom, lalu kirim lagi." />
                            @endif
                            <x-public.early-access.form-field name="full_name" label="Nama lengkap" placeholder="Contoh: Bowo" autocomplete="name" minlength="3" maxlength="100" />
                            <div class="grid gap-4 sm:grid-cols-2">
                                <x-public.early-access.form-field name="business_name" label="Nama usaha" placeholder="Contoh: Arena Juara" autocomplete="organization" minlength="2" maxlength="150" />
                                <x-public.early-access.form-field name="business_type" label="Jenis usaha" placeholder="Contoh: Lapangan" minlength="2" maxlength="100" />
                            </div>
                            <x-public.early-access.form-field name="email" type="email" label="Email" placeholder="nama@email.com" autocomplete="email" maxlength="150" />
                            <x-public.early-access.form-field name="whatsapp_number" type="tel" label="Nomor WhatsApp" placeholder="0812 3456 7890" autocomplete="tel" inputmode="tel" maxlength="20" />

                            {{-- Honeypot: hidden from people and assistive technology, filled only by bots --}}
                            <div class="absolute -left-[9999px]" aria-hidden="true">
                                <label for="early-access-website">Website</label>
                                <input id="early-access-website" type="text" name="{{ \App\Http\Requests\EarlyAccess\StoreEarlyAccessSignupRequest::HONEYPOT }}" tabindex="-1" autocomplete="off">
                            </div>

                            <button type="submit" class="bq-btn bq-btn-primary mt-1 min-h-14 w-full cursor-pointer text-base">Daftar Premium gratis</button>
                            <p class="text-bq-small text-bq-text-muted">Data Anda dipakai untuk menghubungi Anda dan mengaktifkan Premium early access. <a href="{{ route('privacy-policy') }}" class="font-semibold text-bq-primary underline underline-offset-2">Kebijakan Privasi</a></p>
                        </form>
                    @endif
                </div>
            </div>
        </section>

        <section aria-labelledby="benefit-title" class="bg-bq-surface">
            <div class="mx-auto max-w-[1296px] px-4 py-20 md:px-8 md:py-24 xl:px-12">
                <x-public.landing.heading id="benefit-title" class="max-w-[16ch]!">Tiga hal yang Anda dapat saat mendaftar</x-public.landing.heading>
                <ul class="lp-steps mt-12 grid grid-cols-1 gap-14 lg:mt-14 lg:grid-cols-3 lg:gap-8">
                    <li class="lp-step">
                        <div aria-hidden="true" data-reveal class="lp-scene grid content-center justify-items-start gap-2.5 bg-bq-primary p-5 lg:p-8">
                            @foreach (['Domain sendiri', 'Pelanggan memilih staf', 'Laporan jam ramai', 'Promo dan voucher', 'Tanpa biaya platform'] as $feature)
                                <p class="lp-tag" style="--order: {{ $loop->index }}"><x-owner.icon name="check" class="size-5 text-bq-data" stroke-width="3" />{{ $feature }}</p>
                            @endforeach
                        </div>
                        <h3 class="mt-7 text-xl font-bold tracking-[-.02em] md:text-2xl">Semua fitur Premium, {{ $trialDays }} hari</h3>
                        <p class="mt-2 text-base text-bq-text-muted">Tanpa membayar dan tanpa kartu kredit.</p>
                    </li>
                    <li class="lp-step">
                        <div aria-hidden="true" data-reveal class="lp-scene grid content-center gap-2.5 bg-bq-data-soft p-5 lg:p-8">
                            <p class="lp-bubble lp-bubble-mine" style="--order: 0">Potong rambut, 45 menit, Rp60.000</p>
                            <p class="lp-bubble lp-bubble-mine" style="--order: 1">Buka Senin sampai Sabtu</p>
                            <p class="lp-bubble" style="--order: 2">Siap, layanan dan jam buka sudah kami isi. Silakan dicek ya</p>
                        </div>
                        <h3 class="mt-7 text-xl font-bold tracking-[-.02em] md:text-2xl">Dibantu menyiapkan</h3>
                        <p class="mt-2 text-base text-bq-text-muted">Kirim daftar layanan, harga, dan jam buka lewat WhatsApp. Kami bantu mengisinya.</p>
                    </li>
                    <li class="lp-step">
                        <div aria-hidden="true" class="lp-scene grid content-center justify-items-center gap-3 bg-bq-ink p-5 text-white lg:p-8">
                            <span class="grid size-40 place-items-center rounded-[28px] bg-bq-surface text-bq-ink"><x-owner.icon name="qr" class="size-28!" stroke-width="1.5" /></span>
                            <p class="max-w-full truncate text-base font-bold">bookqu.my.id/<span x-data x-text="$store.business.slug">arena-juara</span></p>
                        </div>
                        <h3 class="mt-7 text-xl font-bold tracking-[-.02em] md:text-2xl">Link yang siap dibagikan</h3>
                        <p class="mt-2 text-base text-bq-text-muted">Lengkap dengan kode QR dan poster untuk dicetak.</p>
                    </li>
                </ul>
            </div>
        </section>

        <section aria-labelledby="langkah-title" class="lp-band bg-bq-ink text-white">
            <div class="mx-auto max-w-[1296px] px-4 py-20 md:px-8 md:py-24 xl:px-12">
                <x-public.landing.heading id="langkah-title">Dari daftar sampai hari ke-{{ $trialDays + 1 }}</x-public.landing.heading>
                <x-public.landing.free-days :days="$trialDays" class="lp-days-light mt-12 md:mt-16" />
                <ol class="mt-10 grid gap-8 md:grid-cols-4 md:gap-6">
                    @foreach ($steps as [$title, $text])
                        <li class="border-t-2 border-white/40 pt-5">
                            <h3 class="text-xl font-bold tracking-[-.02em]">{{ $title }}</h3>
                            <p class="mt-1.5 text-base">{{ $text }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <x-public.landing.demo :next="$isOpen && ! $registered ? '#daftar' : route('register')" />

        <section aria-labelledby="faq-title" class="bg-bq-surface">
            <div class="mx-auto grid max-w-[1296px] gap-8 px-4 py-20 md:px-8 md:py-24 xl:px-12 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.9fr)] lg:gap-14">
                <x-public.landing.heading id="faq-title">Pertanyaan tentang Premium gratis</x-public.landing.heading>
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
