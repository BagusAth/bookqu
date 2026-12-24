{{--
    Early access page (BQ-175, FR-PUBLIC-009). Sections: hero, steps, benefits, sign-up form, FAQ, closing call.
    Every section is a <section> labelled by its heading; the page has one <h1>. The FAQ texts below also
    feed the FAQPage structured data.
--}}
@php
    $pageTitle = 'Early Access BookQu — Sistem Booking Online Gratis 1 Bulan';
    $pageDescription = 'Daftar early access BookQu: customer booking sendiri lewat satu link, jadwal tercatat otomatis, dan pengingat terkirim sebelum datang. Gratis 1 bulan, tanpa kartu kredit, setup dibantu.';
    $pageUrl = route('early-access');

    $faqs = [
        ['question' => 'Benar-benar gratis?', 'answer' => 'Iya, gratis 1 bulan penuh. Setelah itu kamu bebas memilih lanjut berlangganan atau berhenti.'],
        ['question' => 'Customer saya harus download aplikasi?', 'answer' => 'Nggak. Customer cukup buka link dari HP, pilih layanan dan jam, selesai.'],
        ['question' => 'Saya nggak terlalu ngerti teknologi. Bisa pakai?', 'answer' => 'Bisa. BookQu dibuat untuk owner yang sibuk, bukan untuk orang IT. Kami juga bantu setup dari awal.'],
        ['question' => 'Customer tetap bisa chat WhatsApp?', 'answer' => 'Tetap bisa. WhatsApp tetap untuk ngobrol, BookQu yang urus jadwalnya.'],
        ['question' => 'Bisa untuk bisnis selain barbershop?', 'answer' => 'Bisa, untuk salon, klinik kecantikan, studio foto, kursus privat, dan bisnis jasa lain yang pakai sistem janji temu.'],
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

    $whatsappUrl = $supportWhatsapp
        ? 'https://wa.me/'.preg_replace('/\D/', '', (string) $supportWhatsapp).'?text='.rawurlencode('Halo BookQu, saya mau tanya soal early access.')
        : null;
@endphp

<x-landing.layout :title="$pageTitle" :description="$pageDescription" :canonical="$pageUrl" :og-image="asset('images/booking.png')">
    <x-slot:head>
        {{-- AOS may hide [data-aos] only when JavaScript runs; resources/css/landing/early-access.css --}}
        <script>document.documentElement.classList.add('js-aos');</script>
        <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    </x-slot:head>

    <x-landing.navbar />

    <main id="konten">
        {{-- Hero --}}
        <section id="hero" aria-labelledby="hero-title" class="pb-16 lg:pb-24">
            <div class="relative overflow-hidden bg-linear-to-b from-bq-primary-light to-bq-background px-4 pb-36 pt-12 text-center md:pb-48 md:pt-16">
                <x-landing.orbit class="-right-44 -top-72 size-[560px] md:-right-80 md:-top-[440px] md:size-[860px] xl:-right-24" />
                <div class="relative mx-auto max-w-[760px]">
                    <p data-aos="fade-up" data-aos-delay="0" class="inline-flex items-center gap-2 rounded-full border border-bq-primary-border bg-bq-surface px-4 py-1.5 text-bq-small font-bold text-bq-primary">
                        {{ $isOpen ? 'Daftar sekarang, coba BookQu gratis 1 bulan' : 'Pendaftaran early access sudah ditutup' }}
                    </p>
                    <h1 id="hero-title" data-aos="fade-up" data-aos-delay="50" class="mt-5 text-[34px] font-bold leading-[1.12] tracking-[-.03em] text-balance md:text-[56px]">
                        Sistem booking yang kerjanya kayak punya Admin Sendiri
                    </h1>
                    <p data-aos="fade-up" data-aos-delay="100" class="mx-auto mt-5 max-w-xl text-base text-bq-text-muted md:text-lg">
                        Customer bisa booking sendiri lewat satu link, jadwal tercatat otomatis, dan pengingat terkirim
                        sebelum mereka datang. Nggak perlu lagi bales "Kak, kosong?" satu-satu.
                    </p>
                    <div data-aos="fade-up" data-aos-delay="150" class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                        @if ($isOpen)
                            <a href="#daftar" class="bq-btn bq-btn-primary min-h-14 px-7 text-base">Coba Gratis 1 Bulan</a>
                        @endif
                        @if ($whatsappUrl)
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="bq-btn bq-btn-secondary min-h-14 px-7 text-base">
                                <x-owner.icon name="whatsapp" class="size-5" />
                                Tanya via WhatsApp
                            </a>
                        @endif
                    </div>
                    <p data-aos="fade-up" data-aos-delay="200" class="mt-5 text-bq-form text-bq-text-muted">Gratis 1 bulan · Tanpa kartu kredit · Kami bantu setup</p>
                    @if ($isOpen)
                        <p class="mt-1.5 text-bq-form font-bold">Pendaftaran ditutup {{ $closesAtLabel }}</p>
                    @endif
                </div>
            </div>

            <h2 class="sr-only">Kenapa BookQu</h2>
            <ul class="relative mx-auto -mt-28 grid max-w-[1120px] gap-4 px-4 md:-mt-36 md:grid-cols-3 md:gap-6 md:px-8">
                <x-early-access.feature-card eyebrow="Kami bikin gampang" data-aos="fade-up" data-aos-delay="0">
                    <x-slot:illustration>
                        <p class="text-bq-small text-bq-text-muted">Pilih jam</p>
                        <div class="mt-2 flex gap-2 text-bq-small font-semibold md:max-lg:gap-1 md:max-lg:[&>span]:px-1.5">
                            <span class="rounded-full bg-white px-3 py-1 text-bq-ink">18.00</span>
                            <span class="bq-selected rounded-full px-3 py-1">19.00</span>
                            <span class="rounded-full bg-white px-3 py-1 text-bq-ink">20.00</span>
                        </div>
                        <div class="mt-3 rounded-full bg-bq-data py-1.5 text-center text-bq-small font-semibold text-white">Booking Sekarang</div>
                    </x-slot:illustration>
                    <strong>Bagikan link.</strong> Customer pilih jam. <strong>Booking langsung masuk.</strong>
                </x-early-access.feature-card>

                <x-early-access.feature-card eyebrow="Kami dengerin kamu" data-aos="fade-up" data-aos-delay="150">
                    <x-slot:illustration>
                        <div class="ml-auto w-4/5 rounded-xl bg-white p-2.5 text-bq-small">
                            <p class="text-bq-text-muted">Booking baru</p>
                            <p class="font-semibold text-bq-ink">Fade + Cuci · 19.00</p>
                        </div>
                        <div class="mt-2 w-4/5 rounded-xl bg-white p-2.5 text-bq-small">
                            <p class="text-bq-text-muted">Otomatis</p>
                            <p class="font-semibold text-bq-ink">Pengingat terkirim ke customer</p>
                        </div>
                    </x-slot:illustration>
                    Dibangun dari obrolan langsung dengan <strong>owner bisnis di Semarang</strong>
                </x-early-access.feature-card>

                <x-early-access.feature-card eyebrow="Kami kasih datanya" data-aos="fade-up" data-aos-delay="200">
                    <x-slot:illustration>
                        <p class="text-bq-small text-bq-text-muted">Jam paling ramai</p>
                        <div class="mt-2 flex h-16 items-end gap-1.5">
                            @foreach ([30, 45, 60, 90, 100, 70, 40] as $barHeight)
                                <span @class(['w-full rounded-t', 'bg-bq-data' => $barHeight === 100, 'bg-bq-heat-2' => $barHeight !== 100]) style="height: {{ $barHeight }}%"></span>
                            @endforeach
                        </div>
                    </x-slot:illustration>
                    Biar kamu tahu <strong>pelanggan setia &amp; jam paling ramai</strong>
                </x-early-access.feature-card>
            </ul>
        </section>

        {{-- Steps --}}
        <section id="langkah" aria-labelledby="langkah-title" class="px-4 py-12 md:px-8 lg:py-20">
            <div class="mx-auto grid max-w-[1120px] items-center gap-8 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] lg:gap-14">
                <x-early-access.section-heading id="langkah-title" align="left" data-aos="fade-right" title="Mulai dalam tiga langkah"
                    lead="Gabung bersama BookQu dengan 3 langkah mudah, cepat, dan simpel." />
                <ol class="grid gap-5">
                    <x-early-access.step-card :number="1" title="Daftar early access" data-aos="fade-left" data-aos-delay="0">Isi form di bawah, cuma 1 menit.</x-early-access.step-card>
                    <x-early-access.step-card :number="2" title="Kami bantu setup" data-aos="fade-left" data-aos-delay="150">Layanan, jam buka, dan staff kamu kami masukkan bareng-bareng.</x-early-access.step-card>
                    <x-early-access.step-card :number="3" title="Bagikan link-nya" accent data-aos="fade-left" data-aos-delay="200">Pasang di bio Instagram atau status WhatsApp, booking langsung masuk.</x-early-access.step-card>
                </ol>
            </div>
        </section>

        {{-- Benefits --}}
        <section id="benefit" aria-labelledby="benefit-title" class="px-4 py-12 md:px-8 lg:py-20">
            <div class="mx-auto grid max-w-[1120px] items-center gap-8 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] lg:gap-14">
                <x-early-access.section-heading id="benefit-title" align="left" data-aos="fade-right" title="Yang kamu dapatkan sebagai Early Access" />
                <ul class="grid gap-4 sm:grid-cols-2">
                    <x-early-access.benefit-card icon="calendar" data-aos="fade-left" data-aos-delay="0" title="Gratis 1 bulan penuh">Coba semua fitur tanpa bayar.</x-early-access.benefit-card>
                    <x-early-access.benefit-card icon="settings" data-aos="fade-left" data-aos-delay="100" title="Setup dibantu langsung">Kami bantu bikin halaman booking kamu sampai siap pakai.</x-early-access.benefit-card>
                    <x-early-access.benefit-card icon="whatsapp" data-aos="fade-left" data-aos-delay="200" title="Suaramu didengar">Masukan kamu langsung jadi bahan perbaikan fitur.</x-early-access.benefit-card>
                    <x-early-access.benefit-card icon="tag" data-aos="fade-left" data-aos-delay="200" title="Harga spesial setelah uji coba">Khusus untuk pendaftar early access.</x-early-access.benefit-card>
                </ul>
            </div>
        </section>

        {{-- Sign-up form --}}
        <section id="daftar" aria-labelledby="daftar-title" class="scroll-mt-24 px-4 py-12 md:px-8 lg:py-20">
            <x-early-access.section-heading id="daftar-title" data-aos="fade-up" title="Jadi yang Pertama Coba BookQu"
                :lead="$isOpen ? 'Isi data di bawah. Tim BookQu akan menghubungi kamu lewat WhatsApp untuk mulai setup.' : null" />

            <div class="mx-auto mt-8 max-w-2xl rounded-[22px] bg-bq-surface p-5 shadow-bq-card sm:p-8">
                    @if ($errors->any())
                        <x-ui.banner tone="danger" class="mb-6" :title="'Ada '.$errors->count().' data yang perlu diperbaiki.'" description="Periksa pesan di bawah tiap kolom, lalu kirim lagi." />
                    @endif

                    @if (! $isOpen)
                        <div class="py-4 text-center">
                            <p class="text-lg font-semibold text-bq-ink">Pendaftaran early access sudah ditutup</p>
                            <p class="mt-2 text-sm text-bq-text-muted">Ditutup {{ $closesAtLabel }}. Kamu tetap bisa membuat akun dan mencoba BookQu.</p>
                            <a href="{{ route('register') }}" class="bq-btn bq-btn-primary mt-5">Buat akun</a>
                        </div>
                    @else
                    <form method="POST" action="{{ route('early-access.store') }}" class="relative grid gap-5">
                        @csrf
                        <x-early-access.form-field name="full_name" animation="fade-up" :animation-delay="0" label="Nama Lengkap" placeholder="Contoh: Bowo"
                            autocomplete="name" minlength="3" maxlength="100" />
                        <x-early-access.form-field name="business_name" animation="fade-up" :animation-delay="100" label="Nama Bisnis" placeholder="Contoh: Bowo Barbershop"
                            autocomplete="organization" minlength="2" maxlength="150" />
                        <x-early-access.form-field name="business_type" animation="fade-up" :animation-delay="200" label="Jenis Bisnis" placeholder="Contoh: Barbershop"
                            minlength="2" maxlength="100" />
                        <x-early-access.form-field name="email" animation="fade-up" :animation-delay="300" type="email" label="Email" placeholder="nama@email.com"
                            autocomplete="email" maxlength="150" />
                        <x-early-access.form-field name="whatsapp_number" animation="fade-up" :animation-delay="400" type="tel" label="Nomor WhatsApp" placeholder="0812 3456 7890"
                            autocomplete="tel" inputmode="tel" maxlength="20" hint="Nomor HP Indonesia yang aktif di WhatsApp." />

                        {{-- Honeypot: hidden from people and assistive technology, filled only by bots --}}
                        <div class="absolute -left-[9999px]" aria-hidden="true">
                            <label for="early-access-website">Website</label>
                            <input id="early-access-website" type="text" name="{{ \App\Http\Requests\EarlyAccess\StoreEarlyAccessSignupRequest::HONEYPOT }}" tabindex="-1" autocomplete="off">
                        </div>

                        <div data-aos="fade-up" data-aos-delay="200" class="flex flex-col-reverse gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm text-bq-text-muted">
                                Data kamu hanya dipakai untuk menghubungi soal early access.
                                <a href="{{ route('privacy-policy') }}" class="font-medium text-bq-primary underline">Kebijakan Privasi</a>
                            </p>
                            <button type="submit" class="bq-btn bq-btn-primary min-h-13 px-6 text-base max-sm:w-full">
                                Daftar &amp; Klaim Gratis 1 Bulan
                            </button>
                        </div>
                    </form>
                    @endif
            </div>
        </section>

        {{-- FAQ --}}
        <section id="faq" aria-labelledby="faq-title" class="px-4 py-12 md:px-8 lg:py-20">
            <x-early-access.section-heading id="faq-title" title="Yang Sering Ditanyakan" data-aos="fade-up" />
            <div class="mx-auto mt-10 grid max-w-2xl gap-4">
                @foreach ($faqs as $faq)
                    <x-early-access.faq-item :question="$faq['question']" data-aos="fade-up" :data-aos-delay="$loop->index * 100">{{ $faq['answer'] }}</x-early-access.faq-item>
                @endforeach
            </div>
        </section>

        {{-- Closing call --}}
        @if ($isOpen)
        <section id="cta" aria-labelledby="cta-title" class="px-4 pb-20 md:px-8">
            <div data-aos="fade-up" class="relative mx-auto max-w-[1120px] overflow-hidden rounded-[28px] bg-bq-primary-light px-6 py-12 text-center md:py-16">
                <x-landing.orbit class="-bottom-56 -right-40 size-[480px]" />
                <div class="relative">
                <h2 id="cta-title" class="text-[28px] font-bold leading-tight tracking-[-.02em] md:text-[40px]">Udah saatnya Bookingmu Rapi</h2>
                <p class="mx-auto mt-3 max-w-xl text-bq-text-muted">Gabung bersama BookQu dengan 3 langkah mudah, cepat, dan simpel.</p>
                <a href="#daftar" class="bq-btn bq-btn-primary mt-7 min-h-14 px-7 text-base">
                    Daftar Early Access
                </a>
                </div>
            </div>
        </section>
        @endif
    </main>

    @if (session('early_access_registered'))
        {{-- Success popup, opened as a centered modal by resources/js/landing/early-access.js --}}
        <dialog data-early-access-dialog aria-labelledby="early-access-success-title" aria-describedby="early-access-success-message"
            class="ea-dialog m-auto w-[calc(100%-2rem)] max-w-md rounded-bq-overlay border-0 bg-bq-surface p-0 text-bq-text shadow-bq">
            <div class="flex flex-col items-center px-6 pt-8 pb-6 text-center sm:px-8">
                <span class="ea-dialog-icon flex size-16 items-center justify-center rounded-full bg-bq-success-bg text-bq-success">
                    <x-owner.icon name="check" class="h-8 w-8" stroke-width="2.25" />
                </span>
                <h2 id="early-access-success-title" class="mt-5 text-2xl font-bold tracking-tight text-bq-ink">Pendaftaran berhasil!</h2>
                <p id="early-access-success-message" class="mt-2 text-bq-text-muted">{{ session('early_access_registered') }}</p>
                <button type="button" data-dialog-close autofocus
                    class="bq-btn bq-btn-primary mt-7 min-h-13 w-full text-base">
                    Oke, mengerti
                </button>
            </div>
        </dialog>
        <noscript>
            <p role="status" class="fixed inset-x-4 top-24 z-50 mx-auto max-w-md rounded-2xl bg-white p-5 text-center text-bq-ink shadow-2xl">{{ session('early_access_registered') }}</p>
        </noscript>
    @endif

    <x-early-access.footer />
</x-landing.layout>
